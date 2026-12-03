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
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', Password::defaults()],
            'rol' => 'required|in:ADMIN',
            'campus_id' => [$this->user()->esAdminPrincipal() ? 'required' : 'nullable', 'exists:campus,id'],
            // Solo un admin principal puede nombrar a otro principal.
            'es_admin_principal' => [$this->user()->esAdminPrincipal() ? 'sometimes' : 'prohibited', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Ese correo ya tiene una cuenta. Use un correo nuevo.',
        ];
    }
}
