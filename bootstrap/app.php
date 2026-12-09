<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAdminPrincipal;
use App\Http\Middleware\EnsureCorreoVigente;
use App\Http\Middleware\EnsureCuentaActiva;
use App\Http\Middleware\EnsureCuentaAprobada;
use App\Http\Middleware\EnsureEstudiante;
use App\Http\Middleware\EnsureTutor;
use App\Http\Middleware\EnsureValidador;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        $middleware->append(CabecerasSeguridad::class);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'estudiante' => EnsureEstudiante::class,
            'cuenta.activa' => EnsureCuentaActiva::class,
            'cuenta.aprobada' => EnsureCuentaAprobada::class,
            'correo.vigente' => EnsureCorreoVigente::class,
            'validador' => EnsureValidador::class,
            'admin.principal' => EnsureAdminPrincipal::class,
            'tutor' => EnsureTutor::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // El API siempre responde {"message": "..."} en español y sin nombres internos de modelos.
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Su sesión venció. Inicie sesión de nuevo.'], 401)
            : null);
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'No encontramos lo que buscaba.'], 404)
            : null);
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Demasiados intentos. Espere un momento.'], 429, $e->getHeaders());
            }
            // En la web el usuario tiene que ver el aviso en el mismo formulario.
            $segundos = (int) ($e->getHeaders()['Retry-After'] ?? 60);
            $mensaje = "Demasiados intentos. Espere {$segundos} segundos e intente de nuevo.";

            return $request->has('email')
                ? back()->withInput($request->except('password'))->withErrors(['email' => $mensaje])
                : back()->with('aviso', $mensaje);
        });
        // Los 403 con mensaje propio (cuenta suspendida, rol) se conservan.
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => $e->getMessage() === 'This action is unauthorized.' || $e->getMessage() === ''
                ? 'No tiene permiso para realizar esta acción.'
                : $e->getMessage()], 403)
            : null);
    })->create();
