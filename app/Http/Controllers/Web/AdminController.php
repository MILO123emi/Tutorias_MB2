<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AprobarPostulacionRequest;
use App\Http\Requests\CrearCitacionRequest;
use App\Http\Requests\FiltrarBitacoraRequest;
use App\Http\Requests\FiltrarNoRealizadasRequest;
use App\Http\Requests\RechazarFotoRequest;
use App\Http\Requests\RechazarPostulacionRequest;
use App\Http\Resources\BitacoraResource;
use App\Http\Resources\PerfilTutorResource;
use App\Http\Resources\SolicitudFotoResource;
use App\Http\Resources\TutoriaNoRealizadaResource;
use App\Http\Resources\TutoriaResource;
use App\Models\Campus;
use App\Models\PerfilTutor;
use App\Models\SolicitudFoto;
use App\Models\TutoriaNoRealizada;
use App\Services\AdminResumenService;
use App\Services\CitacionService;
use App\Services\ConsultaAdminService;
use App\Services\PerfilService;
use App\Services\PostulacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AdminController extends Controller
{
    public function resumen(Request $request, AdminResumenService $service): InertiaResponse
    {
        $data = $service->resumen($request->user());
        $campusId = $request->user()->esAdminPrincipal() ? ($request->integer('campus_id') ?: null) : null;

        return Inertia::render('admin/ResumenView', ['fecha' => $data['fecha'], 'contadores' => $data['contadores'], 'tutorias' => TutoriaResource::collection($data['tutorias_hoy']), 'graficas' => $service->graficas($request->user(), $campusId), 'campusId' => $campusId, 'campus' => $request->user()->esAdminPrincipal() ? Campus::orderBy('nombre')->get(['id', 'nombre']) : []]);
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
        $campusId = $request->user()->esAdminPrincipal() ? (($request->validate(['campus_id' => 'nullable|integer|exists:campus,id'])['campus_id'] ?? null) ? (int) $request->input('campus_id') : null) : null;

        return Inertia::render('admin/NoRealizadasView', [
            'noRealizadas' => TutoriaNoRealizadaResource::collection($consultas->noRealizadas(
                $request->validated(), $request->filled('revisado'), $request->boolean('revisado'), $request->user(),
            )),
            'resumen' => $consultas->resumenNoRealizadas($request->validated(), $request->user()),
            'filtros' => $request->validated(),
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
}
