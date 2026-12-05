<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TutoriaResource;
use App\Models\Tutoria;
use App\Services\AdminResumenService;
use App\Services\ProgramaAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResumenController extends Controller
{
    public function programa(Request $request, ProgramaAdminService $servicio): JsonResponse
    {
        abort_unless($request->user()->esAdminPrincipal(), 403);

        return response()->json(['data' => $servicio->comparacion()]);
    }

    // GET /api/v1/admin/resumen
    public function show(Request $request, AdminResumenService $servicio): JsonResponse
    {
        $resumen = $servicio->resumen($request->user());

        return response()->json(['data' => [
            'fecha' => $resumen['fecha'],
            'contadores' => $resumen['contadores'],
            'tutorias_hoy' => $resumen['tutorias_hoy']
                ->map(fn (Tutoria $t) => (new TutoriaResource($t))->conContacto()),
        ]]);
    }
}
