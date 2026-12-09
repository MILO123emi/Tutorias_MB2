<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Se lanza cuando el servidor de correo no aceptó el código. La API responde 503;
// los controladores web la convierten en un error del formulario.
class CorreoNoEnviadoException extends Exception
{
    public const MENSAJE = 'No se pudo enviar el correo. Intente de nuevo en unos minutos.';

    public function __construct()
    {
        parent::__construct(self::MENSAJE);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'codigo' => 'CORREO_NO_ENVIADO'], 503);
    }
}
