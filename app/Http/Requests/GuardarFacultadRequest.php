<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarFacultadRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => is_string($this->codigo) ? mb_strtoupper(trim($this->codigo)) : $this->codigo,
            'nombre' => is_string($this->nombre) ? trim($this->nombre) : $this->nombre,
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $actual = $this->route('facultad');

        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('facultades', 'codigo')->ignore($actual)],
            'nombre' => ['required', 'string', 'max:120', Rule::unique('facultades', 'nombre')->ignore($actual)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'codigo.unique' => 'Ya existe una facultad con ese código.',
            'nombre.unique' => 'Ya existe una facultad con ese nombre.',
            'codigo.required' => 'Escriba el código de la facultad.',
            'nombre.required' => 'Escriba el nombre de la facultad.',
            'codigo.max' => 'El código puede tener hasta 20 caracteres.',
            'nombre.max' => 'El nombre puede tener hasta 120 caracteres.',
        ];
    }
}
