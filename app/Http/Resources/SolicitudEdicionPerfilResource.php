<?php

namespace App\Http\Resources;

use App\Models\SolicitudEdicionPerfil;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SolicitudEdicionPerfil */
class SolicitudEdicionPerfilResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'campus_id' => $this->campus_id,
            'cambios' => $this->cambios,
            'motivo' => $this->motivo,
            'estado' => $this->resource->getAttribute('estado'),
            'motivo_rechazo' => $this->motivo_rechazo,
            'revisado_at' => $this->revisado_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'usuario' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'foto_url' => $this->user->foto_url,
                'numero_cuenta' => $this->user->numero_cuenta,
                'es_tutor' => $this->user->esTutorAprobado(),
                'campus' => $this->user->campus?->only(['id', 'nombre']),
                'carrera' => $this->user->carrera?->only(['id', 'nombre']),
            ]),
        ];
    }
}

