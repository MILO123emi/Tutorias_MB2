<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\PerfilTutor;
use App\Models\SolicitudFoto;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AdminResumenService
{
    /** @return array{estados: array<int, array{nombre: string, total: int}>, semanales: array<int, array{semana: string, total: int}>, materias: array<int, array{nombre: string, total: int}>, carreras: array<int, array{nombre: string, total: int}>} */
    public function graficas(User $actor, ?int $campusId = null, ?string $facultad = null): array
    {
        abort_if($actor->campus_id === null, 403, 'Su cuenta no tiene un campus asignado.');
        $campusId = $actor->campus_id;

        return $this->graficasCampus($campusId, $facultad);
    }

    public function graficasPrograma(User $actor, ?int $campusId = null, ?string $facultad = null): array
    {
        abort_unless($actor->esAdminPrincipal(), 403);

        return $this->graficasCampus($campusId, $facultad);
    }

    private function graficasCampus(?int $campusId, ?string $facultad): array
    {
        $base = Tutoria::query()->when($campusId, fn ($q) => $q->whereHas('estudiante', fn ($u) => $u->where('campus_id', $campusId)));
        $estados = (clone $base)->select('estado', DB::raw('count(*) as total'))->groupBy('estado')->orderBy('estado')->get()
            ->map(fn ($fila) => ['nombre' => $fila->estado, 'total' => (int) $fila->total])->all();
        $inicio = CarbonImmutable::now(config('app.timezone'))->startOfWeek()->subWeeks(7);
        $semanales = [];
        for ($i = 0; $i < 8; $i++) {
            $desde = $inicio->addWeeks($i);
            $semanales[] = ['semana' => $desde->format('d/m'), 'total' => (clone $base)->whereBetween('fecha', [$desde->toDateString(), $desde->addWeek()->subDay()->toDateString()])->count()];
        }
        $materias = (clone $base)->join('materias', 'materias.id', '=', 'tutorias.materia_id')
            ->select('materias.nombre', DB::raw('count(*) as total'))->groupBy('materias.id', 'materias.nombre')
            ->orderByDesc('total')->limit(5)->get()->map(fn ($fila) => ['nombre' => $fila->nombre, 'total' => (int) $fila->total])->all();

        $facultades = Carrera::whereNotNull('facultad')->where('facultad', '<>', '')->distinct()->orderBy('facultad')->pluck('facultad')->all();
        $facultad = in_array($facultad, $facultades, true) ? $facultad : null;
        $carreras = (clone $base)->join('users as alumnos', 'alumnos.id', '=', 'tutorias.estudiante_id')
            ->leftJoin('carreras', 'carreras.id', '=', 'alumnos.carrera_id')
            ->when($facultad !== null, fn ($q) => $q->where('carreras.facultad', $facultad))
            ->select(DB::raw("coalesce(carreras.nombre, 'Sin carrera') as nombre"), DB::raw('count(*) as total'))
            ->groupBy(DB::raw("coalesce(carreras.nombre, 'Sin carrera')"))
            ->orderByDesc('total')->orderBy('nombre')->get()
            ->map(fn ($fila) => ['nombre' => $fila->nombre, 'total' => (int) $fila->total])->all();

        return compact('estados', 'semanales', 'materias', 'carreras', 'facultades', 'facultad');
    }

    /** @return array{fecha: string, contadores: array<string, int>, tutorias_hoy: Collection<int, Tutoria>} */
    public function resumen(?User $actor = null): array
    {
        abort_if($actor && $actor->campus_id === null, 403, 'Su cuenta no tiene un campus asignado.');
        $fecha = CarbonImmutable::now(config('app.timezone'))->toDateString();
        // El resumen es del campus del admin, también para el principal.
        $campus = $actor?->campus_id;
        $tutorias = Tutoria::whereDate('fecha', $fecha)
            ->when($campus, fn ($q) => $q->whereHas('estudiante', fn ($u) => $u->where('campus_id', $campus)))
            ->with(['materia', 'tutor', 'estudiante'])
            ->orderBy('hora_inicio')->orderBy('id')->get();
        $postulaciones = PerfilTutor::where('estado', 'PENDIENTE')->when($campus, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('campus_id', $campus)))->count();
        $fotos = SolicitudFoto::pendientes()->when($campus, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('campus_id', $campus)))->count();
        $cuentas = User::where('rol', 'ESTUDIANTE')->where('estado_cuenta', 'PENDIENTE')->when($campus, fn ($q) => $q->where('campus_id', $campus))->count();
        $becados = User::query()->where('rol', 'ESTUDIANTE')->where('estado_cuenta', 'APROBADA')->where('activo', true)
            ->when($campus, fn ($q) => $q->where('campus_id', $campus));
        $estudiantesRegistrados = (clone $becados)->whereDoesntHave('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))->count();
        $tutoresRegistrados = (clone $becados)->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))->count();

        return [
            'fecha' => $fecha,
            'contadores' => [
                'tutorias_hoy' => $tutorias->count(),
                'no_realizadas_sin_revisar' => TutoriaNoRealizada::sinRevisar()->when($campus, fn ($q) => $q->whereHas('tutoria.estudiante', fn ($u) => $u->where('campus_id', $campus)))->count(),
                'eventos_sin_revisar' => Bitacora::pendientesDeAtencion()->when($campus, fn ($q) => $q->whereHas('actor', fn ($u) => $u->where('campus_id', $campus)))->count(),
                'postulaciones_pendientes' => $postulaciones,
                'fotos_pendientes' => $fotos,
                'cuentas_pendientes' => $cuentas,
                'sugerencias_sin_responder' => Sugerencia::where('estado', '!=', 'CERRADA')->when($campus, fn ($q) => $q->where('campus_id', $campus))->count(),
                'estudiantes_registrados' => $estudiantesRegistrados,
                'tutores_registrados' => $tutoresRegistrados,
                // La pestaña Aprobaciones de la app junta cuentas, fotos y postulaciones.
                'aprobaciones_pendientes' => $cuentas + $postulaciones + $fotos,
            ],
            'tutorias_hoy' => $tutorias,
        ];
    }
}
