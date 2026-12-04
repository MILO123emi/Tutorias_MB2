<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\Evaluacion;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProgramaAdminService
{
    /**
     * @return array{
     *     estados: array<int, string>,
     *     totales: array{estudiantes: int, tutores: int},
     *     becados_por_campus: array<int, array{id: int, nombre: string, estudiantes: int, tutores: int}>,
     *     tutorias: array<int, array<string, int|string>>,
     *     noRealizadas: array<int, array{nombre: string, total: float, casos: int}>,
     *     estrellas: array<int, array{nombre: string, total: float}>
     * }
     */
    public function comparacion(): array
    {
        $campus = Campus::orderBy('nombre')->get(['id', 'nombre']);
        $tutorias = Tutoria::query()->join('users as estudiantes', 'estudiantes.id', '=', 'tutorias.estudiante_id')
            ->whereNotNull('estudiantes.campus_id')
            ->select('estudiantes.campus_id', 'tutorias.estado', DB::raw('count(*) as total'))
            ->groupBy('estudiantes.campus_id', 'tutorias.estado')->get()
            ->groupBy('campus_id');
        $noRealizadas = TutoriaNoRealizada::query()->join('tutorias', 'tutorias.id', '=', 'tutorias_no_realizadas.tutoria_id')
            ->join('users as estudiantes', 'estudiantes.id', '=', 'tutorias.estudiante_id')
            ->whereNotNull('estudiantes.campus_id')->select('estudiantes.campus_id', DB::raw('count(*) as total'))
            ->groupBy('estudiantes.campus_id')->pluck('total', 'campus_id');
        $totales = Tutoria::query()->join('users as estudiantes', 'estudiantes.id', '=', 'tutorias.estudiante_id')
            ->whereNotNull('estudiantes.campus_id')->select('estudiantes.campus_id', DB::raw('count(*) as total'))
            ->groupBy('estudiantes.campus_id')->pluck('total', 'campus_id');
        $estrellas = Evaluacion::query()->join('tutorias', 'tutorias.id', '=', 'evaluaciones.tutoria_id')
            ->join('users as estudiantes', 'estudiantes.id', '=', 'tutorias.estudiante_id')
            ->whereNotNull('estudiantes.campus_id')->select('estudiantes.campus_id', DB::raw('ROUND(AVG(evaluaciones.puntuacion), 2) as promedio'))
            ->groupBy('estudiantes.campus_id')->pluck('promedio', 'campus_id');
        $becados = User::query()->where('rol', 'ESTUDIANTE')->where('estado_cuenta', 'APROBADA')->where('activo', true)->whereNotNull('campus_id');
        $estudiantes = (clone $becados)->whereDoesntHave('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))
            ->select('campus_id', DB::raw('count(*) as total'))->groupBy('campus_id')->pluck('total', 'campus_id');
        $tutores = (clone $becados)->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))
            ->select('campus_id', DB::raw('count(*) as total'))->groupBy('campus_id')->pluck('total', 'campus_id');
        $becadosPorCampus = $campus->map(fn (Campus $sede): array => [
            'id' => $sede->id,
            'nombre' => $sede->nombre,
            'estudiantes' => (int) ($estudiantes[$sede->id] ?? 0),
            'tutores' => (int) ($tutores[$sede->id] ?? 0),
        ])->all();

        $porCampus = $campus->map(function (Campus $sede) use ($tutorias, $noRealizadas, $totales, $estrellas): array {
            $estados = $tutorias->get($sede->id, collect())->mapWithKeys(fn ($fila) => [$fila->estado => (int) $fila->total])->all();
            $total = (int) ($totales[$sede->id] ?? 0);
            $casos = (int) ($noRealizadas[$sede->id] ?? 0);

            return [
                'id' => $sede->id,
                'nombre' => $sede->nombre,
                'estados' => $estados,
                'total' => $total,
                'no_realizadas' => $casos,
                'tasa_no_realizadas' => $total ? round($casos / $total * 100, 1) : 0,
                'promedio_estrellas' => isset($estrellas[$sede->id]) ? (float) $estrellas[$sede->id] : 0,
            ];
        })->filter(fn (array $fila) => $fila['total'] > 0)->values()->all();

        $estados = $porCampus === []
            ? []
            : array_values(array_unique(array_merge(...array_map(fn ($fila) => array_keys($fila['estados']), $porCampus))));

        return [
            'estados' => $estados,
            'totales' => [
                'estudiantes' => array_sum(array_column($becadosPorCampus, 'estudiantes')),
                'tutores' => array_sum(array_column($becadosPorCampus, 'tutores')),
            ],
            'becados_por_campus' => $becadosPorCampus,
            'tutorias' => array_map(fn ($fila) => ['nombre' => $fila['nombre']] + $fila['estados'] + array_fill_keys($estados, 0), $porCampus),
            'noRealizadas' => array_map(fn ($fila) => ['nombre' => $fila['nombre'], 'total' => $fila['tasa_no_realizadas'], 'casos' => $fila['no_realizadas']], $porCampus),
            'estrellas' => array_map(fn ($fila) => ['nombre' => $fila['nombre'], 'total' => $fila['promedio_estrellas']], $porCampus),
        ];
    }
}
