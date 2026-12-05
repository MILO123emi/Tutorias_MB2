<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        foreach ([
            'api-login' => [10, 'email'],
            'api-registro-enviar-codigo' => [10, 'correo'],
            'api-registro-verificar-codigo' => [20, 'correo'],
            'api-recuperar-enviar-codigo' => [10, 'correo'],
            'api-recuperar-restablecer' => [20, 'correo'],
        ] as $nombre => [$intentos, $campo]) {
            RateLimiter::for($nombre, function (Request $request) use ($intentos, $campo): Limit {
                $correo = $request->input($campo);
                $correo = is_string($correo) ? Str::lower(trim($correo)) : '';

                return Limit::perMinute($intentos)->by($correo.'|'.$request->ip());
            });
        }

        // Estas rutas no reciben correo y tienen su propio contador por IP.
        RateLimiter::for('api-registro-completar', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('api-registro-carreras', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
            // Sin uncompromised(): consulta un servicio externo y el servidor de la universidad puede no tener salida a internet.
            : null,
        );
    }
}
