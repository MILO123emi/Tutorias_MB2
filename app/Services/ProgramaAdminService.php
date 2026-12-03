<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\Evaluacion;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use Illuminate\Support\Facades\DB;

class ProgramaAdminService
{
    /** @return array{tutorias: array<int, array<string, mixed>>, noRealizadas: array<int, array<string, mixed>>, estrellas: array<int, array<string, mixed>>} */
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

        $estados = array_values(array_unique(array_merge(...array_map(fn ($fila) => array_keys($fila['estados']), $porCampus ?: [[]]))));

        return [
            'estados' => $estados,
            'tutorias' => array_map(fn ($fila) => ['nombre' => $fila['nombre']] + $fila['estados'] + array_fill_keys($estados, 0), $porCampus),
            'noRealizadas' => array_map(fn ($fila) => ['nombre' => $fila['nombre'], 'total' => $fila['tasa_no_realizadas'], 'casos' => $fila['no_realizadas']], $porCampus),
            'estrellas' => array_map(fn ($fila) => ['nombre' => $fila['nombre'], 'total' => $fila['promedio_estrellas']], $porCampus),
        ];
    }
}
