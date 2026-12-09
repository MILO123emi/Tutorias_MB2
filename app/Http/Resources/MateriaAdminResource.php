<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MateriaAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'carrera_id' => $this->carrera_id,
            'carrera' => $this->carrera ? ['id' => $this->carrera->id, 'codigo' => $this->carrera->codigo, 'nombre' => $this->carrera->nombre] : null,
            // Una clase con tutorías o con tutores que la enseñan no se puede borrar.
            'en_uso' => (bool) ($this->tutorias_exists || $this->tutores_exists),
        ];
    }
}
