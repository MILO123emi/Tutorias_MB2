<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidador
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        abort_unless($u && ($u->esAdmin() || $u->esValidador()), 403, 'Necesitás permisos de validador.');

        return $next($request);
    }
}
