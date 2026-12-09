<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCorreoVigente
{
    /**
     * Si pasó más de un año desde que la cuenta confirmó su correo, solo deja usar
     * la pantalla para confirmarlo de nuevo, cerrar sesión y quitar el dispositivo.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->correoVigente() || $this->esExenta($request)) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return response()->json(['message' => 'Debe confirmar su correo, como cada año.', 'codigo' => 'CORREO_VENCIDO'], 403);
        }

        return redirect()->route('cuenta.correo');
    }

    private function esExenta(Request $request): bool
    {
        if ($request->is('api/v1/cuenta/correo/*', 'cuenta/correo', 'cuenta/correo/*', 'logout')) {
            return true;
        }

        return in_array($request->method().' '.$request->path(), [
            'GET api/v1/auth/yo', 'POST api/v1/auth/logout', 'DELETE api/v1/dispositivos',
        ], true);
    }
}
