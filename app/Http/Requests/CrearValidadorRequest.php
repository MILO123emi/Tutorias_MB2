<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CrearValidadorRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'campus_id' => [$this->user()->esAdminPrincipal() ? 'required' : 'prohibited', 'exists:campus,id'],
            'user_id' => ['prohibited'],
        ];
    }
}
