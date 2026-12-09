<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TutoriaResource;
use App\Services\ConsultaWebService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class MisTutoriasController extends Controller
{
    // GET /api/v1/mis-tutorias?tipo=proximas|historial&page=
    // Próximas: las CONFIRMADA (también las que ya empezaron y esperan "Sí se dio la tutoría").
    // Historial: todas las demás, de la más reciente a la más vieja.
    public function index(Request $request, ConsultaWebService $consultas): AnonymousResourceCollection
    {
        $datos = $request->validate([
            'tipo' => ['nullable', Rule::in(['proximas', 'historial'])],
        ]);

        return TutoriaResource::collection($consultas->misTutorias($request->user(), $datos['tipo'] ?? 'proximas', $request->only(['buscar', 'orden', 'desde', 'hasta'])));
    }
}
