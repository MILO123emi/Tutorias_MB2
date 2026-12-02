<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearAdminRequest;
use App\Http\Requests\NombrarValidadorRequest;
use App\Http\Requests\RechazarCuentaRequest;
use App\Http\Resources\CuentaBandejaResource;
use App\Http\Resources\UserResource;
use App\Models\Campus;
use App\Models\User;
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
        $campusId = $actor->esAdminPrincipal() ? $request->integer('campus_id') ?: null : null;

        return Inertia::render('admin/CuentasView', [
            'cuentas' => CuentaBandejaResource::collection($service->bandeja($actor, $estado, $campusId)->paginate(15)->withQueryString()),
            'estado' => $estado,
            'campusId' => $campusId,
            'campus' => $actor->esAdminPrincipal() ? $this->campus() : [],
        ]);
    }

    public function aprobar(Request $request, int $user, ValidacionCuentaService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->revisar($request->user(), User::findOrFail($user), 'APROBADA'), 'Cuenta aprobada.');
    }

    public function rechazar(RechazarCuentaRequest $request, int $user, ValidacionCuentaService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->revisar($request->user(), User::findOrFail($user), 'RECHAZADA', $request->validated('categoria_motivo'), $request->validated('motivo')), 'Cuenta rechazada.');
    }

    public function validadores(Request $request, PanelGestionService $service): Response
    {
        $request->validate(['q' => 'nullable|string|max:255']);
        $q = trim((string) $request->query('q', ''));

        return Inertia::render('admin/ValidadoresView', [
            'validadores' => UserResource::collection($service->validadores($request->user())->withQueryString()),
            'candidatos' => $service->candidatosValidador($request->user(), $q),
            'q' => $q,
        ]);
    }

    public function nombrar(NombrarValidadorRequest $request, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->nombrarValidador($request->user(), User::findOrFail($request->validated('user_id'))), 'Validador nombrado.');
    }

    public function quitar(Request $request, int $user, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->quitarValidador($request->user(), User::findOrFail($user)), 'Validador removido.');
    }

    public function administradores(Request $request, PanelGestionService $service): Response
    {
        return Inertia::render('admin/AdministradoresView', [
            'administradores' => UserResource::collection($service->administradores($request->user())),
            'campus' => $request->user()->esAdminPrincipal() ? $this->campus() : [],
        ]);
    }

    public function crear(CrearAdminRequest $request, PanelGestionService $service): RedirectResponse
    {
        return $this->accion(fn () => $service->crearAdmin($request->user(), $request->validated()), 'Cuenta creada.');
    }

    private function campus(): iterable
    {
        return Campus::orderBy('nombre')->get(['id', 'nombre']);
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
