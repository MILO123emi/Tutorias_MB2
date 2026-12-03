<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarMateriasTutorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esTutorAprobado() ?? false;
    }

    public function rules(): array
    {
        return [
            'materias' => ['required', 'array', 'min:1', 'max:10'],
            'materias.*' => ['required', 'integer', 'distinct', Rule::exists('materias', 'id')->where('carrera_id', $this->user()->carrera_id)],
        ];
    }

    public function messages(): array
    {
        return ['materias.*.exists' => 'Solo puede elegir materias de su carrera.'];
    }
}
