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
            'email' => ['required', config('magnus.validar_dns_correo') ? 'email:rfc,dns' : 'email:rfc', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            // El validador queda en el campus de quien lo crea.
            'campus_id' => ['prohibited'],
            'user_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'No encontramos el dominio de este correo. Revise que esté bien escrito.',
            'email.unique' => 'Ese correo ya tiene una cuenta. Use un correo nuevo, distinto al del becado.',
        ];
    }
}
