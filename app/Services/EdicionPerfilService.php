<?php

namespace App\Services;

use App\Mail\EdicionPerfilRevisadaMail;
use App\Models\Campus;
use App\Models\SolicitudEdicionPerfil;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class EdicionPerfilService
{
    private const CAMPOS = ['name', 'numero_cuenta', 'carrera_id', 'campus_id'];

    public function __construct(private BitacoraService $bitacora) {}

    /** @param array<string, mixed> $datos */
    public function solicitar(User $usuario, array $datos): SolicitudEdicionPerfil
    {
        abort_unless($usuario->rol === 'ESTUDIANTE', 403);

        return DB::transaction(function () use ($usuario, $datos): SolicitudEdicionPerfil {
            $usuario = User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            abort_unless($usuario->rol === 'ESTUDIANTE', 403);
            abort_if($usuario->edicionesPerfil()->where('estado', 'PENDIENTE')->exists(), 409, 'Ya tiene una solicitud de edición pendiente.');

            $cambios = [];
            foreach (self::CAMPOS as $campo) {
                if (! array_key_exists($campo, $datos)) {
                    continue;
                }

                $actual = in_array($campo, ['carrera_id', 'campus_id'], true)
                    ? ($usuario->{$campo} === null ? null : (int) $usuario->{$campo})
                    : $usuario->{$campo};
                $nuevo = in_array($campo, ['carrera_id', 'campus_id'], true)
                    ? (int) $datos[$campo]
                    : $datos[$campo];

                if ($actual !== $nuevo) {
                    $cambios[$campo] = ['antes' => $actual, 'despues' => $nuevo];
                }
            }

            if ($cambios === []) {
                throw ValidationException::withMessages(['general' => 'No cambió ningún dato.']);
            }

            $solicitud = SolicitudEdicionPerfil::create([
                'user_id' => $usuario->id,
                'campus_id' => $usuario->campus_id,
                'cambios' => $cambios,
                'motivo' => $datos['motivo'],
            ]);
            $this->bitacora->registrar($usuario, 'EDICION_PERFIL_SOLICITADA', 'solicitudes_edicion_perfil', $solicitud->id,
                "{$usuario->name} pidió cambiar sus datos del perfil.");

            return $solicitud->refresh()->load('user.campus', 'user.carrera');
        }, 3);
    }

    /** @return Collection<int, SolicitudEdicionPerfil> */
    public function misSolicitudes(User $usuario): Collection
    {
        return $usuario->edicionesPerfil()->latest('created_at')->orderByDesc('id')->get();
    }

    public function tienePendiente(User $usuario): bool
    {
        return $usuario->rol === 'ESTUDIANTE'
            && $usuario->edicionesPerfil()->where('estado', 'PENDIENTE')->exists();
    }

    /** @param array<string, mixed> $filtros */
    public function pendientesAdmin(User $admin, array $filtros = [])
    {
        abort_unless($admin->esAdmin() || $admin->esValidador(), 403);
        $estado = $filtros['estado'] ?? 'PENDIENTE';
        $campusId = $admin->campus_id;
        // Por defecto, la solicitud más antigua primero.
        $orden = Listado::orden($filtros['orden'] ?? null, 'asc');

        return SolicitudEdicionPerfil::query()
            ->with(['user.campus', 'user.carrera'])
            ->where('estado', $estado)
            ->where('campus_id', $campusId)
            ->whereNotNull('campus_id')
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->where(fn ($w) => $w
                ->where('motivo', 'like', $p)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $p)->orWhere('email', 'like', $p))))
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros))
            ->orderBy('created_at', $orden)->orderBy('id', $orden)->paginate(15)->withQueryString();
    }

    public function aprobar(User $admin, SolicitudEdicionPerfil $solicitud): SolicitudEdicionPerfil
    {
        return DB::transaction(function () use ($admin, $solicitud): SolicitudEdicionPerfil {
            $solicitud = SolicitudEdicionPerfil::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            abort_unless($admin->esAdmin() || $admin->esValidador(), 403);
            abort_if($solicitud->user_id === $admin->id, 403, 'No puede revisar su propia solicitud.');
            abort_unless($solicitud->campus_id !== null && $solicitud->campus_id === $admin->campus_id, 404);
            abort_unless($solicitud->estado === 'PENDIENTE', 409, 'Esta solicitud ya fue revisada.');

            $usuario = User::whereKey($solicitud->user_id)->lockForUpdate()->firstOrFail();
            $cambios = $solicitud->cambios;
            $actualizar = [];

            foreach ($cambios as $campo => $valores) {
                if ($campo === 'numero_cuenta' && User::where('numero_cuenta', $valores['despues'])
                    ->where('id', '!=', $usuario->id)->exists()) {
                    throw ValidationException::withMessages([
                        'numero_cuenta' => 'Ese número de cuenta ya está registrado.',
                    ]);
                }
                $actualizar[$campo] = $valores['despues'];
            }

            if ($actualizar !== []) {
                $usuario->forceFill($actualizar)->save();
            }

            $solicitud->forceFill([
                'estado' => 'APROBADA',
                'revisado_por' => $admin->id,
                'revisado_at' => now(),
                'motivo_rechazo' => null,
            ])->save();
            $this->bitacora->registrar($admin, 'EDICION_PERFIL_APROBADA', 'solicitudes_edicion_perfil', $solicitud->id,
                "Aprobó el cambio de datos de {$usuario->name}.");
            Mail::to($usuario)->queue((new EdicionPerfilRevisadaMail('APROBADA'))->afterCommit());

            return $solicitud->load('user.campus', 'user.carrera');
        }, 3);
    }

    public function rechazar(User $admin, SolicitudEdicionPerfil $solicitud, string $motivo): SolicitudEdicionPerfil
    {
        return DB::transaction(function () use ($admin, $solicitud, $motivo): SolicitudEdicionPerfil {
            $solicitud = SolicitudEdicionPerfil::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            abort_unless($admin->esAdmin() || $admin->esValidador(), 403);
            abort_if($solicitud->user_id === $admin->id, 403, 'No puede revisar su propia solicitud.');
            abort_unless($solicitud->campus_id !== null && $solicitud->campus_id === $admin->campus_id, 404);
            abort_unless($solicitud->estado === 'PENDIENTE', 409, 'Esta solicitud ya fue revisada.');

            $usuario = User::whereKey($solicitud->user_id)->lockForUpdate()->firstOrFail();
            $solicitud->forceFill([
                'estado' => 'RECHAZADA',
                'revisado_por' => $admin->id,
                'revisado_at' => now(),
                'motivo_rechazo' => $motivo,
            ])->save();
            $this->bitacora->registrar($admin, 'EDICION_PERFIL_RECHAZADA', 'solicitudes_edicion_perfil', $solicitud->id,
                "Rechazó el cambio de datos de {$usuario->name}.");
            Mail::to($usuario)->queue((new EdicionPerfilRevisadaMail('RECHAZADA', $motivo))->afterCommit());

            return $solicitud->load('user.campus', 'user.carrera');
        }, 3);
    }

    /** @param array<string, mixed> $datos */
    public function actualizarDirecto(User $usuario, array $datos): User
    {
        abort_unless($usuario->rol === 'ESTUDIANTE' || $usuario->esAdmin(), 403);
        $permitidos = $usuario->esAdmin() ? ['name', 'telefono', 'campus_id'] : ['telefono'];
        $campusAnterior = $usuario->campus_id;
        $usuario->forceFill(array_intersect_key($datos, array_flip($permitidos)))->save();

        if ($usuario->esAdmin() && $usuario->wasChanged('campus_id')) {
            $nombres = Campus::whereIn('id', array_filter([$campusAnterior, $usuario->campus_id]))->pluck('nombre', 'id');
            $antes = $nombres[$campusAnterior] ?? 'sin campus';
            $despues = $nombres[$usuario->campus_id] ?? 'sin campus';
            $this->bitacora->registrar($usuario, 'CAMPUS_CAMBIADO', 'users', $usuario->id,
                "{$usuario->name} cambió su campus de {$antes} a {$despues}.");
        }

        return $usuario->refresh();
    }
}
