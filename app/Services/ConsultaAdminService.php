<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Evaluacion;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ConsultaAdminService
{
    /** @return array{tipos: array<int, array{nombre: string, total: int}>, semanales: array<int, array{semana: string, total: int}>} */
    public function graficasNoRealizadas(User $actor, ?int $campusId = null): array
    {
        $campusId = $actor->esAdminPrincipal() ? $campusId : $actor->campus_id;
        $base = TutoriaNoRealizada::query()->whereHas('tutoria', fn (Builder $q) => $q
            ->when($campusId, fn (Builder $t) => $t->whereHas('estudiante', fn (Builder $u) => $u->where('campus_id', $campusId))));
        $tipos = (clone $base)->select('tipo', DB::raw('count(*) as total'))->groupBy('tipo')->orderBy('tipo')->get()
            ->map(fn ($fila) => ['nombre' => $fila->tipo, 'total' => (int) $fila->total])->all();
        $inicio = CarbonImmutable::now(config('app.timezone'))->startOfWeek()->subWeeks(7);
        $semanales = [];
        for ($i = 0; $i < 8; $i++) {
            $desde = $inicio->addWeeks($i);
            $semanales[] = ['semana' => $desde->format('d/m'), 'total' => (clone $base)->whereHas('tutoria', fn (Builder $q) => $q->whereBetween('fecha', [$desde->toDateString(), $desde->addWeek()->subDay()->toDateString()]))->count()];
        }

        return compact('tipos', 'semanales');
    }

    private const GRUPOS = [
        'tutor' => ['CANCELADA_TUTOR'],
        'estudiante' => ['CANCELADA_ESTUDIANTE'],
        'inasistencia' => ['NO_ASISTIO_ESTUDIANTE', 'NO_ASISTIO_TUTOR'],
        'sin_confirmar' => ['SIN_CONFIRMAR'],
    ];

    public function __construct(private BitacoraService $bitacora) {}

    /** @param array<string, mixed> $filtros
     * @return array{evaluaciones: LengthAwarePaginator, resumenTutores: array<int, array<string, mixed>>, tutores: array<int, array{id: int, nombre: string}>} */
    public function evaluaciones(User $actor, array $filtros): array
    {
        // Cada admin, también el principal, ve las evaluaciones de su campus.
        $campusId = $actor->campus_id;
        $base = Evaluacion::query()
            ->whereHas('tutoria', fn (Builder $q) => $q
                ->when($campusId, fn (Builder $t) => $t->whereHas('estudiante', fn (Builder $u) => $u->where('campus_id', $campusId))))
            ->when($filtros['tutor_id'] ?? null, fn (Builder $q, int $id) => $q->where('tutor_id', $id))
            ->when($filtros['puntuacion'] ?? null, fn (Builder $q, int $puntuacion) => $q->where('puntuacion', $puntuacion))
            ->when(filter_var($filtros['solo_con_comentario'] ?? false, FILTER_VALIDATE_BOOLEAN), fn (Builder $q) => $q->whereNotNull('comentario')->where('comentario', '<>', ''));

        $resumenTutores = (clone $base)->select('tutor_id')
            ->selectRaw('ROUND(AVG(puntuacion), 2) as promedio, COUNT(*) as cantidad')
            ->groupBy('tutor_id')->with('tutor:id,name')->orderBy('tutor_id')->get()
            ->map(fn (Evaluacion $item) => [
                'tutor_id' => $item->tutor_id,
                'tutor' => $item->tutor->name,
                'promedio' => round((float) $item->promedio, 2),
                'cantidad' => (int) $item->cantidad,
            ])->all();

        $tutores = User::query()->join('evaluaciones', 'users.id', '=', 'evaluaciones.tutor_id')
            ->join('tutorias', 'tutorias.id', '=', 'evaluaciones.tutoria_id')
            ->join('users as estudiantes', 'estudiantes.id', '=', 'tutorias.estudiante_id')
            ->when($campusId, fn (Builder $q) => $q->where('estudiantes.campus_id', $campusId))
            ->select('users.id', 'users.name')->distinct()->orderBy('users.name')->get()
            ->map(fn (User $tutor) => ['id' => $tutor->id, 'nombre' => $tutor->name])->all();

        $evaluaciones = (clone $base)->with(['tutor:id,name', 'estudiante:id,name', 'tutoria.materia:id,nombre'])
            ->latest('created_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return compact('evaluaciones', 'resumenTutores', 'tutores');
    }

    /**
     * Conteo del período (rango de fechas de la tutoría) para el banner de la pantalla.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, int>
     */
    public function resumenNoRealizadas(array $filtros, ?User $actor = null): array
    {
        $campusId = $this->campusNoRealizadas($filtros, $actor);
        $porTipo = TutoriaNoRealizada::query()
            ->whereHas('tutoria', fn (Builder $q) => $q
                ->when($campusId, fn (Builder $t) => $t->whereHas('estudiante', fn (Builder $u) => $u->where('campus_id', $campusId)))
                ->when($filtros['desde'] ?? null, fn (Builder $query, string $desde) => $query->whereDate('fecha', '>=', $desde))
                ->when($filtros['hasta'] ?? null, fn (Builder $query, string $hasta) => $query->whereDate('fecha', '<=', $hasta)))
            ->selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return [
            'total' => (int) $porTipo->sum(),
            'tutor' => (int) ($porTipo['CANCELADA_TUTOR'] ?? 0),
            'estudiante' => (int) ($porTipo['CANCELADA_ESTUDIANTE'] ?? 0),
            'inasistencia' => (int) (($porTipo['NO_ASISTIO_ESTUDIANTE'] ?? 0) + ($porTipo['NO_ASISTIO_TUTOR'] ?? 0)),
            'sin_confirmar' => (int) ($porTipo['SIN_CONFIRMAR'] ?? 0),
        ];
    }

    /** Marca una tutoría no realizada como revisada y deja rastro en la bitácora. */
    public function marcarRevisada(User $admin, TutoriaNoRealizada $item): void
    {
        // Igual que el listado: un admin de campus solo atiende casos de su campus.
        $item->loadMissing('tutoria.estudiante');
        abort_unless($admin->esAdminPrincipal() || $item->tutoria?->estudiante?->campus_id === $admin->campus_id, 404);

        if ($item->revisado_at !== null) {
            return;
        }

        DB::transaction(function () use ($admin, $item): void {
            $item->forceFill([
                'revisado_at' => CarbonImmutable::now(config('app.timezone')),
                'revisado_por' => $admin->id,
            ])->save();

            // El evento (!) de la bitácora que originó este caso también queda atendido.
            $evento = match ($item->tipo) {
                'NO_ASISTIO_ESTUDIANTE', 'NO_ASISTIO_TUTOR' => 'INASISTENCIA_REPORTADA',
                'SIN_CONFIRMAR' => 'TUTORIA_SIN_CONFIRMAR',
                default => null,
            };
            if ($evento !== null) {
                $this->bitacora->marcarRevisados($admin, $evento, 'tutorias', $item->tutoria_id);
            }

            $this->bitacora->registrar($admin, 'NO_REALIZADA_REVISADA', 'tutorias_no_realizadas', $item->id,
                "Se revisó la tutoría no realizada #{$item->tutoria_id}.");
        });
    }

    /** @param array<string, mixed> $filtros
     * @return LengthAwarePaginator<int, TutoriaNoRealizada> */
    public function noRealizadas(array $filtros, bool $filtroRevisado, bool $revisado, ?User $actor = null): LengthAwarePaginator
    {
        $campusId = $this->campusNoRealizadas($filtros, $actor);

        return TutoriaNoRealizada::query()
            ->with(['tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante', 'reportador', 'revisor'])
            ->when($filtros['tipo'] ?? null, fn (Builder $q, string $tipo) => $q->where('tipo', $tipo))
            ->when($filtros['grupo'] ?? null, fn (Builder $q, string $grupo) => $q->whereIn('tipo', self::GRUPOS[$grupo]))
            ->when($filtroRevisado, fn (Builder $q) => $revisado ? $q->whereNotNull('revisado_at') : $q->sinRevisar())
            ->whereHas('tutoria', fn (Builder $q) => $q
                ->when($campusId, fn (Builder $t) => $t->whereHas('estudiante', fn (Builder $u) => $u->where('campus_id', $campusId)))
                ->when($filtros['desde'] ?? null, fn (Builder $query, string $desde) => $query->whereDate('fecha', '>=', $desde))
                ->when($filtros['hasta'] ?? null, fn (Builder $query, string $hasta) => $query->whereDate('fecha', '<=', $hasta))
                ->when($filtros['tutor_id'] ?? null, fn (Builder $query, int $id) => $query->where('tutor_id', $id))
                ->when($filtros['estudiante_id'] ?? null, fn (Builder $query, int $id) => $query->where('estudiante_id', $id))
                ->when($filtros['materia_id'] ?? null, fn (Builder $query, int $id) => $query->where('materia_id', $id)))
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();
    }

    private function campusNoRealizadas(array $filtros, ?User $actor): ?int
    {
        if (! $actor) {
            return null;
        }
        if (! $actor->esAdminPrincipal()) {
            return $actor->campus_id;
        }

        $seleccion = $filtros['campus_id'] ?? $actor->campus_id;

        return $seleccion === 'todos' || $seleccion === null ? null : (int) $seleccion;
    }

    /** @param array<string, mixed> $filtros
     * @return LengthAwarePaginator<int, Bitacora> */
    public function bitacora(array $filtros, bool $requiereAtencionSet, bool $requiereAtencion, bool $pendientes, ?User $actor = null): LengthAwarePaginator
    {
        return Bitacora::query()->with(['actor', 'revisor'])
            ->when($actor && ! $actor->esAdminPrincipal(), fn (Builder $q) => $q->whereHas('actor', fn (Builder $u) => $u->where('campus_id', $actor->campus_id)))
            ->when($filtros['tipo_evento'] ?? null, fn (Builder $q, string $tipo) => $q->where('tipo_evento', $tipo))
            ->when($filtros['actor_id'] ?? null, fn (Builder $q, int $id) => $q->where('actor_id', $id))
            ->when($filtros['usuario'] ?? null, fn (Builder $q, string $nombre) => $q->whereHas('actor', fn (Builder $a) => $a->where('name', 'like', "%{$nombre}%")))
            ->when($filtros['entidad'] ?? null, fn (Builder $q, string $entidad) => $q->where('entidad', $entidad))
            ->when($filtros['entidad_id'] ?? null, fn (Builder $q, int $id) => $q->where('entidad_id', $id))
            ->when($requiereAtencionSet, fn (Builder $q) => $q->where('requiere_atencion', $requiereAtencion))
            ->when($pendientes, fn (Builder $q) => $q->pendientesDeAtencion())
            ->when($filtros['desde'] ?? null, fn (Builder $q, string $desde) => $q->whereDate('created_at', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn (Builder $q, string $hasta) => $q->whereDate('created_at', '<=', $hasta))
            ->latest()->orderByDesc('id')->paginate(20)->withQueryString();
    }
}
