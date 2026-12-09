<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitarEdicionPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'ESTUDIANTE';
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'numero_cuenta' => ['sometimes', 'required', 'digits:13', Rule::unique('users', 'numero_cuenta')->ignore($this->user()->id)],
            'carrera_id' => ['sometimes', 'required', 'integer', 'exists:carreras,id'],
            'campus_id' => ['sometimes', 'required', 'integer', Rule::exists('campus', 'id')->where('activo', true)],
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
