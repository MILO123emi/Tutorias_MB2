<?php

namespace App\Http\Resources;

use App\Models\Sugerencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sugerencia */
class SugerenciaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'categoria' => $this->categoria,
            'asunto' => $this->asunto,
            'descripcion' => $this->descripcion,
            'estado' => $this->estado,
            'respuesta' => $this->respuesta,
            'atendida_at' => $this->atendida_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'tutoria' => $this->whenLoaded('tutoria', fn () => $this->tutoria ? [
                'id' => $this->tutoria->id,
                'materia' => $this->tutoria->materia?->nombre,
                'fecha' => $this->tutoria->fecha?->format('Y-m-d'),
                'hora_inicio' => $this->tutoria->hora_inicio,
                'tutor' => $this->tutoria->tutor?->only(['id', 'name']),
                'estudiante' => $this->tutoria->estudiante?->only(['id', 'name']),
            ] : null),
            // Quién escribió y quién atendió solo lo ve la administración (la consulta del autor no los carga).
            'autor' => $this->whenLoaded('autor', fn () => [
                'id' => $this->autor->id,
                'name' => $this->autor->name,
                'email' => $this->autor->email,
                'foto_url' => $this->autor->foto_url,
                'numero_cuenta' => $this->autor->numero_cuenta,
                'es_tutor' => $this->autor->esTutorAprobado(),
                'campus' => $this->autor->campus?->only(['id', 'nombre']),
                'carrera' => $this->autor->carrera?->only(['id', 'nombre']),
            ]),
            'atendida_por' => $this->whenLoaded('atendidaPor', fn () => $this->atendidaPor?->only(['id', 'name'])),
        ];
    }
}
