<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CrearAdminRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::defaults()],
            'rol' => 'required|in:ADMIN',
            'campus_id' => [$this->user()->esAdminPrincipal() ? 'required' : 'nullable', 'integer', 'exists:campus,id'],
            // Solo un admin principal puede nombrar a otro principal. El admin de campus puede
            // mandar `false`, pero `true` se rechaza (`prohibited` también rechazaría `false`).
            'es_admin_principal' => $this->user()->esAdminPrincipal() ? ['sometimes', 'boolean'] : ['sometimes', 'nullable', 'declined'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Ese correo ya tiene una cuenta. Use un correo nuevo.',
        ];
    }
}
