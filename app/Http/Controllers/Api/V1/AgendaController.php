<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TutoriaResource;
use App\Services\ConsultaWebService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class AgendaController extends Controller
{
    public function index(Request $request, ConsultaWebService $consultas): AnonymousResourceCollection
    {
        $datos = $request->validate(['tipo' => ['nullable', Rule::in(['hoy', 'proximas', 'historial'])]]);
        $tutorias = $consultas->agenda($request->user(), $datos['tipo'] ?? 'hoy', $request->only(['buscar', 'orden', 'desde', 'hasta']));

        $recursos = TutoriaResource::collection($tutorias);
        $recursos->collection->each->conContacto();

        return $recursos;
    }
}
