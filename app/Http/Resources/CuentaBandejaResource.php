<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class CuentaBandejaResource extends UserResource
{
    public function toArray(Request $request): array
    {
        return array_intersect_key(parent::toArray($request), array_flip([
            'id', 'name', 'email', 'foto_url', 'numero_cuenta', 'campus', 'carrera',
        ])) + ['revision_solicitada_at' => $this->revision_solicitada_at?->toIso8601String()];
    }
}
