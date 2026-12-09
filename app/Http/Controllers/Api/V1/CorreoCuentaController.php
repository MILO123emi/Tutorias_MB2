<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\CodigoVerificacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CorreoCuentaController extends Controller
{
    public function __construct(private CodigoVerificacionService $codigos) {}

    // POST /api/v1/cuenta/correo/enviar-codigo
    public function enviarCodigo(Request $request): JsonResponse
    {
        $this->codigos->enviarCodigo($request->user()->email, 'REVALIDAR_CORREO');

        return response()->json([
            'message' => CodigoVerificacionService::mensajeEnviado($request->user()->email),
            'correo' => $request->user()->email,
            'expira_en_minutos' => config('tutorias.codigo_expira_minutos'),
            'reenviar_en_segundos' => config('tutorias.codigo_reenvio_segundos'),
        ]);
    }

    // POST /api/v1/cuenta/correo/verificar
    public function verificar(Request $request): JsonResponse
    {
        $datos = $request->validate(['codigo' => ['required', 'digits:6']]);
        $usuario = $request->user();

        $this->codigos->verificarCodigo($usuario->email, $datos['codigo'], 'REVALIDAR_CORREO');
        $usuario->forceFill(['email_verified_at' => now()])->save();

        return response()->json([
            'message' => 'Su correo quedó confirmado.',
            'usuario' => new UserResource($usuario->refresh()),
        ]);
    }
}
