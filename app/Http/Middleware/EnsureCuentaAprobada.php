<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCuentaAprobada
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $excepciones = [
            'GET api/v1/auth/yo', 'POST api/v1/auth/logout', 'GET api/v1/perfil',
            'POST api/v1/perfil/foto', 'GET api/v1/perfil/foto/solicitud',
            'DELETE api/v1/dispositivos', 'POST api/v1/cuenta/reenviar-revision',
        ];
        if (in_array($request->method().' '.$request->path(), $excepciones, true)) {
            return $next($request);
        }
        if (! $user || $user->cuentaAprobada()) {
            return $next($request);
        }
        if ($request->is('api/*')) {
            return response()->json($user->estado_cuenta === 'RECHAZADA' ? ['message' => 'Tu cuenta fue rechazada. Revisá el motivo y corregí tus datos.', 'codigo' => 'CUENTA_RECHAZADA'] : ['message' => 'Tu cuenta está en revisión.', 'codigo' => 'CUENTA_PENDIENTE'], 403);
        }

        return redirect('/cuenta/revision');
    }
}
