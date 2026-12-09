<?php

namespace App\Services;

use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\User;
use App\Notifications\SugerenciaRespondida;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SugerenciaService
{
    /** Cuántas puede tener sin responder una misma persona, para que el buzón no se llene de repetidas. */
    public const MAXIMO_SIN_RESPONDER = 5;

    public function __construct(private BitacoraService $bitacora) {}

    /** @param array{tipo: string, categoria: string, asunto: string, descripcion: string, tutoria_id?: int|null} $datos */
    public function crear(User $autor, array $datos): Sugerencia
    {
        abort_unless($autor->rol === 'ESTUDIANTE', 403);

        return DB::transaction(function () use ($autor, $datos): Sugerencia {
            // Bloquea al autor para que dos envíos a la vez no pasen el límite.
            $autor = User::whereKey($autor->id)->lockForUpdate()->firstOrFail();
            $sinResponder = Sugerencia::where('autor_id', $autor->id)->where('estado', '!=', 'CERRADA')->count();
            if ($sinResponder >= self::MAXIMO_SIN_RESPONDER) {
                throw ValidationException::withMessages([
                    'general' => 'Ya tiene '.self::MAXIMO_SIN_RESPONDER.' envíos sin responder. Espere la respuesta antes de enviar otro.',
                ]);
            }

            // El request ya lo valida; se repite aquí por si el servicio se usa desde otro lado.
            $tutoriaId = $datos['tutoria_id'] ?? null;
            if ($tutoriaId !== null && ! Tutoria::whereKey($tutoriaId)
                ->where(fn ($q) => $q->where('estudiante_id', $autor->id)->orWhere('tutor_id', $autor->id))
                ->exists()) {
                throw ValidationException::withMessages(['tutoria_id' => 'Elija una de sus tutorías.']);
            }

            $sugerencia = Sugerencia::create([
                'autor_id' => $autor->id,
                'campus_id' => $autor->campus_id,
                'tipo' => $datos['tipo'],
                'categoria' => $datos['categoria'],
                'asunto' => $datos['asunto'],
                'descripcion' => $datos['descripcion'],
                'tutoria_id' => $tutoriaId,
            ]);
            $tipo = $sugerencia->tipo === 'QUEJA' ? 'una queja' : 'una sugerencia';
            $this->bitacora->registrar($autor, 'SUGERENCIA_CREADA', 'sugerencias', $sugerencia->id,
                "{$autor->name} envió {$tipo} al buzón.");

            return $sugerencia->refresh()->load('tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante');
        });
    }

    /** @return LengthAwarePaginator<int, Sugerencia> */
    public function misSugerencias(User $autor, array $filtros = []): LengthAwarePaginator
    {
        $orden = Listado::orden($filtros['orden'] ?? null);

        return Sugerencia::where('autor_id', $autor->id)
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->where(fn ($w) => $w->where('asunto', 'like', $p)->orWhere('descripcion', 'like', $p)))
            ->with(['tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante'])
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros))
            ->orderBy('created_at', $orden)->orderBy('id', $orden)
            ->paginate(15)->withQueryString();
    }

    /**
     * Tutorías del autor que puede ligar a una queja: las suyas como estudiante o como tutor.
     *
     * @return Collection<int, Tutoria>
     */
    public function tutoriasParaLigar(User $autor): Collection
    {
        return Tutoria::query()
            ->where(fn ($q) => $q->where('estudiante_id', $autor->id)->orWhere('tutor_id', $autor->id))
            ->with(['materia', 'tutor', 'estudiante'])
            ->orderByDesc('fecha')->orderByDesc('hora_inicio')
            ->limit(30)
            ->get();
    }

    /**
     * @param  array{estado?: string, tipo?: string, campus_id?: int|null}  $filtros
     * @return LengthAwarePaginator<int, Sugerencia>
     */
    public function bandeja(User $admin, array $filtros = []): LengthAwarePaginator
    {
        abort_unless($admin->esAdmin(), 403);
        $estado = $filtros['estado'] ?? 'ABIERTA';
        $orden = Listado::orden($filtros['orden'] ?? null, '');

        return Sugerencia::query()
            ->with(['autor.campus', 'autor.carrera', 'atendidaPor', 'tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante'])
            ->where('estado', $estado)
            ->when($filtros['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo', $tipo))
            // Todo admin ve solo su campus, aunque le falte el campus por un dato mal cargado.
            ->whereNotNull('campus_id')->where('campus_id', $admin->campus_id)
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->where(fn ($w) => $w
                ->where('asunto', 'like', $p)->orWhere('descripcion', 'like', $p)
                ->orWhereHas('autor', fn ($a) => $a->where('name', 'like', $p))))
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros, $estado === 'CERRADA' ? 'atendida_at' : 'created_at'))
            // Sin orden elegido: las pendientes, de la más vieja a la más nueva; las cerradas, al revés.
            ->when($orden !== '',
                fn ($q) => $q->orderBy($estado === 'CERRADA' ? 'atendida_at' : 'created_at', $orden)->orderBy('id', $orden),
                fn ($q) => $q->when($estado === 'CERRADA',
                    fn ($c) => $c->orderByDesc('atendida_at')->orderByDesc('id'),
                    fn ($c) => $c->orderBy('created_at')->orderBy('id')))
            ->paginate(15)->withQueryString();
    }

    public function tomar(User $admin, Sugerencia $sugerencia): Sugerencia
    {
        return DB::transaction(function () use ($admin, $sugerencia): Sugerencia {
            $sugerencia = $this->bloquearParaAdmin($admin, $sugerencia);
            abort_unless($sugerencia->estado === 'ABIERTA', 409, 'Este envío ya está en revisión o cerrado.');

            $sugerencia->forceFill(['estado' => 'EN_REVISION', 'atendida_por' => $admin->id])->save();
            $this->bitacora->registrar($admin, 'SUGERENCIA_EN_REVISION', 'sugerencias', $sugerencia->id,
                "Tomó en revisión el envío #{$sugerencia->id} del buzón.");

            return $sugerencia->load(['autor.campus', 'autor.carrera', 'atendidaPor', 'tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante']);
        });
    }

    public function responder(User $admin, Sugerencia $sugerencia, string $respuesta): Sugerencia
    {
        return DB::transaction(function () use ($admin, $sugerencia, $respuesta): Sugerencia {
            $sugerencia = $this->bloquearParaAdmin($admin, $sugerencia);
            abort_if($sugerencia->estado === 'CERRADA', 409, 'Este envío ya fue respondido.');

            $sugerencia->forceFill([
                'estado' => 'CERRADA',
                'respuesta' => $respuesta,
                'atendida_por' => $admin->id,
                'atendida_at' => now(),
            ])->save();
            $sugerencia->load(['autor.campus', 'autor.carrera', 'atendidaPor', 'tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante']);
            $this->bitacora->registrar($admin, 'SUGERENCIA_RESPONDIDA', 'sugerencias', $sugerencia->id,
                "Respondió el envío #{$sugerencia->id} de {$sugerencia->autor->name}.");
            $sugerencia->autor->notify(new SugerenciaRespondida($sugerencia));

            return $sugerencia;
        });
    }

    private function bloquearParaAdmin(User $admin, Sugerencia $sugerencia): Sugerencia
    {
        abort_unless($admin->esAdmin(), 403);
        $sugerencia = Sugerencia::whereKey($sugerencia->id)->lockForUpdate()->firstOrFail();
        // Un admin de campus no ve ni atiende lo de otro campus.
        abort_unless($sugerencia->campus_id !== null && $sugerencia->campus_id === $admin->campus_id, 404);

        return $sugerencia;
    }
}
