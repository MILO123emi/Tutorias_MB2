<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarMateriasTutorRequest;
use App\Http\Requests\GuardarDisponibilidadRequest;
use App\Http\Resources\DisponibilidadResource;
use App\Http\Resources\TutoriaResource;
use App\Services\ConsultaWebService;
use App\Services\DisponibilidadService;
use App\Services\Listado;
use App\Services\MateriasTutorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TutorController extends Controller
{
    public function materias(Request $request, MateriasTutorService $service): InertiaResponse
    {
        return Inertia::render('tutor/MateriasView', [
            'materias' => $service->disponibles($request->user()),
            'seleccionadas' => $request->user()->materias()->pluck('materias.id')->all(),
        ]);
    }

    public function guardarMaterias(ActualizarMateriasTutorRequest $request, MateriasTutorService $service): RedirectResponse
    {
        $service->actualizar($request->user(), $request->validated('materias'));

        return back()->with('ok', 'Materias actualizadas.');
    }

    public function agenda(Request $request, ConsultaWebService $consultas): InertiaResponse
    {
        $datos = $request->validate(['tipo' => ['nullable', Rule::in(['hoy', 'proximas', 'historial'])]]);
        $items = TutoriaResource::collection($consultas->agenda($request->user(), $datos['tipo'] ?? 'hoy', Listado::desde($request)));
        $items->collection->each->conContacto();

        return Inertia::render('tutor/AgendaView', ['tutorias' => $items, 'tipo' => $datos['tipo'] ?? 'hoy']);
    }

    public function horarios(Request $request, DisponibilidadService $servicio): InertiaResponse
    {
        return Inertia::render('tutor/HorariosView', [
            'bloques' => DisponibilidadResource::collection($servicio->obtener($request->user())),
            'reservas' => (object) $servicio->reservasActivasPorBloque($request->user()),
        ]);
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
}
