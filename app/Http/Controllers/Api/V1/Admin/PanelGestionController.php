<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearAdminRequest;
use App\Http\Requests\NombrarValidadorRequest;
use App\Http\Resources\CampusResource;
use App\Http\Resources\UserResource;
use App\Models\Campus;
use App\Models\User;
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

    public function nombrar(NombrarValidadorRequest $r, PanelGestionService $s): UserResource
    {
        $d = $r->validated();

        return new UserResource($s->nombrarValidador($r->user(), User::query()->findOrFail((int) $d['user_id'])));
    }

    public function quitar(Request $r, User $user, PanelGestionService $s): JsonResponse
    {
        $s->quitarValidador($r->user(), $user);

        return response()->json(['message' => 'Validador removido.']);
    }

    public function admins(Request $r, PanelGestionService $s): AnonymousResourceCollection
    {
        return UserResource::collection($s->administradores($r->user()));
    }

    public function crearAdmin(CrearAdminRequest $r, PanelGestionService $s): JsonResponse
    {
        $d = $r->validated();

        return response()->json(['usuario' => new UserResource($s->crearAdmin($r->user(), $d))], 201);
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
