<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarEdicionesPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() || $this->user()?->esValidador();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            // Búsqueda y orden por fecha; si el valor no sirve, el servicio lo ignora.
            'buscar' => ['nullable'],
            'orden' => ['nullable'],
            'desde' => ['nullable'],
            'hasta' => ['nullable'],
            'estado' => ['sometimes', Rule::in(['PENDIENTE', 'APROBADA', 'RECHAZADA'])],
            'campus_id' => [$this->user()->esAdminPrincipal() ? 'nullable' : 'prohibited', 'integer', 'exists:campus,id'],
        ];
    }
}
