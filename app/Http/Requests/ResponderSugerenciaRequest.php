<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResponderSugerenciaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('respuesta'))) {
            $this->merge(['respuesta' => trim($this->input('respuesta'))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['respuesta' => ['required', 'string', 'min:10', 'max:2000']];
    }
}
