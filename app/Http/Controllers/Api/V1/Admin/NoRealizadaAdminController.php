<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarNoRealizadasRequest;
use App\Http\Resources\TutoriaNoRealizadaResource;
use App\Models\TutoriaNoRealizada;
use App\Services\ConsultaAdminService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoRealizadaAdminController extends Controller
{
    // GET /api/v1/admin/no-realizadas
    public function index(FiltrarNoRealizadasRequest $request, ConsultaAdminService $consultas): AnonymousResourceCollection
    {
        $noRealizadas = $consultas->noRealizadas($request->validated(), $request->filled('revisado'), $request->boolean('revisado'), $request->user());

        return TutoriaNoRealizadaResource::collection($noRealizadas);
    }

    // POST /api/v1/admin/no-realizadas/{id}/revisar
    public function revisar(Request $request, int $noRealizada, ConsultaAdminService $consultas): TutoriaNoRealizadaResource
    {
        $item = TutoriaNoRealizada::findOrFail($noRealizada);
        $consultas->marcarRevisada($request->user(), $item);

        return new TutoriaNoRealizadaResource(
            $item->fresh(['tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante', 'reportador', 'revisor'])
        );
    }
}
