<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltrarEvaluacionesRequest extends FormRequest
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
            'desde' => ['nullable'],
            'hasta' => ['nullable'],
            'tutor_id' => ['nullable', 'integer', 'exists:users,id'],
            'puntuacion' => ['nullable', 'integer', 'between:1,5'],
            'solo_con_comentario' => ['nullable', 'in:0,1,true,false'],
            'campus_id' => [$this->user()->esAdminPrincipal() ? 'nullable' : 'prohibited', 'integer', 'exists:campus,id'],
        ];
    }
}
