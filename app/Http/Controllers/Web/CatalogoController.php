<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarCarrerasRequest;
use App\Http\Requests\FiltrarMateriasAdminRequest;
use App\Http\Requests\GuardarCarreraRequest;
use App\Http\Requests\GuardarMateriaAdminRequest;
use App\Http\Requests\ImportarMateriasRequest;
use App\Http\Resources\CampusAdminResource;
use App\Http\Resources\CarreraAdminResource;
use App\Http\Resources\MateriaAdminResource;
use App\Models\Carrera;
use App\Models\Materia;
use App\Services\CatalogoService;
use App\Services\Listado;
use App\Services\PanelGestionService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Pantalla "Agregar clases": solo el admin principal. Las listas se piden por JSON. */
class CatalogoController extends Controller
{
    public function index(Request $request, PanelGestionService $gestion): Response
    {
        return Inertia::render('admin/CatalogoView', [
            'carreras' => Carrera::orderBy('nombre')->get(['id', 'codigo', 'nombre', 'facultad']),
            'campus' => CampusAdminResource::collection($gestion->campus(Listado::desde($request)))->resolve(),
        ]);
    }

    public function clases(FiltrarMateriasAdminRequest $request, CatalogoService $catalogo): AnonymousResourceCollection
    {
        return MateriaAdminResource::collection($catalogo->materias($request->validated()));
    }

    /** Plantilla CSV (con BOM para que Excel respete las tildes) y una fila de ejemplo. */
    public function plantilla(): StreamedResponse
    {
        $carrera = Carrera::whereNotNull('codigo')->orderBy('nombre')->value('codigo') ?? 'CODIGO_CARRERA';

        return response()->streamDownload(function () use ($carrera): void {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['codigo', 'nombre', 'carrera_codigo'], ',', '"', '');
            fputcsv($salida, ['MAT-101', 'Matemática I', $carrera], ',', '"', '');
            fputcsv($salida, ['GEN-101', 'Español general', ''], ',', '"', '');
            fclose($salida);
        }, 'plantilla-clases.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Importa las clases válidas y deja el reporte en la sesión para mostrarlo en la página. */
    public function importar(ImportarMateriasRequest $request, CatalogoService $catalogo): RedirectResponse
    {
        $reporte = $catalogo->importarMaterias($request->user(), (string) $request->file('archivo')->get());

        return back()->with('importacion', $reporte);
    }

    public function carreras(FiltrarCarrerasRequest $request, CatalogoService $catalogo): AnonymousResourceCollection
    {
        return CarreraAdminResource::collection($catalogo->carreras($request->validated()));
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

    public function crearCarrera(GuardarCarreraRequest $request, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->crearCarrera($request->user(), $request->validated()), 'La carrera se creó correctamente.');
    }

    public function editarCarrera(GuardarCarreraRequest $request, Carrera $carrera, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->editarCarrera($request->user(), $carrera, $request->validated()), 'La carrera se guardó correctamente.');
    }

    public function eliminarCarrera(Request $request, Carrera $carrera, CatalogoService $catalogo): RedirectResponse
    {
        return $this->accion(fn () => $catalogo->eliminarCarrera($request->user(), $carrera), 'La carrera se eliminó.');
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
