<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarUsuariosAdminRequest;
use App\Http\Resources\UsuarioAdminResource;
use App\Services\UsuarioAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UsuarioAdminController extends Controller
{
    public function index(FiltrarUsuariosAdminRequest $request, UsuarioAdminService $usuarios): AnonymousResourceCollection
    {
        return UsuarioAdminResource::collection($usuarios->listar($request->user(), $request->validated()));
    }

    public function tutoriasCompletadas(Request $request, int $user, UsuarioAdminService $usuarios): JsonResponse
    {
        return response()->json(['data' => $usuarios->tutoriasCompletadas($request->user(), $user)]);
    }
}
