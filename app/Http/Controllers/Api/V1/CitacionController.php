<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CitacionResource;
use App\Services\AvisoService;
use App\Services\CitacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CitacionController extends Controller
{
    // GET /api/v1/citaciones  (las citaciones dirigidas al usuario)
    public function index(Request $request, AvisoService $avisos): AnonymousResourceCollection
    {
        $citaciones = $avisos->citacionesPaginadas($request->user(), $request->only(['buscar', 'orden', 'desde', 'hasta']));

        return CitacionResource::collection($citaciones);
    }

    // POST /api/v1/citaciones/{id}/enterado
    public function enterado(Request $request, int $id, CitacionService $citaciones): JsonResponse
    {
        $citaciones->marcarEnterada($request->user(), $id);

        return response()->json(['message' => 'La citación quedó marcada como enterada.']);
    }
}
