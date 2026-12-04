<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $materias = $this->relationLoaded('materias') ? $this->materias : collect();
        $carrera = $this->carrera;
        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'foto_url' => $this->foto_url,
            'carrera' => $carrera ? ['id' => $carrera->id, 'codigo' => $carrera->codigo, 'nombre' => $carrera->nombre] : null,
            'materias' => $materias->map(fn ($materia) => ['id' => $materia->id, 'codigo' => $materia->codigo, 'nombre' => $materia->nombre])->values(),
        ];
        $atributos = $this->resource->getAttributes();
        if ($request->query('tipo') === 'tutores' || array_key_exists('tutorias_completadas_count', $atributos) || array_key_exists('tutorias_completadas', $atributos)) {
            $data['tutorias_completadas'] = (int) ($this->tutorias_completadas_count ?? $this->tutorias_completadas ?? 0);
        }

        return $data;
    }
}
