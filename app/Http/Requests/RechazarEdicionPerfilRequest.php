<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RechazarEdicionPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() || $this->user()?->esValidador();
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:10', 'max:500']];
    }
}
