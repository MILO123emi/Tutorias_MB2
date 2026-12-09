<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->rol, ['ESTUDIANTE', 'ADMIN'], true);
    }

    /**
     * Deja el teléfono solo con dígitos antes de validar (acepta "1234-5678").
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('telefono')) {
            $this->merge([
                'telefono' => preg_replace('/\D/', '', (string) $this->input('telefono')),
            ]);
        }
    }

    /**
     * El correo no se incluye a propósito: no se puede cambiar (RF-06).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'regex:/^\d{8}$/'],
            'email' => ['prohibited'],
        ];

        if ($this->user()?->rol === 'ESTUDIANTE') {
            $rules['carrera_id'] = ['required', 'integer', 'exists:carreras,id'];
        } else {
            $rules['carrera_id'] = ['prohibited'];
        }

        if ($this->user()?->esAdmin()) {
            // Opcional en la API: la app anterior no lo manda y su campus queda igual.
            $rules['campus_id'] = ['sometimes', 'required', 'integer', Rule::exists('campus', 'id')->where('activo', true)];
        } else {
            $rules['campus_id'] = ['prohibited'];
        }

        return $rules;
    }

    protected function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $usuario = $this->user();
            if ($usuario?->rol !== 'ESTUDIANTE') {
                return;
            }

            if ($this->input('name') !== $usuario->name) {
                $validator->errors()->add('name', 'Este dato se cambia con una solicitud en Ediciones de perfil.');
            }

            if ((int) $this->input('carrera_id') !== (int) $usuario->carrera_id) {
                $validator->errors()->add('carrera_id', 'Este dato se cambia con una solicitud en Ediciones de perfil.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.regex' => 'El teléfono debe tener 8 dígitos (ej: 1234-5678).',
            'campus_id.required' => 'Elija un campus activo.',
            'campus_id.integer' => 'Elija un campus activo.',
            'campus_id.exists' => 'Elija un campus activo.',
            'carrera_id.required' => 'La carrera es obligatoria.',
            'carrera_id.exists' => 'La carrera seleccionada no existe.',
            'email.prohibited' => 'El correo electrónico no se puede cambiar.',
        ];
    }
}
