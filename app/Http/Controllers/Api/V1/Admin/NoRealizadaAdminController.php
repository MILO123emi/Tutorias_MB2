<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarNoRealizadasRequest;
use App\Http\Resources\TutoriaNoRealizadaResource;
use App\Services\ConsultaAdminService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoRealizadaAdminController extends Controller
{
    // GET /api/v1/admin/no-realizadas
    public function index(FiltrarNoRealizadasRequest $request, ConsultaAdminService $consultas): AnonymousResourceCollection
    {
        $noRealizadas = $consultas->noRealizadas($request->validated(), $request->filled('revisado'), $request->boolean('revisado'), $request->user());

        return TutoriaNoRealizadaResource::collection($noRealizadas);
    }
}
