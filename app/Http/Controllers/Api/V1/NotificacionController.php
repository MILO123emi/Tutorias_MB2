<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificacionResource;
use App\Services\AvisoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificacionController extends Controller
{
    // GET /api/v1/notificaciones
    public function index(Request $request, AvisoService $avisos): AnonymousResourceCollection
    {
        return NotificacionResource::collection(
            $avisos->notificaciones($request->user(), $request->only(['buscar', 'orden', 'desde', 'hasta'])),
        );
    }

    // GET /api/v1/notificaciones/no-leidas  (contador para la campanita)
    public function noLeidas(Request $request): JsonResponse
    {
        return response()->json(['no_leidas' => $request->user()->unreadNotifications()->count()]);
    }

    // POST /api/v1/notificaciones/{id}/leida
    public function leida(Request $request, string $id): JsonResponse
    {
        $notificacion = $request->user()->notifications()->findOrFail($id);
        $notificacion->markAsRead();

        return response()->json(['message' => 'Notificación marcada como leída.']);
    }

    // POST /api/v1/notificaciones/leer-todas
    public function leerTodas(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'Todas sus notificaciones quedaron leídas.']);
    }
}
