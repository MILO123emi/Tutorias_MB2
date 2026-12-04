<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltrarFacultadesRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:120'],
            'todas' => ['nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
