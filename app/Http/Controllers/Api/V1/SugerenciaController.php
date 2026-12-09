<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearSugerenciaRequest;
use App\Http\Resources\SugerenciaResource;
use App\Models\Sugerencia;
use App\Services\SugerenciaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SugerenciaController extends Controller
{
    // GET /api/v1/sugerencias  (lo que envió el usuario, con su estado y respuesta)
    public function index(Request $request, SugerenciaService $buzon): AnonymousResourceCollection
    {
        return SugerenciaResource::collection($buzon->misSugerencias($request->user(), $request->only(['buscar', 'orden', 'desde', 'hasta'])));
    }

    // POST /api/v1/sugerencias
    public function store(CrearSugerenciaRequest $request, SugerenciaService $buzon): JsonResponse
    {
        $sugerencia = $buzon->crear($request->user(), $request->validated());

        return (new SugerenciaResource($sugerencia))->response()->setStatusCode(201);
    }

    // GET /api/v1/sugerencias/{id}
    public function show(Request $request, int $id): SugerenciaResource
    {
        $sugerencia = Sugerencia::where('autor_id', $request->user()->id)
            ->with(['tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante'])
            ->findOrFail($id);

        return new SugerenciaResource($sugerencia);
    }
}
