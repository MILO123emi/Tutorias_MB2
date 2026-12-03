<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEstudiante
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->rol === 'ESTUDIANTE', 403, 'Solo las cuentas de estudiante pueden realizar esta acción.');

        return $next($request);
    }
}
