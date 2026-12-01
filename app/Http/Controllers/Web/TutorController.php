<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarDisponibilidadRequest;
use App\Http\Resources\DisponibilidadResource;
use App\Http\Resources\TutoriaResource;
use App\Models\Tutoria;
use App\Services\ConsultaWebService;
use App\Services\DisponibilidadService;
use App\Services\TutoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TutorController extends Controller
{
    public function agenda(Request $request, ConsultaWebService $consultas): InertiaResponse
    {
        $datos = $request->validate(['tipo' => ['nullable', Rule::in(['hoy', 'proximas', 'historial'])]]);
        $items = TutoriaResource::collection($consultas->agenda($request->user(), $datos['tipo'] ?? 'hoy'));
        $items->collection->each->conContacto();

        return Inertia::render('tutor/AgendaView', ['tutorias' => $items, 'tipo' => $datos['tipo'] ?? 'hoy']);
    }

    public function horarios(Request $request, DisponibilidadService $servicio): InertiaResponse
    {
        return Inertia::render('tutor/HorariosView', ['bloques' => DisponibilidadResource::collection($servicio->obtener($request->user()))]);
    }

    public function guardarHorarios(GuardarDisponibilidadRequest $request, DisponibilidadService $servicio): RedirectResponse
    {
        $bloques = array_map(static fn (array $bloque) => [
            'dia_semana' => (int) $bloque['dia_semana'],
            'hora_inicio' => (int) $bloque['hora_inicio'],
            'modalidad' => (string) $bloque['modalidad'],
            'lugar_o_enlace' => isset($bloque['lugar_o_enlace']) ? (string) $bloque['lugar_o_enlace'] : null,
        ], $request->validated('bloques'));
        $servicio->reemplazar($request->user(), $bloques);

        return back()->with('ok', 'Horarios actualizados.');
    }

    public function asistencia(Request $request, Tutoria $tutoria, TutoriaService $servicio): RedirectResponse
    {
        Gate::authorize('confirmarAsistencia', $tutoria);
        try {
            $servicio->confirmarAsistencia($request->user(), $tutoria);

            return back()->with('ok', 'Asistencia confirmada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }
}
