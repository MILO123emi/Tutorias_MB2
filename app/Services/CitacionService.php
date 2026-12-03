<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Citacion;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use App\Notifications\CitacionRecibida;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CitacionService
{
    public function __construct(private BitacoraService $bitacora, private ConsultaAdminService $consultas) {}

    /** @param array<string, mixed> $datos */
    public function crear(User $admin, array $datos): Citacion
    {
        return DB::transaction(function () use ($admin, $datos): Citacion {
            $citado = User::findOrFail($datos['user_id']);
            abort_unless($admin->esAdminPrincipal() || $citado->campus_id === $admin->campus_id, 404);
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
}
