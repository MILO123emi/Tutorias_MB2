<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarMateriaAdminRequest extends FormRequest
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
        $actual = $this->route('materia');

        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('materias', 'codigo')->ignore($actual)],
            'nombre' => [
                'required', 'string', 'max:120',
                // La base ya impide repetir el nombre dentro de una carrera.
                Rule::unique('materias', 'nombre')->where('carrera_id', $this->input('carrera_id'))->ignore($actual),
            ],
            'carrera_id' => ['required', 'integer', 'exists:carreras,id'],
            'facultad_id' => ['required', 'integer', 'exists:facultades,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'codigo.unique' => 'Ya existe una clase con ese código.',
            'nombre.unique' => 'Esa carrera ya tiene una clase con ese nombre.',
            'codigo.required' => 'Escriba el código de la clase.',
            'nombre.required' => 'Escriba el nombre de la clase.',
            'codigo.max' => 'El código puede tener hasta 20 caracteres.',
            'nombre.max' => 'El nombre puede tener hasta 120 caracteres.',
            'carrera_id.required' => 'Elija la carrera.',
            'carrera_id.exists' => 'Elija una carrera de la lista.',
            'facultad_id.required' => 'Elija la facultad.',
            'facultad_id.exists' => 'Elija una facultad de la lista.',
        ];
    }
}
