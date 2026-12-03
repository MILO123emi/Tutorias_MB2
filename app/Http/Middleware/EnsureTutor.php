<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTutor
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->esAdmin() || $user->esValidador() || ! $user->esTutorAprobado()) {
            abort(403, 'Necesitás un perfil de tutor aprobado.');
        }

        return $next($request);
    }
}
