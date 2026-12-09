<?php

namespace App\Http\Requests;

use App\Models\Campus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarNoRealizadasRequest extends FormRequest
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
            'tipo' => ['nullable', Rule::in([
                'CANCELADA_TUTOR', 'CANCELADA_ESTUDIANTE', 'NO_ASISTIO_ESTUDIANTE', 'NO_ASISTIO_TUTOR', 'SIN_CONFIRMAR',
            ])],
            // Pestañas del diseño: tutor, estudiante, inasistencia, sin_confirmar
            'grupo' => ['nullable', Rule::in(['tutor', 'estudiante', 'inasistencia', 'sin_confirmar'])],
            'revisado' => ['nullable', 'in:0,1,true,false'],
            // El rango es sobre la fecha de la tutoría, no la del reporte
            'desde' => ['nullable'],
            'hasta' => ['nullable'],
            'tutor_id' => ['nullable', 'integer'],
            'estudiante_id' => ['nullable', 'integer'],
            'materia_id' => ['nullable', 'integer'],
            'campus_id' => [
                $this->user()?->esAdminPrincipal() ? 'nullable' : 'prohibited',
                Rule::in([...Campus::pluck('id')->map(fn ($id) => (string) $id)->all(), 'todos']),
            ],
        ];
    }
}
