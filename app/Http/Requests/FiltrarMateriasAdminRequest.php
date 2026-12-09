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
            'orden' => ['nullable'],
            'desde' => ['nullable'],
            'hasta' => ['nullable'],
            'carrera_id' => ['nullable', function (string $campo, mixed $valor, \Closure $fallar): void {
                if ($valor !== 'generales' && filter_var($valor, FILTER_VALIDATE_INT) === false) {
                    $fallar('Elija una carrera o Generales.');
                }
            }],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
