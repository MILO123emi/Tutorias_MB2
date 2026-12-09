<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCarreraRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            // El código va en mayúsculas y sin ningún espacio.
            'codigo' => is_string($this->codigo) ? mb_strtoupper(preg_replace('/\s+/u', '', $this->codigo)) : $this->codigo,
            'nombre' => is_string($this->nombre) ? trim($this->nombre) : $this->nombre,
            'facultad' => is_string($this->facultad) ? (trim($this->facultad) ?: null) : $this->facultad,
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $actual = $this->route('carrera');

        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('carreras', 'codigo')->ignore($actual)],
            'nombre' => ['required', 'string', 'max:120', Rule::unique('carreras', 'nombre')->ignore($actual)],
            'facultad' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'codigo.unique' => 'Ya existe una carrera con ese código.',
            'nombre.unique' => 'Ya existe una carrera con ese nombre.',
            'codigo.required' => 'Escriba el código de la carrera.',
            'nombre.required' => 'Escriba el nombre de la carrera.',
            'codigo.max' => 'El código puede tener hasta 20 caracteres.',
            'nombre.max' => 'El nombre puede tener hasta 120 caracteres.',
        ];
    }
}
