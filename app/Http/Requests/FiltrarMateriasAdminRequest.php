<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltrarMateriasAdminRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:120'],
            'facultad_id' => ['nullable', 'integer'],
            'carrera_id' => ['nullable', 'integer'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
