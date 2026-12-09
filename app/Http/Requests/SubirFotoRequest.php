<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubirFotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->user()?->esValidador();
    }

    /**
     * jpg/png/webp, máximo 4 MB (4096 KB) (RNF-05).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => 'Debe elegir una imagen.',
            'foto.image' => 'El archivo debe ser una imagen.',
            'foto.mimes' => 'La imagen debe ser jpg, png o webp.',
            'foto.max' => 'La imagen no puede pesar más de 4 MB.',
            // Si el servidor corta el archivo antes de validar, llega como subida fallida.
            'foto.uploaded' => 'No se pudo subir la imagen. Revise que no pese más de 4 MB.',
        ];
    }
}
