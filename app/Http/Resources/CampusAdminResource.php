<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampusAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'ciudad' => $this->ciudad,
            'direccion' => $this->direccion,
            'telefono' => $this->telefono,
            'activo' => (bool) $this->activo,
            'usuarios_activos' => $this->when(isset($this->usuarios_activos), fn () => (int) $this->usuarios_activos),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
