<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarMateriasAdminRequest;
use App\Http\Requests\GuardarMateriaAdminRequest;
use App\Http\Resources\MateriaAdminResource;
use App\Models\Materia;
use App\Services\CatalogoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MateriaAdminController extends Controller
{
    // GET /api/v1/admin/materias?buscar=&facultad_id=&carrera_id=&page=
    public function index(FiltrarMateriasAdminRequest $request, CatalogoService $catalogo): AnonymousResourceCollection
    {
        return MateriaAdminResource::collection($catalogo->materias($request->validated()));
    }

    // POST /api/v1/admin/materias
    public function store(GuardarMateriaAdminRequest $request, CatalogoService $catalogo): JsonResponse
    {
        return (new MateriaAdminResource($catalogo->crearMateria($request->user(), $request->validated())))
            ->response()->setStatusCode(201);
    }

    // PUT /api/v1/admin/materias/{materia}
    public function update(GuardarMateriaAdminRequest $request, Materia $materia, CatalogoService $catalogo): MateriaAdminResource
    {
        return new MateriaAdminResource($catalogo->editarMateria($request->user(), $materia, $request->validated()));
    }

    // DELETE /api/v1/admin/materias/{materia}  (409 si tiene tutorías o tutores)
    public function destroy(Request $request, Materia $materia, CatalogoService $catalogo): Response
    {
        $catalogo->eliminarMateria($request->user(), $materia);

        return response()->noContent();
    }
}
