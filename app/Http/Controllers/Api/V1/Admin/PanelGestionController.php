<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CampusResource;
use App\Http\Resources\UserResource;
use App\Models\Campus;
use App\Models\User;
use App\Services\PanelGestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rules\Password;

class PanelGestionController extends Controller
{
    public function validadores(Request $r): AnonymousResourceCollection
    {
        return UserResource::collection(User::where('es_validador', true)->when(! $r->user()->esAdminPrincipal(), fn ($q) => $q->where('campus_id', $r->user()->campus_id))->paginate(15));
    }

    public function nombrar(Request $r, PanelGestionService $s): UserResource
    {
        $d = $r->validate(['user_id' => 'required|exists:users,id']);

        return new UserResource($s->nombrarValidador($r->user(), User::query()->findOrFail((int) $d['user_id'])));
    }

    public function quitar(Request $r, User $user, PanelGestionService $s): JsonResponse
    {
        $s->quitarValidador($r->user(), $user);

        return response()->json(['message' => 'Validador removido.']);
    }

    public function admins(Request $r): AnonymousResourceCollection
    {
        return UserResource::collection(User::whereIn('rol', ['ADMIN', 'OBSERVADOR'])->when(! $r->user()->esAdminPrincipal(), fn ($q) => $q->where('campus_id', $r->user()->campus_id))->paginate(15));
    }

    public function crearAdmin(Request $r, PanelGestionService $s): JsonResponse
    {
        $d = $r->validate(['name' => 'required|string|max:255', 'email' => 'required|email|unique:users,email', 'password' => ['required', 'confirmed', Password::min(8)], 'rol' => 'required|in:ADMIN,OBSERVADOR', 'campus_id' => [$r->user()->esAdminPrincipal() ? 'required' : 'nullable', 'exists:campus,id']]);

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
