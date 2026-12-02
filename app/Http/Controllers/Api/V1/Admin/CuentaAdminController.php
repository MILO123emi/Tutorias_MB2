<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AlcanceCampusService;
use App\Services\ValidacionCuentaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CuentaAdminController extends Controller
{
    public function index(Request $r, AlcanceCampusService $alcance): AnonymousResourceCollection
    {
        $datos = $r->validate([
            'estado' => ['nullable', 'in:PENDIENTE,APROBADA,RECHAZADA'],
            'campus_id' => ['nullable', 'integer', 'exists:campus,id'],
        ]);

        $cuentas = User::where('estado_cuenta', $datos['estado'] ?? 'PENDIENTE');
        $alcance->filtrarUsuarios($cuentas, $r->user(), isset($datos['campus_id']) ? (int) $datos['campus_id'] : null);

        return UserResource::collection($cuentas->with(['campus', 'carrera'])->orderBy('revision_solicitada_at')->paginate(15));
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
