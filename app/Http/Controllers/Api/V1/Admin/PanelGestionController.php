<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarAdminPrincipalRequest;
use App\Http\Requests\CrearAdminRequest;
use App\Http\Requests\CrearValidadorRequest;
use App\Http\Requests\FiltrarEdicionesPerfilRequest;
use App\Http\Requests\FiltrarEvaluacionesRequest;
use App\Http\Requests\GuardarCampusRequest;
use App\Http\Requests\RechazarEdicionPerfilRequest;
use App\Http\Requests\RestablecerClaveRequest;
use App\Http\Resources\CampusAdminResource;
use App\Http\Resources\EvaluacionAdminResource;
use App\Http\Resources\SolicitudEdicionPerfilResource;
use App\Http\Resources\UserResource;
use App\Models\Campus;
use App\Models\SolicitudEdicionPerfil;
use App\Models\User;
use App\Services\ConsultaAdminService;
use App\Services\EdicionPerfilService;
use App\Services\PanelGestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PanelGestionController extends Controller
{
    public function validadores(Request $r, PanelGestionService $s): AnonymousResourceCollection
    {
        return UserResource::collection($s->validadores($r->user(), $r->only(['buscar', 'orden', 'desde', 'hasta'])));
    }

    public function nombrar(CrearValidadorRequest $r, PanelGestionService $s): JsonResponse
    {
        return response()->json(['usuario' => new UserResource($s->crearPersonal($r->user(), $r->validated(), 'VALIDADOR'))], 201);
    }

    public function quitar(Request $r, User $user, PanelGestionService $s): JsonResponse
    {
        $s->desactivarValidador($r->user(), $user);

        return response()->json(['message' => 'Validador removido.']);
    }

    public function activar(Request $r, User $user, PanelGestionService $s): JsonResponse
    {
        $s->activarValidador($r->user(), $user);

        return response()->json(['message' => 'Validador activado.']);
    }

    public function restablecerClave(RestablecerClaveRequest $r, User $user, PanelGestionService $s): JsonResponse
    {
        $s->restablecerClaveValidador($r->user(), $user, $r->validated('password'));

        return response()->json(['message' => 'La contraseña se cambió correctamente.']);
    }

    public function evaluaciones(FiltrarEvaluacionesRequest $r, ConsultaAdminService $s)
    {
        $datos = $s->evaluaciones($r->user(), $r->validated());

        return EvaluacionAdminResource::collection($datos['evaluaciones'])
            ->additional(['resumen_tutores' => $datos['resumenTutores']]);
    }

    public function edicionesPerfil(FiltrarEdicionesPerfilRequest $r, EdicionPerfilService $ediciones)
    {
        return SolicitudEdicionPerfilResource::collection($ediciones->pendientesAdmin($r->user(), $r->validated()));
    }

    public function aprobarEdicionPerfil(Request $r, SolicitudEdicionPerfil $solicitud, EdicionPerfilService $ediciones): JsonResponse
    {
        $solicitud = $ediciones->aprobar($r->user(), $solicitud);

        return response()->json(['solicitud' => (new SolicitudEdicionPerfilResource($solicitud))->resolve()]);
    }

    public function rechazarEdicionPerfil(RechazarEdicionPerfilRequest $r, SolicitudEdicionPerfil $solicitud, EdicionPerfilService $ediciones): JsonResponse
    {
        $solicitud = $ediciones->rechazar($r->user(), $solicitud, $r->validated('motivo'));

        return response()->json(['solicitud' => (new SolicitudEdicionPerfilResource($solicitud))->resolve()]);
    }

    public function admins(Request $r, PanelGestionService $s): AnonymousResourceCollection
    {
        return UserResource::collection($s->administradores($r->user(), $r->only(['buscar', 'orden', 'desde', 'hasta'])));
    }

    public function crearAdmin(CrearAdminRequest $r, PanelGestionService $s): JsonResponse
    {
        $d = $r->validated();

        return response()->json(['usuario' => new UserResource($s->crearPersonal($r->user(), $d, 'ADMIN'))], 201);
    }

    public function desactivarAdmin(Request $r, User $user, PanelGestionService $s): JsonResponse
    {
        $s->desactivarAdmin($r->user(), $user);

        return response()->json(['message' => 'Administrador desactivado.']);
    }

    public function activarAdmin(Request $r, User $user, PanelGestionService $s): JsonResponse
    {
        $s->activarAdmin($r->user(), $user);

        return response()->json(['message' => 'Administrador activado.']);
    }

    public function cambiarPrincipal(CambiarAdminPrincipalRequest $r, User $user, PanelGestionService $s): JsonResponse
    {
        $admin = $s->cambiarPrincipal($r->user(), $user, $r->boolean('es_admin_principal'));

        return response()->json([
            'message' => $admin->es_admin_principal ? 'Administrador principal asignado.' : 'Rol de administrador principal retirado.',
            'usuario' => new UserResource($admin),
        ]);
    }

    public function campus(Request $r, PanelGestionService $s): AnonymousResourceCollection
    {
        return CampusAdminResource::collection($s->campus($r->only(['buscar', 'orden', 'desde', 'hasta'])));
    }

    public function crearCampus(GuardarCampusRequest $r, PanelGestionService $s): JsonResponse
    {
        $campus = $s->guardarCampus($r->validated() + ['activo' => true], null, $r->user());

        return (new CampusAdminResource($campus))->response()->setStatusCode(201);
    }

    public function actualizarCampus(GuardarCampusRequest $r, Campus $campus, PanelGestionService $s): CampusAdminResource
    {
        return new CampusAdminResource($s->guardarCampus($r->validated(), $campus, $r->user()));
    }
}
