<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->rol, ['ESTUDIANTE', 'ADMIN'], true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'email' => ['prohibited'],
            'telefono' => $this->user()->esAdmin()
                ? ['nullable', 'string', 'regex:/^\d{8}$/']
                : ['required', 'string', 'regex:/^\d{8}$/'],
        ];

        if ($this->user()->esAdmin()) {
            $rules['name'] = ['required', 'string', 'max:255'];
        } else {
            $rules['name'] = ['prohibited'];
        }

        return $rules;
    }
}
