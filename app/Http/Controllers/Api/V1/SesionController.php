<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\Dispositivo;
use App\Services\CuentaService;
use App\Services\EdicionPerfilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SesionController extends Controller
{
    public function __construct(private CuentaService $cuentas) {}

    // POST /api/v1/auth/login
    public function login(LoginRequest $request): JsonResponse
    {
        $resultado = $this->cuentas->login(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('device_name') ?? 'app',
        );

        return response()->json([
            'message' => 'Sesión iniciada.',
            'token' => $resultado['token'],
            'usuario' => new UserResource($resultado['user']->load('carrera')),
        ]);
    }

    // POST /api/v1/auth/logout
    public function logout(Request $request): JsonResponse
    {
        // Si la app manda su token FCM, se borra el dispositivo para no seguir mandándole push.
        if ($fcmToken = $request->input('fcm_token')) {
            Dispositivo::where('user_id', $request->user()->id)
                ->where('fcm_token', $fcmToken)
                ->delete();
        }

        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    // GET /api/v1/auth/yo
    public function yo(Request $request, EdicionPerfilService $ediciones): JsonResponse
    {
        return response()->json([
            'usuario' => new UserResource($request->user()->load('carrera')),
            'edicion_pendiente' => $ediciones->tienePendiente($request->user()),
        ]);
    }
}
