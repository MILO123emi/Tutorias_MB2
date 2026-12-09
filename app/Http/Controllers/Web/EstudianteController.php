<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalificarTutoriaRequest;
use App\Http\Requests\CancelarTutoriaRequest;
use App\Http\Requests\ConfirmarAsistenciaRequest;
use App\Http\Requests\ConsultarBloquesRequest;
use App\Http\Requests\ReportarInasistenciaRequest;
use App\Http\Requests\ReservarTutoriaRequest;
use App\Http\Requests\SolicitarPostulacionRequest;
use App\Http\Resources\BloqueResource;
use App\Http\Resources\MateriaResource;
use App\Http\Resources\PerfilTutorResource;
use App\Http\Resources\TutoriaResource;
use App\Http\Resources\TutorResource;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\Tutoria;
use App\Services\ConsultaWebService;
use App\Services\DisponibilidadService;
use App\Services\EvaluacionService;
use App\Services\Listado;
use App\Services\PostulacionService;
use App\Services\TutoriaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class EstudianteController extends Controller
{
    public function explorar(Request $request, ConsultaWebService $consultas): InertiaResponse
    {
        $datos = $request->validate([
            'carrera_id' => ['nullable', function ($attribute, $value, $fail) {
                if ($value !== 'todas' && ! ctype_digit((string) $value)) {
                    $fail('La carrera no es válida.');
                }
            }],
            'materia_id' => ['nullable', 'integer'], 'modalidad' => ['nullable', Rule::in(['PRESENCIAL', 'VIRTUAL'])], 'buscar' => ['nullable', 'string', 'max:100'],
        ]);
        $tutores = TutorResource::collection($consultas->tutores($request->user(), $datos));

        return Inertia::render('estudiante/ExplorarView', ['tutores' => $tutores, 'materias' => ['data' => $this->materiasConCarrera()]]);
    }

    public function tutor(Request $request, int $id, ConsultaWebService $consultas): InertiaResponse
    {
        $tutor = $consultas->tutor($id, $request->user());
        $disponibilidad = app(DisponibilidadService::class);
        $dias = collect(range(0, 7))->map(fn ($i) => now(config('app.timezone'))->addDays($i)->toDateString())
            ->reject(fn ($fecha) => CarbonImmutable::parse($fecha)->isSunday());
        $bloques = $dias->flatMap(fn ($fecha) => $disponibilidad->bloquesDelDia($tutor, $fecha)->map(fn ($bloque) => [...$bloque, 'fecha' => $fecha]))->values();

        return Inertia::render('estudiante/PerfilTutorView', ['tutor' => (new TutorResource($tutor))->conDetalle(), 'bloques' => BloqueResource::collection($bloques)]);
    }

    public function solicitar(ConsultarBloquesRequest $request, int $id, ConsultaWebService $consultas, DisponibilidadService $disponibilidad): InertiaResponse
    {
        $tutor = $consultas->tutor($id, $request->user());
        $hora = (int) $request->query('hora');
        $bloque = $disponibilidad->bloquesDelDia($tutor, $request->validated('fecha'))->firstWhere('hora_inicio', $hora);
        abort_unless($bloque && $bloque['disponible'], 404);

        return Inertia::render('estudiante/SolicitarView', [
            'tutor' => (new TutorResource($tutor))->conDetalle(),
            'bloque' => [...$bloque, 'fecha' => $request->validated('fecha')],
            'materias' => MateriaResource::collection($tutor->materias), 'fecha' => $request->validated('fecha'),
        ]);
    }

    public function reservar(ReservarTutoriaRequest $request, TutoriaService $servicio): RedirectResponse
    {
        try {
            $datos = $request->validated();
            $tutoria = $servicio->reservar($request->user(), [
                'tutor_id' => (int) $datos['tutor_id'],
                'fecha' => (string) $datos['fecha'],
                'hora_inicio' => (int) $datos['hora_inicio'],
                'materia_id' => (int) $datos['materia_id'],
                'tema' => (string) $datos['tema'],
                'descripcion' => isset($datos['descripcion']) ? (string) $datos['descripcion'] : null,
            ]);

            return redirect()->route('estudiante.confirmacion', $tutoria)->with('ok', '¡Tutoría reservada!');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function confirmacion(Request $request, Tutoria $tutoria): InertiaResponse
    {
        Gate::authorize('view', $tutoria);

        return Inertia::render('estudiante/ConfirmacionView', ['tutoria' => new TutoriaResource($tutoria->load(['materia', 'tutor', 'estudiante', 'evaluacion']))]);
    }

    public function misTutorias(Request $request, ConsultaWebService $consultas): InertiaResponse
    {
        $datos = $request->validate(['tipo' => ['nullable', Rule::in(['proximas', 'historial'])]]);

        return Inertia::render('estudiante/MisTutoriasView', [
            'tutorias' => TutoriaResource::collection($consultas->misTutorias($request->user(), $datos['tipo'] ?? 'proximas', Listado::desde($request))),
            'tipo' => $datos['tipo'] ?? 'proximas',
        ]);
    }

    public function postulacion(Request $request, PostulacionService $postulaciones): InertiaResponse
    {
        return Inertia::render('estudiante/PostulacionView', [
            'postulacion' => $postulaciones->mia($request->user()) ? new PerfilTutorResource($postulaciones->mia($request->user())) : null,
            'materias' => MateriaResource::collection(Materia::paraCarrera($request->user()->carrera_id)->with('carrera')->orderBy('nombre')->get()),
            'nombreCarrera' => Carrera::whereKey($request->user()->carrera_id)->value('nombre'),
        ]);
    }

    public function postular(SolicitarPostulacionRequest $request, PostulacionService $servicio): RedirectResponse
    {
        try {
            $datos = $request->validated();
            $servicio->postular($request->user(), [
                'bio' => isset($datos['bio']) ? (string) $datos['bio'] : null,
                'lugar_presencial_default' => isset($datos['lugar_presencial_default']) ? (string) $datos['lugar_presencial_default'] : null,
                'enlace_virtual_default' => isset($datos['enlace_virtual_default']) ? (string) $datos['enlace_virtual_default'] : null,
            ], array_map('intval', $datos['materias']));

            return back()->with('ok', 'Postulación enviada. Bienestar la revisará.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function cancelar(CancelarTutoriaRequest $request, Tutoria $tutoria, TutoriaService $servicio): RedirectResponse
    {
        try {
            $servicio->cancelar($request->user(), $tutoria, $request->validated('motivo'));

            return back()->with('ok', 'Tutoría cancelada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function inasistencia(ReportarInasistenciaRequest $request, Tutoria $tutoria, TutoriaService $servicio): RedirectResponse
    {
        try {
            $servicio->reportarInasistencia($request->user(), $tutoria, $request->validated('motivo'));

            return back()->with('ok', 'Reporte enviado.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function asistencia(ConfirmarAsistenciaRequest $request, Tutoria $tutoria, TutoriaService $servicio): RedirectResponse
    {
        try {
            $servicio->confirmarAsistencia($request->user(), $tutoria, (int) $request->validated('puntuacion'), $request->validated('comentario'));

            return back()->with('ok', 'Asistencia confirmada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function calificar(CalificarTutoriaRequest $request, Tutoria $tutoria, EvaluacionService $servicio): RedirectResponse
    {
        try {
            $servicio->calificar($request->user(), $tutoria, (int) $request->validated('puntuacion'), $request->validated('comentario'));

            return back()->with('ok', 'Calificación guardada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    /** Hay materias con el mismo nombre en varias carreras; el buscador muestra la carrera. */
    private function materiasConCarrera(): array
    {
        return Materia::with('carrera:id,nombre')->orderBy('nombre')->get()
            ->map(fn (Materia $m) => ['id' => $m->id, 'nombre' => $m->nombre, 'carrera_id' => $m->carrera_id, 'carrera' => $m->carrera?->nombre])
            ->all();
    }
}
