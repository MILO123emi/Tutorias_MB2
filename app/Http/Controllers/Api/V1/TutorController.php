<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TutorResource;
use App\Services\ConsultaWebService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TutorController extends Controller
{
    // GET /api/v1/tutores?carrera_id=&materia_id=&modalidad=&buscar=&page=
    // Por defecto filtra por la carrera del usuario; carrera_id=todas quita el filtro.
    public function index(Request $request, ConsultaWebService $consultas): AnonymousResourceCollection
    {
        $datos = $request->validate([
            'carrera_id' => ['nullable', function (string $atributo, mixed $valor, \Closure $falla) {
                if ($valor !== 'todas' && ! ctype_digit((string) $valor)) {
                    $falla('La carrera no es válida.');
                }
            }],
            'materia_id' => ['nullable', 'integer'],
            'asignatura_id' => ['nullable', 'integer'],
            'modalidad' => ['nullable', Rule::in(['PRESENCIAL', 'VIRTUAL'])],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);

        return TutorResource::collection($consultas->tutores($request->user(), $datos));
    }

    // GET /api/v1/tutores/{id}
    public function show(Request $request, int $id, ConsultaWebService $consultas): TutorResource
    {
        return (new TutorResource($consultas->tutor($id, $request->user())))->conDetalle();
    }
}
