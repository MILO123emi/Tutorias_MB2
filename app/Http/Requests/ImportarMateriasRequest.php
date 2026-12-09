<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportarMateriasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdminPrincipal() ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'extensions:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', 'max:1024'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Elija el archivo CSV.',
            'archivo.file' => 'Elija un archivo válido.',
            'archivo.extensions' => 'El archivo debe ser un CSV.',
            'archivo.mimetypes' => 'El archivo debe ser un CSV.',
            'archivo.max' => 'El archivo pesa más de 1 MB.',
            'archivo.uploaded' => 'No se pudo subir el archivo.',
        ];
    }
}
