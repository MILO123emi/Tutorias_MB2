<?php

namespace App\Http\Requests;

use App\Models\Sugerencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarSugerenciasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'estado' => ['sometimes', Rule::in(Sugerencia::ESTADOS)],
            'tipo' => ['nullable', Rule::in(Sugerencia::TIPOS)],
            'campus_id' => [$this->user()->esAdminPrincipal() ? 'nullable' : 'prohibited', 'nullable', 'integer', 'exists:campus,id'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
