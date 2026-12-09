<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\CitacionResource;
use App\Http\Resources\NotificacionResource;
use App\Services\AvisoService;
use App\Services\CitacionService;
use App\Services\Listado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AvisoController extends Controller
{
    public function index(Request $request, AvisoService $avisos): InertiaResponse
    {
        $usuario = $request->user();
        // Se arma la lista antes de marcarlas como leídas, para resaltar las nuevas.
        $notificaciones = NotificacionResource::collection($avisos->notificaciones($usuario, Listado::desde($request)))
            ->response()->getData(true);
        $usuario->unreadNotifications()->update(['read_at' => now()]);

        return Inertia::render('estudiante/AvisosView', [
            'notificaciones' => $notificaciones,
            'citaciones' => CitacionResource::collection(
                $avisos->citaciones($usuario, Listado::desde($request)),
            )->resolve(),
        ]);
    }

    public function enterado(Request $request, int $id, CitacionService $citaciones): RedirectResponse
    {
        $citaciones->marcarEnterada($request->user(), $id);

        return back()->with('ok', 'La citación quedó marcada como enterada.');
    }
}
