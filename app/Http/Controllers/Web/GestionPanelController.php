<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarAdminPrincipalRequest;
use App\Http\Requests\CrearAdminRequest;
use App\Http\Requests\CrearValidadorRequest;
use App\Http\Requests\RechazarCuentaRequest;
use App\Http\Requests\RestablecerClaveRequest;
use App\Http\Resources\CuentaBandejaResource;
use App\Http\Resources\UserResource;
use App\Models\Campus;
use App\Models\User;
use App\Services\Listado;
use App\Services\PanelGestionService;
use App\Services\ValidacionCuentaService;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class GestionPanelController extends Controller
{
    public function cuentas(Request $request, ValidacionCuentaService $service): Response
    {
        $actor = $request->user();
        $datos = $request->validate([
            'estado' => 'nullable|in:PENDIENTE,APROBADA,RECHAZADA',
            'campus_id' => 'nullable|integer|exists:campus,id',
        ]);
        $estado = $actor->esAdmin() ? ($datos['estado'] ?? 'PENDIENTE') : 'PENDIENTE';

        return Inertia::render('admin/CuentasView', [
            'cuentas' => CuentaBandejaResource::collection($service->bandeja($actor, $estado, null, Listado::desde($request))->paginate(15)->withQueryString()),
            'estado' => $estado,
        ]);
    }

    public function aprobar(Request $request, int $user, ValidacionCuentaService $service): RedirectResponse
    {
        $respuesta = $this->accion(fn () => $service->revisar($request->user(), User::findOrFail($user), 'APROBADA'), 'La cuenta se aprobó.');

        return $service->correoFallido() ? $respuesta->with('aviso', 'La cuenta se aprobó, pero no se pudo enviar el correo.') : $respuesta;
    }

    public function rechazar(RechazarCuentaRequest $request, int $user, ValidacionCuentaService $service): RedirectResponse
    {
        $respuesta = $this->accion(fn () => $service->revisar($request->user(), User::findOrFail($user), 'RECHAZADA', $request->validated('categoria_motivo'), $request->validated('motivo')), 'La cuenta se rechazó.');

        return $service->correoFallido() ? $respuesta->with('aviso', 'La cuenta se rechazó, pero no se pudo enviar el correo.') : $respuesta;
    }

    public function validadores(Request $request, PanelGestionService $service): Response
    {
        return Inertia::render('admin/ValidadoresView', [
            'validadores' => UserResource::collection($service->validadores($request->user(), Listado::desde($request))),
        ]);
    }

    public function nombrar(CrearValidadorRequest $request, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->crearPersonal($request->user(), $request->validated(), 'VALIDADOR'), 'El validador se creó correctamente.');
    }

    public function quitar(Request $request, int $user, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->desactivarValidador($request->user(), User::findOrFail($user)), 'El validador se desactivó.');
    }

    public function activar(Request $request, int $user, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->activarValidador($request->user(), User::findOrFail($user)), 'El validador se activó.');
    }

    public function restablecerClave(RestablecerClaveRequest $request, int $user, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->restablecerClaveValidador($request->user(), User::findOrFail($user), $request->validated('password')), 'La contraseña se cambió correctamente.');
    }

    public function administradores(Request $request, PanelGestionService $service): Response
    {
        return Inertia::render('admin/AdministradoresView', [
            'administradores' => UserResource::collection($service->administradores($request->user(), Listado::desde($request))),
            'campus' => $request->user()->esAdminPrincipal() ? $this->campus() : [],
        ]);
    }

    public function crear(CrearAdminRequest $request, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->crearPersonal($request->user(), $request->validated(), 'ADMIN'), 'El administrador se creó correctamente.');
    }

    public function desactivarAdmin(Request $request, int $user, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->desactivarAdmin($request->user(), User::findOrFail($user)), 'El administrador se desactivó.');
    }

    public function activarAdmin(Request $request, int $user, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->activarAdmin($request->user(), User::findOrFail($user)), 'El administrador se activó.');
    }

    public function cambiarPrincipal(CambiarAdminPrincipalRequest $request, int $user, PanelGestionService $service): RedirectResponse
    {
        $esPrincipal = $request->boolean('es_admin_principal');

        return $this->accion(
            fn () => $service->cambiarPrincipal($request->user(), User::findOrFail($user), $esPrincipal),
            $esPrincipal ? 'El administrador ahora es principal.' : 'Se quitó el rol de administrador principal.',
        );
    }

    private function campus(): iterable
    {
        return Campus::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);
    }

    private function accion(Closure $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();

            return back()->with('ok', $mensaje);
        } catch (ModelNotFoundException) {
            return back()->withErrors(['general' => 'No encontramos la cuenta.']);
        } catch (HttpExceptionInterface $e) {
            return back()->withErrors(['general' => $e->getMessage() ?: 'No encontramos la cuenta.']);
        }
    }
}
