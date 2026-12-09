<?php

namespace App\Services;

use App\Models\SolicitudFoto;
use App\Models\User;
use App\Notifications\FotoRevisada;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class PerfilService
{
    public function __construct(private BitacoraService $bitacora) {}

    /**
     * Actualiza los datos propios. El correo no se toca (RF-06).
     *
     * @param  array{name: string, telefono: string, carrera_id: int}  $datos
     */
    public function actualizar(User $user, array $datos): User
    {
        $user->update($datos);

        return $user->refresh();
    }

    /**
     * Verifica la contraseña actual, la cambia y cierra las demás sesiones de la app
     * (deja viva la del dispositivo que hizo el cambio).
     */
    public function cambiarPassword(User $user, string $actual, string $nueva): void
    {
        if (! Hash::check($actual, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['La contraseña actual no coincide.'],
            ]);
        }

        $user->forceFill(['password' => $nueva])->save();

        $tokenActual = $user->currentAccessToken();
        $idActual = $tokenActual instanceof PersonalAccessToken ? $tokenActual->getKey() : null;

        $user->tokens()
            ->when($idActual, fn ($query) => $query->where('id', '!=', $idActual))
            ->delete();
    }

    /**
     * Sube la foto validada al disco public. Si el usuario no tiene foto se aplica
     * directo; si ya tiene, queda una solicitud PENDIENTE y se conserva la anterior (RN-13).
     *
     * @return array{estado: string, foto_url?: string, solicitud?: SolicitudFoto}
     */
    public function subirFoto(User $user, UploadedFile $foto): array
    {
        $ruta = $foto->store('fotos', 'public');
        $url = Storage::disk('public')->url($ruta);

        if ($user->esAdmin() || $user->estado_cuenta !== 'APROBADA' || ! $user->foto_url) {
            $anterior = $user->foto_url;
            $user->update(['foto_url' => $url]);
            $this->borrarArchivoFoto($anterior);

            return ['estado' => 'APLICADA', 'foto_url' => $url];
        }

        // La nueva solicitud reemplaza a la pendiente anterior y se borra su archivo.
        $reemplazadas = SolicitudFoto::where('user_id', $user->id)->pendientes()->get();

        $solicitud = SolicitudFoto::create([
            'user_id' => $user->id,
            'foto_nueva_url' => $url,
        ]);

        foreach ($reemplazadas as $anterior) {
            $anterior->forceFill(['estado' => 'RECHAZADA', 'motivo_rechazo' => 'Se reemplazó por una foto nueva.'])->save();
            $this->bitacora->marcarRevisados($user, 'FOTO_SOLICITADA', 'solicitudes_foto', $anterior->id);
            $this->borrarArchivoFoto($anterior->foto_nueva_url);
        }

        $this->bitacora->registrar(
            $user,
            'FOTO_SOLICITADA',
            'solicitudes_foto',
            $solicitud->id,
            'Cambio de foto pendiente de aprobación',
            true,
        );

        return ['estado' => 'PENDIENTE', 'solicitud' => $solicitud];
    }

    /**
     * La solicitud de foto pendiente del usuario, si hay.
     */
    public function solicitudPendiente(User $user): ?SolicitudFoto
    {
        return SolicitudFoto::where('user_id', $user->id)->pendientes()->latest()->first();
    }

    public function estadoSolicitudFoto(User $user): ?SolicitudFoto
    {
        return $this->solicitudPendiente($user) ?? SolicitudFoto::where('user_id', $user->id)->where('estado', 'RECHAZADA')->latest()->first();
    }

    public function quitarFoto(User $user): void
    {
        abort_unless($user->esAdmin(), 403, 'Solo los administradores pueden quitar su foto.');
        if ($user->foto_url) {
            $ruta = parse_url($user->foto_url, PHP_URL_PATH);
            if (is_string($ruta) && str_starts_with($ruta, '/storage/')) {
                Storage::disk('public')->delete(substr($ruta, strlen('/storage/')));
            }
        }
        $user->forceFill(['foto_url' => null])->save();
    }

    /** @return LengthAwarePaginator<int, SolicitudFoto> */
    public function fotosPendientes(?User $actor = null, array $filtros = []): LengthAwarePaginator
    {
        // Por defecto, la solicitud más antigua primero.
        $orden = Listado::orden($filtros['orden'] ?? null, 'asc');

        return SolicitudFoto::pendientes()->when($actor, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('campus_id', $actor->campus_id)))
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->where('name', 'like', $p)->orWhere('email', 'like', $p))))
            ->with('user.perfilTutor')
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros))
            ->orderBy('created_at', $orden)->orderBy('id', $orden)->paginate(15)->withQueryString();
    }

    public function aprobarFoto(User $admin, SolicitudFoto $solicitud): SolicitudFoto
    {
        return DB::transaction(function () use ($admin, $solicitud): SolicitudFoto {
            $solicitud = SolicitudFoto::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            abort_unless($solicitud->estado === 'PENDIENTE', 409, 'Esta foto ya fue revisada.');
            $usuario = User::whereKey($solicitud->user_id)->lockForUpdate()->firstOrFail();
            abort_if($usuario->id === $admin->id, 403, 'No puede revisar su propia foto.');
            abort_if($admin->esValidador() && in_array($usuario->rol, ['ADMIN', 'VALIDADOR'], true), 403, 'No puede revisar esta foto.');
            abort_unless($usuario->campus_id === $admin->campus_id, 404);
            $fotoAnterior = $usuario->foto_url;
            $usuario->forceFill(['foto_url' => $solicitud->foto_nueva_url])->save();
            $solicitud->forceFill(['estado' => 'APROBADA', 'revisado_por' => $admin->id])->save();

            $otras = SolicitudFoto::where('user_id', $usuario->id)->pendientes()
                ->whereKeyNot($solicitud->id)->lockForUpdate()->get();
            foreach ($otras as $otra) {
                $otra->forceFill([
                    'estado' => 'RECHAZADA', 'motivo_rechazo' => 'Se aprobó otra foto de perfil.',
                    'revisado_por' => $admin->id,
                ])->save();
                $this->bitacora->marcarRevisados($admin, 'FOTO_SOLICITADA', 'solicitudes_foto', $otra->id);
                $this->borrarArchivoFoto($otra->foto_nueva_url);
            }
            $this->borrarArchivoFoto($fotoAnterior);

            $this->bitacora->marcarRevisados($admin, 'FOTO_SOLICITADA', 'solicitudes_foto', $solicitud->id);
            $this->bitacora->registrar($admin, 'FOTO_APROBADA', 'solicitudes_foto', $solicitud->id,
                "Aprobó la foto de {$usuario->name}.");
            $usuario->notify(new FotoRevisada($solicitud, 'APROBADA', null));

            return $solicitud->load('user.perfilTutor');
        }, 3);
    }

    public function rechazarFoto(User $admin, SolicitudFoto $solicitud, string $motivo): SolicitudFoto
    {
        return DB::transaction(function () use ($admin, $solicitud, $motivo): SolicitudFoto {
            $solicitud = SolicitudFoto::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            abort_unless($solicitud->estado === 'PENDIENTE', 409, 'Esta foto ya fue revisada.');
            $usuario = User::whereKey($solicitud->user_id)->lockForUpdate()->firstOrFail();
            abort_if($usuario->id === $admin->id, 403, 'No puede revisar su propia foto.');
            abort_if($admin->esValidador() && in_array($usuario->rol, ['ADMIN', 'VALIDADOR'], true), 403, 'No puede revisar esta foto.');
            abort_unless($usuario->campus_id === $admin->campus_id, 404);
            $solicitud->forceFill([
                'estado' => 'RECHAZADA', 'motivo_rechazo' => $motivo, 'revisado_por' => $admin->id,
            ])->save();
            $this->bitacora->marcarRevisados($admin, 'FOTO_SOLICITADA', 'solicitudes_foto', $solicitud->id);
            $this->bitacora->registrar($admin, 'FOTO_RECHAZADA', 'solicitudes_foto', $solicitud->id,
                "Rechazó la foto de {$usuario->name}.");
            $this->borrarArchivoFoto($solicitud->foto_nueva_url);
            $usuario->notify(new FotoRevisada($solicitud, 'RECHAZADA', $motivo));

            return $solicitud->load('user.perfilTutor');
        }, 3);
    }

    /**
     * Borra del disco el archivo de una foto que ya no sirve. Se salta el borrado si
     * alguien la usa como foto o si sigue en una solicitud pendiente, y no falla si
     * el archivo ya no existe. Dentro de una transacción espera a que se confirme.
     */
    private function borrarArchivoFoto(?string $url): void
    {
        $ruta = $url ? parse_url($url, PHP_URL_PATH) : null;
        if (! is_string($ruta) || ! str_starts_with($ruta, '/storage/')) {
            return;
        }
        $ruta = substr($ruta, strlen('/storage/'));

        DB::afterCommit(function () use ($url, $ruta): void {
            $enUso = User::where('foto_url', $url)->exists()
                || SolicitudFoto::pendientes()->where('foto_nueva_url', $url)->exists();

            if (! $enUso) {
                Storage::disk('public')->delete($ruta);
            }
        });
    }
}
