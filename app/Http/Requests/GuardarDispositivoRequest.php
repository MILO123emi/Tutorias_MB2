<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarDispositivoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('fcm_token') && $this->has('token')) {
            $this->merge(['fcm_token' => $this->input('token')]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fcm_token' => ['required', 'string', 'max:255'],
            'token' => ['sometimes', 'string', 'max:255'],
            'plataforma' => ['sometimes', 'nullable', 'in:android,ios,web'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fcm_token.required' => 'Falta el token del dispositivo.',
        ];
    }
}
