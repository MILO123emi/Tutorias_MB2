<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RechazarFotoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('motivo'))) {
            $this->merge(['motivo' => trim($this->input('motivo'))]);
        }
    }

    public function authorize(): bool
    {
        // Las fotos las revisa el validador además del admin.
        $u = $this->user();

        return $u !== null && ($u->esAdmin() || $u->esValidador());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
            'estado' => ['prohibited'], 'revisado_por' => ['prohibited'],
            'foto_nueva_url' => ['prohibited'], 'user_id' => ['prohibited'],
        ];
    }
}
