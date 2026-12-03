<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Citacion;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use App\Notifications\CitacionRecibida;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CitacionService
{
    public function __construct(private BitacoraService $bitacora, private ConsultaAdminService $consultas) {}

    /** @param array<string, mixed> $datos */
    public function crear(User $admin, array $datos): Citacion
    {
        return DB::transaction(function () use ($admin, $datos): Citacion {
            $citado = User::findOrFail($datos['user_id']);
            abort_unless($admin->esAdminPrincipal() || $citado->campus_id === $admin->campus_id, 404);
            // Las citaciones llaman a Bienestar a estudiantes y tutores, no al personal.
            if ($citado->rol !== 'ESTUDIANTE') {
                throw ValidationException::withMessages(['user_id' => 'Solo se puede citar a estudiantes y tutores.']);
            }
            $citacion = Citacion::create([...$datos, 'admin_id' => $admin->id]);

            // Si la citación sale de un evento (!) de la bitácora, ese evento ya quedó atendido.
            if ($citacion->bitacora_id !== null) {
                Bitacora::whereKey($citacion->bitacora_id)->whereNull('revisado_at')->update([
                    'revisado_at' => CarbonImmutable::now(config('app.timezone')),
                    'revisado_por' => $admin->id,
                ]);
            }

            // Citar por una tutoría no realizada deja ese caso revisado.
            if ($citacion->tutoria_id !== null) {
                TutoriaNoRealizada::where('tutoria_id', $citacion->tutoria_id)->sinRevisar()->get()
                    ->each(fn (TutoriaNoRealizada $caso) => $this->consultas->marcarRevisada($admin, $caso));
            }

            $citacion->load('citado');
            $this->bitacora->registrar($admin, 'CITACION_CREADA', 'citaciones', $citacion->id,
                "Se citó a {$citacion->citado->name}.");
            $citacion->citado->notify(new CitacionRecibida($citacion));

            return $citacion;
        });
    }

    public function marcarEnterada(User $usuario, int $id): Citacion
    {
        $citacion = Citacion::where('user_id', $usuario->id)->findOrFail($id);

        if ($citacion->enterado_at === null) {
            // 'enterado_at' no es fillable a propósito: se asigna directo.
            $citacion->enterado_at = now();
            $citacion->save();
            $this->bitacora->registrar($usuario, 'CITACION_ENTERADA', 'citaciones', $citacion->id,
                "El usuario marcó la citación #{$citacion->id} como enterada.");
        }

        return $citacion;
    }
}
