<?php

namespace App\Http\Requests;

use App\Models\Campus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCampusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdminPrincipal() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $campus = $this->route('campus');
        $id = $campus instanceof Campus ? $campus->id : null;

        return [
            'nombre' => ['required', 'string', 'max:255', Rule::unique('campus', 'nombre')->ignore($id)],
            'ciudad' => ['required', 'string', 'max:255'],
            'direccion' => ['required', 'string', 'max:255'],
            // Números con espacios, guiones, paréntesis o +504; sin letras.
            'telefono' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s()\-]{6,}$/'],
            // Al crear el campus queda activo si no se manda; al editar hay que decirlo.
            'activo' => [$id ? 'required' : 'sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un campus con ese nombre.',
            'nombre.required' => 'Escriba el nombre del campus.',
            'ciudad.required' => 'Escriba la ciudad.',
            'direccion.required' => 'Escriba la dirección.',
            'telefono.regex' => 'Escriba un teléfono válido, solo con números (por ejemplo 2222-0000).',
        ];
    }
}
