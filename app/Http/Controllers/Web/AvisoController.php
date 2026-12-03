<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\CitacionResource;
use App\Http\Resources\NotificacionResource;
use App\Models\Citacion;
use App\Services\CitacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AvisoController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $usuario = $request->user();
        // Se arma la lista antes de marcarlas como leídas, para resaltar las nuevas.
        $notificaciones = NotificacionResource::collection($usuario->notifications()->paginate(15))
            ->response()->getData(true);
        $usuario->unreadNotifications()->update(['read_at' => now()]);

        return Inertia::render('estudiante/AvisosView', [
            'notificaciones' => $notificaciones,
            'citaciones' => CitacionResource::collection(
                Citacion::where('user_id', $usuario->id)->latest()->orderByDesc('id')->limit(20)->get(),
            )->resolve(),
        ]);
    }

    public function enterado(Request $request, int $id, CitacionService $citaciones): RedirectResponse
    {
        $citaciones->marcarEnterada($request->user(), $id);

        return back()->with('ok', 'La citación quedó marcada como enterada.');
    }
}
