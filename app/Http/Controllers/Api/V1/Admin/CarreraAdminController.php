<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarCarrerasRequest;
use App\Http\Requests\GuardarCarreraRequest;
use App\Http\Resources\CarreraAdminResource;
use App\Models\Carrera;
use App\Services\CatalogoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CarreraAdminController extends Controller
{
    // GET /api/v1/admin/carreras?buscar=&page=  (todas=1 devuelve todas, sin paginar)
    public function index(FiltrarCarrerasRequest $request, CatalogoService $catalogo): AnonymousResourceCollection
    {
        return CarreraAdminResource::collection($catalogo->carreras($request->validated()));
    }

    // POST /api/v1/admin/carreras
    public function store(GuardarCarreraRequest $request, CatalogoService $catalogo): JsonResponse
    {
        return (new CarreraAdminResource($catalogo->crearCarrera($request->user(), $request->validated())))
            ->response()->setStatusCode(201);
    }

    // PUT /api/v1/admin/carreras/{carrera}
    public function update(GuardarCarreraRequest $request, Carrera $carrera, CatalogoService $catalogo): CarreraAdminResource
    {
        return new CarreraAdminResource($catalogo->editarCarrera($request->user(), $carrera, $request->validated()));
    }

    // DELETE /api/v1/admin/carreras/{carrera}  (409 si tiene clases o estudiantes)
    public function destroy(Request $request, Carrera $carrera, CatalogoService $catalogo): Response
    {
        $catalogo->eliminarCarrera($request->user(), $carrera);

        return response()->noContent();
    }
}
