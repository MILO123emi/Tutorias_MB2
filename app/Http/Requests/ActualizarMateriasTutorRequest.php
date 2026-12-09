<?php

namespace App\Http\Requests;

use App\Models\Materia;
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
            'materias.*' => ['required', 'integer', 'distinct', Rule::in(Materia::paraCarrera($this->user()->carrera_id)->pluck('id')->all())],
        ];
    }

    public function messages(): array
    {
        return ['materias.*.in' => 'Solo puede elegir materias de su carrera o generales.'];
    }
}
