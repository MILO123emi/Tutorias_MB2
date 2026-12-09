<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltrarBitacoraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Búsqueda y orden por fecha; si el valor no sirve, el servicio lo ignora.
            'buscar' => ['nullable'],
            'orden' => ['nullable'],
            'tipo_evento' => ['nullable', 'string', 'max:50'],
            'actor_id' => ['nullable', 'integer'],
            // Búsqueda por nombre de la persona que hizo la acción
            'usuario' => ['nullable', 'string', 'max:100'],
            'entidad' => ['nullable', 'string', 'max:50'],
            'entidad_id' => ['nullable', 'integer'],
            'requiere_atencion' => ['nullable', 'in:0,1,true,false'],
            // Solo los eventos (!) que nadie ha revisado
            'pendientes' => ['nullable', 'in:0,1,true,false'],
            'desde' => ['nullable'],
            'hasta' => ['nullable'],
        ];
    }
}
