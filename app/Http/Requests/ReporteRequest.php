<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'formato' => ['required', Rule::in(['csv', 'pdf'])],
            'facultad' => ['nullable', 'string', 'max:120'],
            'usuario_id' => [Rule::requiredIf(fn () => $this->route('tipo') === 'tutor'), 'nullable', 'integer'],
            'buscar' => ['nullable', 'string', 'max:120'],
            'orden' => ['nullable', 'in:asc,desc'],
            'tipo' => ['nullable', 'string', 'max:50'],
            'grupo' => ['nullable', Rule::in(['tutor', 'estudiante', 'inasistencia', 'sin_confirmar'])],
            'revisado' => ['nullable', 'in:0,1,true,false'],
            'desde' => ['nullable'],
            'hasta' => ['nullable'],
            'tutor_id' => ['nullable', 'integer'],
            'estudiante_id' => ['nullable', 'integer'],
            'materia_id' => ['nullable', 'integer'],
            'tipo_evento' => ['nullable', 'string', 'max:50'],
            'actor_id' => ['nullable', 'integer'],
            'usuario' => ['nullable', 'string', 'max:100'],
            'entidad' => ['nullable', 'string', 'max:50'],
            'entidad_id' => ['nullable', 'integer'],
            'requiere_atencion' => ['nullable', 'in:0,1,true,false'],
            'pendientes' => ['nullable', 'in:0,1,true,false'],
            'puntuacion' => ['nullable', 'integer', 'between:1,5'],
            'solo_con_comentario' => ['nullable', 'in:0,1,true,false'],
        ];
    }
}
