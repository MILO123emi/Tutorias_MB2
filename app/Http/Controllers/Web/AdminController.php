<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AprobarPostulacionRequest;
use App\Http\Requests\CrearCitacionRequest;
use App\Http\Requests\FiltrarBitacoraRequest;
use App\Http\Requests\FiltrarEvaluacionesRequest;
use App\Http\Requests\FiltrarEdicionesPerfilRequest;
use App\Http\Requests\FiltrarNoRealizadasRequest;
use App\Http\Requests\RechazarEdicionPerfilRequest;
use App\Http\Requests\RechazarFotoRequest;
use App\Http\Requests\RechazarPostulacionRequest;
use App\Http\Resources\BitacoraResource;
use App\Http\Resources\EvaluacionAdminResource;
use App\Http\Resources\SolicitudEdicionPerfilResource;
use App\Http\Resources\PerfilTutorResource;
use App\Http\Resources\SolicitudFotoResource;
use App\Http\Resources\TutoriaNoRealizadaResource;
use App\Http\Resources\TutoriaResource;
use App\Models\Campus;
use App\Models\PerfilTutor;
use App\Models\SolicitudFoto;
use App\Models\SolicitudEdicionPerfil;
use App\Models\TutoriaNoRealizada;
use App\Services\AdminResumenService;
use App\Services\CitacionService;
use App\Services\ConsultaAdminService;
use App\Services\EdicionPerfilService;
use App\Services\PerfilService;
use App\Services\PostulacionService;
use App\Services\ProgramaAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AdminController extends Controller
{
    public function resumen(Request $request, AdminResumenService $service): InertiaResponse
    {
        $campusId = $request->user()->esAdminPrincipal() ? $request->user()->campus_id : null;
        $data = $service->resumen($request->user(), $campusId);

        return Inertia::render('admin/ResumenView', ['fecha' => $data['fecha'], 'contadores' => $data['contadores'], 'tutorias' => TutoriaResource::collection($data['tutorias_hoy']), 'graficas' => $service->graficas($request->user(), $campusId), 'campusId' => $campusId]);
    }

    public function postulaciones(Request $request, PostulacionService $service): InertiaResponse
    {
        $data = PerfilTutorResource::collection($service->pendientes($request->user()));
        $data->collection->each->conPostulante();

        return Inertia::render('admin/PostulacionesView', ['postulaciones' => $data]);
    }

    public function aprobar(AprobarPostulacionRequest $request, int $perfil, PostulacionService $service): RedirectResponse
    {
        try {
            $service->aprobar($request->user(), PerfilTutor::findOrFail($perfil), $request->validated('materias'));

            return back()->with('ok', 'Postulación aprobada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function rechazar(RechazarPostulacionRequest $request, int $perfil, PostulacionService $service): RedirectResponse
    {
        try {
            $service->rechazar($request->user(), PerfilTutor::findOrFail($perfil), $request->validated('motivo'));

            return back()->with('ok', 'Postulación rechazada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function fotos(Request $request, PerfilService $service): InertiaResponse
    {
        $data = SolicitudFotoResource::collection($service->fotosPendientes($request->user()));
        $data->collection->each->conUsuario();

        return Inertia::render('admin/FotosView', ['fotos' => $data]);
    }

    public function aprobarFoto(Request $request, int $solicitud, PerfilService $service): RedirectResponse
    {
        try {
            $service->aprobarFoto($request->user(), SolicitudFoto::findOrFail($solicitud));

            return back()->with('ok', 'Foto aprobada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function rechazarFoto(RechazarFotoRequest $request, int $solicitud, PerfilService $service): RedirectResponse
    {
        try {
            $service->rechazarFoto($request->user(), SolicitudFoto::findOrFail($solicitud), $request->validated('motivo'));

            return back()->with('ok', 'Foto rechazada.');
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    public function noRealizadas(FiltrarNoRealizadasRequest $request, ConsultaAdminService $consultas): InertiaResponse
    {
        $filtros = $request->validated();
        $campusId = null;
        if ($request->user()->esAdminPrincipal()) {
            $seleccion = $filtros['campus_id'] ?? $request->user()->campus_id ?? Campus::where('nombre', 'San Isidro')->value('id');
            $campusId = $seleccion === 'todos' ? null : (int) $seleccion;
            $filtros['campus_id'] = $seleccion === 'todos' ? 'todos' : $campusId;
        }

        return Inertia::render('admin/NoRealizadasView', [
            'noRealizadas' => TutoriaNoRealizadaResource::collection($consultas->noRealizadas(
                $filtros, $request->filled('revisado'), $request->boolean('revisado'), $request->user(),
            )),
            'resumen' => $consultas->resumenNoRealizadas($filtros, $request->user()),
            'filtros' => $filtros,
            'graficas' => $consultas->graficasNoRealizadas($request->user(), $campusId),
            'campusId' => $campusId,
            'campus' => $request->user()->esAdminPrincipal() ? Campus::orderBy('nombre')->get(['id', 'nombre']) : [],
        ]);
    }

    public function revisarNoRealizada(Request $request, int $noRealizada, ConsultaAdminService $consultas): RedirectResponse
    {
        $consultas->marcarRevisada($request->user(), TutoriaNoRealizada::findOrFail($noRealizada));

        return back()->with('ok', 'Marcada como revisada.');
    }

    public function crearCitacion(CrearCitacionRequest $request, CitacionService $citaciones): RedirectResponse
    {
        $citaciones->crear($request->user(), $request->validated());

        return back()->with('ok', 'Citación enviada.');
    }

    public function bitacora(FiltrarBitacoraRequest $request, ConsultaAdminService $consultas): InertiaResponse
    {
        return Inertia::render('admin/BitacoraView', [
            'eventos' => BitacoraResource::collection($consultas->bitacora(
                $request->validated(), $request->filled('requiere_atencion'), $request->boolean('requiere_atencion'), $request->boolean('pendientes'), $request->user(),
            )),
            'filtros' => $request->validated(),
        ]);
    }

    public function evaluaciones(FiltrarEvaluacionesRequest $request, ConsultaAdminService $consultas): InertiaResponse
    {
        $datos = $consultas->evaluaciones($request->user(), $request->validated());

        return Inertia::render('admin/EvaluacionesView', [
            'evaluaciones' => EvaluacionAdminResource::collection($datos['evaluaciones']),
            'resumenTutores' => $datos['resumenTutores'],
            'tutores' => $datos['tutores'],
            'filtros' => $request->validated(),
            'campus' => $request->user()->esAdminPrincipal() ? Campus::orderBy('nombre')->get(['id', 'nombre']) : [],
        ]);
    }

    public function edicionesPerfil(FiltrarEdicionesPerfilRequest $request, EdicionPerfilService $ediciones): InertiaResponse
    {
        return Inertia::render('admin/EdicionesPerfilView', [
            'solicitudes' => SolicitudEdicionPerfilResource::collection($ediciones->pendientesAdmin($request->user(), $request->validated())),
            'estado' => $request->validated('estado') ?? 'PENDIENTE',
            'campusId' => $request->validated('campus_id'),
            'campus' => $request->user()->esAdminPrincipal() ? Campus::orderBy('nombre')->get(['id', 'nombre']) : [],
            'carreras' => \App\Models\Carrera::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function aprobarEdicionPerfil(Request $request, SolicitudEdicionPerfil $solicitud, EdicionPerfilService $ediciones): RedirectResponse
    {
        $ediciones->aprobar($request->user(), $solicitud);

        return back()->with('ok', 'Edición de perfil aprobada.');
    }

    public function rechazarEdicionPerfil(RechazarEdicionPerfilRequest $request, SolicitudEdicionPerfil $solicitud, EdicionPerfilService $ediciones): RedirectResponse
    {
        $ediciones->rechazar($request->user(), $solicitud, $request->validated('motivo'));

        return back()->with('ok', 'Edición de perfil rechazada.');
    }

    public function programa(Request $request, AdminResumenService $resumen, ProgramaAdminService $programa): InertiaResponse
    {
        $datos = $request->validate(['campus_id' => 'nullable|integer|exists:campus,id']);
        $usuario = $request->user();
        $campusId = $datos['campus_id'] ?? $usuario->campus_id ?? Campus::where('nombre', 'San Isidro')->value('id');

        return Inertia::render('admin/ProgramaView', [
            'programa' => $resumen->graficas($usuario),
            'comparacion' => $programa->comparacion(),
            'campus' => Campus::orderBy('nombre')->get(['id', 'nombre']),
            'campusId' => (int) $campusId,
            'graficasCampus' => $resumen->graficas($usuario, (int) $campusId),
        ]);
    }
}
