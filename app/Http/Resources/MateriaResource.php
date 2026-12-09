<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MateriaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'carrera_id' => $this->carrera_id,
            'carrera' => $this->carrera ? ['id' => $this->carrera->id, 'nombre' => $this->carrera->nombre] : null,
        ];
    }
}
