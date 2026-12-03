<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CitacionResource;
use App\Models\Citacion;
use App\Services\CitacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CitacionController extends Controller
{
    // GET /api/v1/citaciones  (las citaciones dirigidas al usuario)
    public function index(Request $request): AnonymousResourceCollection
    {
        $citaciones = Citacion::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return CitacionResource::collection($citaciones);
    }

    // POST /api/v1/citaciones/{id}/enterado
    public function enterado(Request $request, int $id, CitacionService $citaciones): JsonResponse
    {
        $citaciones->marcarEnterada($request->user(), $id);

        return response()->json(['message' => 'La citación quedó marcada como enterada.']);
    }
}
