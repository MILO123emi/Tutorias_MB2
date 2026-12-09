<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RechazarCuentaRequest;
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
            'buscar' => ['nullable'],
            'orden' => ['nullable'],
            'desde' => ['nullable'],
            'hasta' => ['nullable'],
        ]);

        $campus = isset($datos['campus_id']) ? (int) $datos['campus_id'] : null;

        return UserResource::collection($s->bandeja($r->user(), $datos['estado'] ?? null, $campus, $datos)->paginate(15)->withQueryString());
    }

    public function aprobar(Request $r, User $user, ValidacionCuentaService $s): UserResource
    {
        $cuenta = $s->revisar($r->user(), $user, 'APROBADA');

        return (new UserResource($cuenta))->additional($this->aviso($s, 'La cuenta se aprobó'));
    }

    public function rechazar(RechazarCuentaRequest $r, User $user, ValidacionCuentaService $s): UserResource
    {
        $d = $r->validated();

        $cuenta = $s->revisar($r->user(), $user, 'RECHAZADA', $d['categoria_motivo'], $d['motivo']);

        return (new UserResource($cuenta))->additional($this->aviso($s, 'La cuenta se rechazó'));
    }

    /** @return array<string, string> */
    private function aviso(ValidacionCuentaService $s, string $accion): array
    {
        return $s->correoFallido() ? ['aviso' => "{$accion}, pero no se pudo enviar el correo."] : [];
    }
}
