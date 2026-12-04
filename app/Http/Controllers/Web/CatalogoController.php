<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarFacultadesRequest;
use App\Http\Requests\FiltrarMateriasAdminRequest;
use App\Http\Requests\GuardarFacultadRequest;
use App\Http\Requests\GuardarMateriaAdminRequest;
use App\Http\Resources\FacultadResource;
use App\Http\Resources\MateriaAdminResource;
use App\Models\Carrera;
use App\Models\Facultad;
use App\Models\Materia;
use App\Services\CatalogoService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Pantalla "Agregar clases": solo el admin principal. Las listas se piden por JSON. */
class CatalogoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/CatalogoView', [
            'carreras' => Carrera::orderBy('nombre')->get(['id', 'nombre']),
            'facultades' => Facultad::orderBy('nombre')->get(['id', 'codigo', 'nombre']),
        ]);
    }

    public function clases(FiltrarMateriasAdminRequest $request, CatalogoService $catalogo): AnonymousResourceCollection
    {
        return MateriaAdminResource::collection($catalogo->materias($request->validated()));
    }

    public function facultades(FiltrarFacultadesRequest $request, CatalogoService $catalogo): AnonymousResourceCollection
    {
        return FacultadResource::collection($catalogo->facultades($request->validated()));
    }

    public function crearClase(GuardarMateriaAdminRequest $request, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->crearMateria($request->user(), $request->validated()), 'La clase se creó correctamente.');
    }

    public function editarClase(GuardarMateriaAdminRequest $request, Materia $materia, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->editarMateria($request->user(), $materia, $request->validated()), 'La clase se guardó correctamente.');
    }

    public function eliminarClase(Request $request, Materia $materia, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->eliminarMateria($request->user(), $materia), 'La clase se eliminó.');
    }

    public function crearFacultad(GuardarFacultadRequest $request, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->crearFacultad($request->user(), $request->validated()), 'La facultad se creó correctamente.');
    }

    public function editarFacultad(GuardarFacultadRequest $request, Facultad $facultad, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->editarFacultad($request->user(), $facultad, $request->validated()), 'La facultad se guardó correctamente.');
    }

    public function eliminarFacultad(Request $request, Facultad $facultad, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->eliminarFacultad($request->user(), $facultad), 'La facultad se eliminó.');
    }

    /** Si el elemento está en uso (409), el aviso vuelve en la misma página. */
    private function accion(Closure $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();

            return back()->with('ok', $mensaje);
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() !== 409) {
                throw $e;
            }

            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }
}
