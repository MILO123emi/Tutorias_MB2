<?php

namespace App\Providers;

use App\Services\BitacoraService;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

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
        $this->registrarCorreosFallidos();
    }

    /**
     * Cuando un correo de la cola agota sus intentos, queda un evento en la bitácora
     * con el usuario y el motivo.
     */
    protected function registrarCorreosFallidos(): void
    {
        Queue::failing(function (JobFailed $evento): void {
            try {
                $comando = unserialize($evento->job->payload()['data']['command'] ?? '');
                app(BitacoraService::class)->registrarFalloDeCola($comando, $evento->exception);
            } catch (Throwable $e) {
                report($e);
            }
        });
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

        // La confirmación anual del correo se limita por usuario.
        RateLimiter::for('api-correo-enviar-codigo', fn (Request $request): Limit => Limit::perMinute(6)->by((string) $request->user()?->id));
        RateLimiter::for('api-correo-verificar', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->user()?->id));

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

        // Igual en todos los entornos: los formularios de la web y de la app piden "mínimo 8 caracteres".
        // Sin uncompromised(): consulta un servicio externo y el servidor de la universidad puede no tener salida a internet.
        Password::defaults(fn (): Password => Password::min(8));
    }
}
