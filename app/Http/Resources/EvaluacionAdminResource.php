<?php

namespace App\Http\Resources;

use App\Models\Evaluacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Evaluacion */
class EvaluacionAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => $this->created_at,
            'tutor' => ['id' => $this->tutor->id, 'name' => $this->tutor->name],
            'estudiante' => ['id' => $this->estudiante->id, 'name' => $this->estudiante->name],
            'materia' => ['id' => $this->tutoria->materia->id, 'nombre' => $this->tutoria->materia->nombre],
            'puntuacion' => $this->puntuacion,
            'comentario' => $this->comentario,
        ];
    }
}
