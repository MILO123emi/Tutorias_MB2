<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TutoriaResource;
use App\Models\Tutoria;
use App\Services\AdminResumenService;
use App\Services\Listado;
use App\Services\ProgramaAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResumenController extends Controller
{
    public function programa(Request $request, ProgramaAdminService $servicio, AdminResumenService $resumen): JsonResponse
    {
        abort_unless($request->user()->esAdminPrincipal(), 403);
        $campusId = $request->validate(['campus_id' => 'nullable|integer|exists:campus,id'])['campus_id'] ?? null;

        return response()->json(['data' => $servicio->comparacion() + [
            'graficas' => $resumen->graficasPrograma($request->user(), $campusId, Listado::buscar($request->query('facultad'))),
        ]]);
    }

    // GET /api/v1/admin/resumen
    public function show(Request $request, AdminResumenService $servicio): JsonResponse
    {
        $resumen = $servicio->resumen($request->user());

        return response()->json(['data' => [
            'fecha' => $resumen['fecha'],
            'contadores' => $resumen['contadores'],
            'graficas' => $servicio->graficas($request->user(), null, Listado::buscar($request->query('facultad'))),
            'tutorias_hoy' => $resumen['tutorias_hoy']
                ->map(fn (Tutoria $t) => (new TutoriaResource($t))->conContacto()),
        ]]);
    }
}
