<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CambiarAdminPrincipalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->esAdminPrincipal();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'es_admin_principal' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'es_admin_principal.required' => 'Indique si será administrador principal.',
            'es_admin_principal.boolean' => 'Indique si será administrador principal.',
        ];
    }
}
