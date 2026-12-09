<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->rol, ['ESTUDIANTE', 'ADMIN'], true);
    }

    // Acepta "9988-7766": deja solo los dígitos antes de validar.
    protected function prepareForValidation(): void
    {
        if ($this->has('telefono')) {
            $this->merge(['telefono' => preg_replace('/\D/', '', (string) $this->input('telefono'))]);
        }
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
            $rules['campus_id'] = ['required', 'integer', Rule::exists('campus', 'id')->where('activo', true)];
        } else {
            $rules['name'] = ['prohibited'];
            $rules['campus_id'] = ['prohibited'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'campus_id.required' => 'Elija un campus activo.',
            'campus_id.integer' => 'Elija un campus activo.',
            'campus_id.exists' => 'Elija un campus activo.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.regex' => 'El teléfono debe tener 8 dígitos (ej: 9988-7766).',
        ];
    }
}
