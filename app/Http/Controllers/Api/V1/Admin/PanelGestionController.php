<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearAdminRequest;
use App\Http\Requests\CrearValidadorRequest;
use App\Http\Requests\FiltrarEvaluacionesRequest;
use App\Http\Resources\CampusResource;
use App\Http\Resources\EvaluacionAdminResource;
use App\Http\Resources\UserResource;
use App\Models\Campus;
use App\Models\User;
use App\Services\ConsultaAdminService;
use App\Services\PanelGestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PanelGestionController extends Controller
{
    public function validadores(Request $r, PanelGestionService $s): AnonymousResourceCollection
    {
        return UserResource::collection($s->validadores($r->user()));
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

    public function restablecerClave(Request $r, User $user, PanelGestionService $s): JsonResponse
    {
        $password = $s->restablecerClaveValidador($r->user(), $user);

        return response()->json(['password' => $password, 'message' => 'Clave restablecida.'])
            ->header('Cache-Control', 'no-store');
    }

    public function evaluaciones(FiltrarEvaluacionesRequest $r, ConsultaAdminService $s)
    {
        $datos = $s->evaluaciones($r->user(), $r->validated());

        return EvaluacionAdminResource::collection($datos['evaluaciones'])
            ->additional(['resumen_tutores' => $datos['resumenTutores']]);
    }

    public function admins(Request $r, PanelGestionService $s): AnonymousResourceCollection
    {
        return UserResource::collection($s->administradores($r->user()));
    }

    public function crearAdmin(CrearAdminRequest $r, PanelGestionService $s): JsonResponse
    {
        $d = $r->validated();

        return response()->json(['usuario' => new UserResource($s->crearPersonal($r->user(), $d, 'ADMIN'))], 201);
    }

    public function campus(): JsonResponse
    {
        return response()->json(['data' => Campus::orderBy('nombre')->get(['id', 'nombre', 'ciudad', 'direccion', 'telefono', 'activo'])]);
    }

    public function crearCampus(Request $r, PanelGestionService $s): CampusResource
    {
        $d = $r->validate(['nombre' => 'required|string|max:255|unique:campus,nombre', 'ciudad' => 'required|string|max:255', 'direccion' => 'required|string|max:255', 'telefono' => 'nullable|string|max:30', 'activo' => 'sometimes|boolean']);

        return new CampusResource($s->guardarCampus($d));
    }

    public function actualizarCampus(Request $r, Campus $campus, PanelGestionService $s): CampusResource
    {
        $d = $r->validate(['nombre' => 'required|string|max:255|unique:campus,nombre,'.$campus->id, 'ciudad' => 'required|string|max:255', 'direccion' => 'required|string|max:255', 'telefono' => 'nullable|string|max:30', 'activo' => 'required|boolean']);

        return new CampusResource($s->guardarCampus($d, $campus));
    }
}
