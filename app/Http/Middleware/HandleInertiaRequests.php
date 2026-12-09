<?php

namespace App\Http\Middleware;

use App\Models\Citacion;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => fn () => ($usuario = $request->user())
                    ? [...$usuario->toArray(), 'campus' => $usuario->campus?->only(['id', 'nombre'])]
                    : null,
            ],
            'rol' => [
                'es_admin' => $request->user()?->esAdmin() ?? false,
                'es_admin_principal' => $request->user()?->esAdminPrincipal() ?? false,
                'es_validador' => $request->user()?->esValidador() ?? false,
                'es_tutor' => $request->user()?->esTutorAprobado() ?? false,
            ],
            // Lo que el estudiante o tutor no ha visto: avisos sin leer y citaciones sin "Enterado".
            'avisosPendientes' => fn () => ($usuario = $request->user()) && $usuario->rol === 'ESTUDIANTE'
                ? $usuario->unreadNotifications()->count() + Citacion::where('user_id', $usuario->id)->whereNull('enterado_at')->count()
                : 0,
            'flash' => [
                'ok' => fn () => $request->session()->get('ok'),
                'aviso' => fn () => $request->session()->get('aviso'),
                'importacion' => fn () => $request->session()->get('importacion'),
            ],
            'apkVersion' => config('tutorias.apk_version'),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
