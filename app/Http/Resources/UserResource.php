<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'rol' => $this->rol,
            'carrera_id' => $this->carrera_id,
            'carrera' => $this->whenLoaded('carrera', fn () => [
                'id' => $this->carrera->id,
                'nombre' => $this->carrera->nombre,
            ]),
            'telefono' => $this->telefono,
            'foto_url' => $this->foto_url,
            'activo' => $this->activo,
            'es_tutor_aprobado' => $this->esTutorAprobado(),
            'estado_cuenta' => $this->estado_cuenta,
            'motivo_rechazo' => $this->validaciones()->where('resultado', 'RECHAZADA')->latest('created_at')->value('motivo'),
            'categoria_motivo' => $this->validaciones()->where('resultado', 'RECHAZADA')->latest('created_at')->value('categoria_motivo'),
            'campus_id' => $this->campus_id,
            'campus' => $this->campus ? ['id' => $this->campus->id, 'nombre' => $this->campus->nombre] : null,
            'numero_cuenta' => $request->user()?->id === $this->id || $request->user()?->esAdmin() || $request->user()?->esValidador() ? $this->numero_cuenta : null,
            'es_validador' => $this->esValidador(),
            'es_admin_principal' => (bool) $this->es_admin_principal,
            'correo_vigente' => $this->correoVigente(),
            'correo_verificado_en' => $this->email_verified_at?->toIso8601String(),
            'revision_solicitada_at' => $this->revision_solicitada_at?->toIso8601String(),
        ];
    }
}
