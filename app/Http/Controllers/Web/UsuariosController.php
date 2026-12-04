<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\UsuarioAdminResource;
use App\Services\UsuarioAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class UsuariosController extends Controller
{
    public function index(Request $request, UsuarioAdminService $usuarios): Response
    {
        Validator::make($request->query(), [
            'buscar_tutores' => ['nullable', 'string', 'max:120'],
            'buscar_estudiantes' => ['nullable', 'string', 'max:120'],
            'page_tutores' => ['sometimes', 'integer', 'min:1'],
            'page_estudiantes' => ['sometimes', 'integer', 'min:1'],
        ])->validate();
        $actor = $request->user();
        $tutores = $usuarios->listar($actor, ['tipo' => 'tutores', 'buscar' => $request->query('buscar_tutores', '')], 'page_tutores');
        $estudiantes = $usuarios->listar($actor, ['tipo' => 'estudiantes', 'buscar' => $request->query('buscar_estudiantes', '')], 'page_estudiantes');

        return Inertia::render('admin/UsuariosView', [
            'tutores' => UsuarioAdminResource::collection($tutores),
            'estudiantes' => UsuarioAdminResource::collection($estudiantes),
            'filtros' => ['buscar_tutores' => $request->query('buscar_tutores', ''), 'buscar_estudiantes' => $request->query('buscar_estudiantes', '')],
        ]);
    }

    public function tutoriasCompletadas(Request $request, int $user, UsuarioAdminService $usuarios): JsonResponse
    {
        return response()->json(['data' => $usuarios->tutoriasCompletadas($request->user(), $user)]);
    }
}
