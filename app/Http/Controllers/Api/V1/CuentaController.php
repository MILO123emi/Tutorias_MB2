<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\CuentaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CuentaController extends Controller
{
    public function reenviar(Request $r, CuentaService $s): JsonResponse
    {
        $d = $r->validate(['campus_id' => ['sometimes', Rule::exists('campus', 'id')->where('activo', true)], 'numero_cuenta' => ['sometimes', 'digits:13', Rule::unique('users')->ignore($r->user()->id)], 'foto' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:4096', 'name' => 'sometimes|string|max:255', 'telefono' => 'sometimes|string|regex:/^\d{8}$/', 'carrera_id' => 'sometimes|exists:carreras,id']);

        return response()->json(['usuario' => new UserResource($s->reenviarRevision($r->user(), $d))]);
    }
}
