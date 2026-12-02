<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RechazarCuentaRequest extends FormRequest
{
    public function rules(): array
    {
        return ['categoria_motivo' => 'required|in:FOTO,NUMERO_CUENTA,CAMPUS,DATOS,OTRO', 'motivo' => 'required|string|min:10|max:500'];
    }
}
