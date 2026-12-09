<?php

namespace App\Services;

use App\Models\Tutoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UsuarioAdminService
{
    /** @param array{tipo:string,buscar?:string,page?:int} $filtros */
    public function listar(User $actor, array $filtros, string $pageName = 'page'): LengthAwarePaginator
    {
        abort_unless($actor->esAdmin(), 403);
        $tutores = $filtros['tipo'] === 'tutores';
        $consulta = User::query()->where('rol', 'ESTUDIANTE')->where('estado_cuenta', 'APROBADA')->where('activo', true)
            ->whereNotNull('campus_id')->where('campus_id', $actor->campus_id)
            ->when($tutores,
                fn ($q) => $q->whereHas('perfilTutor', fn ($p) => $p->where('estado', 'APROBADO')),
                fn ($q) => $q->whereDoesntHave('perfilTutor', fn ($p) => $p->where('estado', 'APROBADO')))
            ->with('carrera:id,codigo,nombre');
        if ($tutores) {
            // Las clases son solo de los tutores; un postulante aún sin aprobar sale con la lista vacía.
            $consulta->with('materias:id,codigo,nombre')->withCount(['tutoriasComoTutor as tutorias_completadas_count' => fn ($q) => $q->where('estado', 'COMPLETADA')]);
        }
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        if ($buscar !== '') {
            $patron = '%'.addcslashes($buscar, '%_\\').'%';
            $consulta->where(fn ($q) => $q->where('name', 'like', $patron)->orWhere('email', 'like', $patron));
        }

        return $consulta->orderBy('name')->orderBy('id')->paginate(5, ['*'], $pageName)->withQueryString();
    }

    /** @return array<string,mixed> */
    public function tutoriasCompletadas(User $actor, int $id): array
    {
        abort_unless($actor->esAdmin(), 403);
        $tutor = User::query()->whereKey($id)->where('rol', 'ESTUDIANTE')->where('estado_cuenta', 'APROBADA')
            ->where('activo', true)->whereNotNull('campus_id')->where('campus_id', $actor->campus_id)
            ->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))->first();
        if (! $tutor) {
            throw new NotFoundHttpException;
        }

        $base = Tutoria::query()->where('tutor_id', $tutor->id)->where('estado', 'COMPLETADA');
        $completadas = (clone $base)->count();
        $ultima = (clone $base)->max('fecha');
        $porClase = (clone $base)->join('materias', 'materias.id', '=', 'tutorias.materia_id')
            ->select('materias.id', 'materias.codigo', 'materias.nombre', DB::raw('count(*) as completadas'))
            ->groupBy('materias.id', 'materias.codigo', 'materias.nombre')->orderByDesc('completadas')->orderBy('materias.nombre')->get()
            ->map(fn ($row) => ['materia' => ['id' => $row->id, 'codigo' => $row->codigo, 'nombre' => $row->nombre], 'completadas' => (int) $row->completadas])->all();

        // Últimos 6 meses (el actual incluido); los meses sin datos salen con 0.
        $primerMes = CarbonImmutable::now(config('app.timezone'))->startOfMonth()->subMonths(5);
        $conteoMes = (clone $base)->where('fecha', '>=', $primerMes->toDateString())->get(['fecha'])
            ->countBy(fn ($t) => substr((string) $t->fecha, 0, 7));
        $porMes = [];
        for ($i = 0; $i < 6; $i++) {
            $mes = $primerMes->addMonths($i)->format('Y-m');
            $porMes[] = ['mes' => $mes, 'total' => (int) ($conteoMes[$mes] ?? 0)];
        }

        $porEstado = Tutoria::query()->where('tutor_id', $tutor->id)
            ->select('estado', DB::raw('count(*) as total'))->groupBy('estado')->orderBy('estado')->get()
            ->map(fn ($fila) => ['nombre' => $fila->estado, 'total' => (int) $fila->total])->all();

        $conteos = collect($porEstado)->pluck('total', 'nombre');
        $porResultado = [
            ['nombre' => 'Realizadas', 'total' => (int) ($conteos['COMPLETADA'] ?? 0)],
            ['nombre' => 'Canceladas', 'total' => (int) ($conteos['CANCELADA_ESTUDIANTE'] ?? 0) + (int) ($conteos['CANCELADA_TUTOR'] ?? 0)],
            ['nombre' => 'Rechazadas', 'total' => (int) ($conteos['RECHAZADA'] ?? 0)],
        ];

        return ['por_resultado' => $porResultado, 'tutor_id' => $tutor->id, 'completadas' => $completadas, 'horas' => $completadas, 'ultima_completada' => $ultima ? substr((string) $ultima, 0, 10) : null, 'por_clase' => $porClase, 'por_mes' => $porMes, 'por_estado' => $porEstado];
    }
}
