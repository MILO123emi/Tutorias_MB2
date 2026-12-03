<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCuentaActiva
{
    /**
     * Bloquea a las cuentas suspendidas (activo = false) con un 403, aunque el token
     * siga siendo válido.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->activo) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Su cuenta está suspendida. Comuníquese con Bienestar.', 'codigo' => 'CUENTA_SUSPENDIDA'], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Su cuenta está suspendida. Comuníquese con Bienestar.',
            ]);
        }

        return $next($request);
    }
}
