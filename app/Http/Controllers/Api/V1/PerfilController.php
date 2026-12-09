<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarPasswordRequest;
use App\Http\Requests\ActualizarPerfilRequest;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\SolicitarEdicionPerfilRequest;
use App\Http\Requests\SubirFotoRequest;
use App\Http\Resources\SolicitudEdicionPerfilResource;
use App\Http\Resources\SolicitudFotoResource;
use App\Http\Resources\UserResource;
use App\Services\EdicionPerfilService;
use App\Services\PanelGestionService;
use App\Services\PerfilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function __construct(private PerfilService $perfil) {}

    // GET /api/v1/perfil
    public function show(Request $request): JsonResponse
    {
        return response()->json(['usuario' => new UserResource($request->user()->load('carrera', 'campus'))]);
    }

    // PUT /api/v1/perfil
    public function update(ActualizarPerfilRequest $request, EdicionPerfilService $ediciones): JsonResponse
    {
        $usuario = $ediciones->actualizarDirecto($request->user(), $request->validated());

        return response()->json([
            'message' => 'Perfil actualizado.',
            'usuario' => new UserResource($usuario->load('carrera', 'campus')),
        ]);
    }

    public function ediciones(Request $request, EdicionPerfilService $ediciones): JsonResponse
    {
        return response()->json([
            'solicitudes' => SolicitudEdicionPerfilResource::collection($ediciones->misSolicitudes($request->user()))->resolve(),
        ]);
    }

    public function solicitarEdicion(SolicitarEdicionPerfilRequest $request, EdicionPerfilService $ediciones): JsonResponse
    {
        $solicitud = $ediciones->solicitar($request->user(), $request->validated());

        return response()->json(['solicitud' => (new SolicitudEdicionPerfilResource($solicitud))->resolve()], 201);
    }

    // PUT /api/v1/perfil/password
    public function updatePassword(ActualizarPasswordRequest $request): JsonResponse
    {
        $this->perfil->cambiarPassword(
            $request->user(),
            $request->validated('current_password'),
            $request->validated('password'),
        );

        return response()->json(['message' => 'Contraseña actualizada. Se cerraron las otras sesiones.']);
    }

    // POST /api/v1/perfil/foto
    public function subirFoto(SubirFotoRequest $request): JsonResponse
    {
        $resultado = $this->perfil->subirFoto($request->user(), $request->file('foto'));

        if ($resultado['estado'] === 'APLICADA') {
            return response()->json([
                'message' => 'Foto actualizada.',
                'foto_url' => $resultado['foto_url'],
            ]);
        }

        return response()->json([
            'message' => 'Su nueva foto quedó pendiente de aprobación.',
            'solicitud' => new SolicitudFotoResource($resultado['solicitud']),
        ], 202);
    }

    // GET /api/v1/perfil/foto/solicitud
    public function solicitudFoto(Request $request): JsonResponse
    {
        $solicitud = $this->perfil->solicitudPendiente($request->user());

        return response()->json([
            'solicitud' => $solicitud ? new SolicitudFotoResource($solicitud) : null,
        ]);
    }

    public function destroy(ProfileDeleteRequest $request, PanelGestionService $gestion): JsonResponse
    {
        $gestion->desactivarCuentaPropia($request->user());

        return response()->json(['message' => 'Su cuenta quedó inactiva. Sus datos se conservan.']);
    }

    public function quitarFoto(Request $request): JsonResponse
    {
        $this->perfil->quitarFoto($request->user());

        return response()->json(['message' => 'Foto quitada.']);
    }
}
