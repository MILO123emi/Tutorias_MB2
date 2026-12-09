<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarreraAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'facultad' => $this->facultad,
            'materias_count' => (int) ($this->materias_count ?? 0),
            // Una carrera con clases o con estudiantes no se puede borrar.
            'en_uso' => (int) ($this->materias_count ?? 0) > 0 || (bool) $this->users_exists,
        ];
    }
}
