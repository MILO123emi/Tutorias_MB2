<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearSugerenciaRequest;
use App\Http\Requests\FiltrarSugerenciasRequest;
use App\Http\Requests\ResponderSugerenciaRequest;
use App\Http\Resources\SugerenciaResource;
use App\Models\Campus;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Services\SugerenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class BuzonController extends Controller
{
    public function index(Request $request, SugerenciaService $buzon): InertiaResponse
    {
        $usuario = $request->user();

        return Inertia::render('estudiante/BuzonView', [
            'sugerencias' => SugerenciaResource::collection($buzon->misSugerencias($usuario)),
            'tutorias' => $buzon->tutoriasParaLigar($usuario)->map(fn (Tutoria $tutoria) => [
                'id' => $tutoria->id,
                'texto' => $tutoria->materia->nombre.' · '.$tutoria->fecha->format('d/m/Y').' · '
                    .($tutoria->tutor_id === $usuario->id ? 'con '.$tutoria->estudiante->name : 'con '.$tutoria->tutor->name),
            ])->values(),
            'limite' => SugerenciaService::MAXIMO_SIN_RESPONDER,
        ]);
    }

    public function store(CrearSugerenciaRequest $request, SugerenciaService $buzon): RedirectResponse
    {
        $sugerencia = $buzon->crear($request->user(), $request->validated());

        return back()->with('ok', $sugerencia->tipo === 'QUEJA' ? 'Su queja se envió. Le avisaremos cuando la respondan.' : 'Su sugerencia se envió. Gracias por escribirnos.');
    }

    public function bandeja(FiltrarSugerenciasRequest $request, SugerenciaService $buzon): InertiaResponse
    {
        return Inertia::render('admin/BuzonView', [
            'sugerencias' => SugerenciaResource::collection($buzon->bandeja($request->user(), $request->validated())),
            'estado' => $request->validated('estado') ?? 'ABIERTA',
            'tipo' => $request->validated('tipo'),
            'campusId' => $request->integer('campus_id') ?: null,
            'campus' => $request->user()->esAdminPrincipal() ? Campus::orderBy('nombre')->get(['id', 'nombre']) : [],
        ]);
    }

    public function tomar(Request $request, Sugerencia $sugerencia, SugerenciaService $buzon): RedirectResponse
    {
        return $this->siNoHayConflicto(function () use ($request, $sugerencia, $buzon): RedirectResponse {
            $buzon->tomar($request->user(), $sugerencia);

            return back()->with('ok', 'El envío quedó en revisión.');
        });
    }

    public function responder(ResponderSugerenciaRequest $request, Sugerencia $sugerencia, SugerenciaService $buzon): RedirectResponse
    {
        return $this->siNoHayConflicto(function () use ($request, $sugerencia, $buzon): RedirectResponse {
            $buzon->responder($request->user(), $sugerencia, $request->validated('respuesta'));

            return back()->with('ok', 'Respuesta enviada. La persona recibirá un aviso y un correo.');
        });
    }

    /** Si otro admin ya lo atendió (409), se avisa en la misma página en vez de mostrar un error. */
    private function siNoHayConflicto(callable $accion): RedirectResponse
    {
        try {
            return $accion();
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() !== 409) {
                throw $e;
            }

            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }
}
