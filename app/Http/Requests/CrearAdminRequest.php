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
            'password' => ['required', 'confirmed', Password::min(8)],
            'rol' => 'required|in:ADMIN,OBSERVADOR',
            'campus_id' => [$this->user()->esAdminPrincipal() ? 'required' : 'nullable', 'exists:campus,id'],
        ];
    }
}
