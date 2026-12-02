<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\ValidacionCuentaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CuentaAdminController extends Controller
{
    public function index(Request $r, ValidacionCuentaService $s): AnonymousResourceCollection
    {
        $datos = $r->validate([
            'estado' => ['nullable', 'in:PENDIENTE,APROBADA,RECHAZADA'],
            'campus_id' => ['nullable', 'integer', 'exists:campus,id'],
        ]);

        $campus = isset($datos['campus_id']) ? (int) $datos['campus_id'] : null;

        return UserResource::collection($s->bandeja($r->user(), $datos['estado'] ?? null, $campus)->paginate(15));
    }

    public function aprobar(Request $r, User $user, ValidacionCuentaService $s): UserResource
    {
        return new UserResource($s->revisar($r->user(), $user, 'APROBADA'));
    }

    public function rechazar(Request $r, User $user, ValidacionCuentaService $s): UserResource
    {
        $d = $r->validate(['categoria_motivo' => 'required|in:FOTO,NUMERO_CUENTA,CAMPUS,DATOS,OTRO', 'motivo' => 'required|string|min:10|max:500']);

        return new UserResource($s->revisar($r->user(), $user, 'RECHAZADA', $d['categoria_motivo'], $d['motivo']));
    }
}
