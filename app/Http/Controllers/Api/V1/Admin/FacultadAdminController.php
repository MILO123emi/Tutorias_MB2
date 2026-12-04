<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarFacultadesRequest;
use App\Http\Requests\GuardarFacultadRequest;
use App\Http\Resources\FacultadResource;
use App\Models\Facultad;
use App\Services\CatalogoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FacultadAdminController extends Controller
{
    // GET /api/v1/admin/facultades?buscar=&page=  (todas=1 devuelve todas, sin paginar)
    public function index(FiltrarFacultadesRequest $request, CatalogoService $catalogo): AnonymousResourceCollection
    {
        return FacultadResource::collection($catalogo->facultades($request->validated()));
    }

    // POST /api/v1/admin/facultades
    public function store(GuardarFacultadRequest $request, CatalogoService $catalogo): JsonResponse
    {
        return (new FacultadResource($catalogo->crearFacultad($request->user(), $request->validated())))
            ->response()->setStatusCode(201);
    }

    // PUT /api/v1/admin/facultades/{facultad}
    public function update(GuardarFacultadRequest $request, Facultad $facultad, CatalogoService $catalogo): FacultadResource
    {
        return new FacultadResource($catalogo->editarFacultad($request->user(), $facultad, $request->validated()));
    }

    // DELETE /api/v1/admin/facultades/{facultad}  (409 si tiene clases)
    public function destroy(Request $request, Facultad $facultad, CatalogoService $catalogo): Response
    {
        $catalogo->eliminarFacultad($request->user(), $facultad);

        return response()->noContent();
    }
}
