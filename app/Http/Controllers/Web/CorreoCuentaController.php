<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\CorreoNoEnviadoException;
use App\Exceptions\EsperaCodigoException;
use App\Http\Controllers\Controller;
use App\Services\CodigoVerificacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CorreoCuentaController extends Controller
{
    public function __construct(private CodigoVerificacionService $codigos) {}

    // GET /cuenta/correo
    public function mostrar(Request $request): Response|RedirectResponse
    {
        if ($request->user()->correoVigente()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('cuenta/Correo', [
            'correo' => $request->user()->email,
            'reenviarEnSegundos' => config('tutorias.codigo_reenvio_segundos'),
        ]);
    }

    // POST /cuenta/correo/enviar-codigo
    public function enviarCodigo(Request $request): RedirectResponse
    {
        try {
            $this->codigos->enviarCodigo($request->user()->email, 'REVALIDAR_CORREO');
        } catch (EsperaCodigoException $e) {
            throw ValidationException::withMessages([
                'codigo' => ["Espere {$e->segundos} segundos antes de pedir otro código."],
            ]);
        } catch (CorreoNoEnviadoException $e) {
            throw ValidationException::withMessages(['codigo' => [$e->getMessage()]]);
        }

        return back()->with('ok', CodigoVerificacionService::mensajeEnviado($request->user()->email));
    }

    // POST /cuenta/correo/verificar
    public function verificar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['codigo' => ['required', 'digits:6']]);
        $usuario = $request->user();

        $this->codigos->verificarCodigo($usuario->email, $datos['codigo'], 'REVALIDAR_CORREO');
        $usuario->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('dashboard')->with('ok', 'Su correo quedó confirmado.');
    }
}
