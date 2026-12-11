<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    /**
     * Redirige a la página guardada solo si el rol del usuario puede abrirla;
     * si no, al dashboard, que lo manda a su inicio.
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $url = $request->session()->pull('url.intended');

        if ($url && $this->puedeAbrir($request, $url)) {
            return redirect()->to($url);
        }

        return redirect()->route('dashboard');
    }

    private function puedeAbrir(Request $request, string $url): bool
    {
        /** @var User|null $user */
        $user = $request->user();

        try {
            $route = app('router')->getRoutes()->match(Request::create($url, 'GET'));
        } catch (\Throwable) {
            return false;
        }

        if (! $user) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            $permitido = match ($middleware) {
                'estudiante' => $user->rol === 'ESTUDIANTE',
                'tutor' => ! $user->esAdmin() && ! $user->esValidador() && $user->esTutorAprobado(),
                'admin' => $user->esAdmin() && $user->cuentaAprobada(),
                'admin.principal' => (bool) $user->esAdminPrincipal(),
                'validador' => $user->esAdmin() || $user->esValidador(),
                default => true,
            };

            if (! $permitido) {
                return false;
            }
        }

        return true;
    }
}
