<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarBitacoraRequest;
use App\Http\Resources\BitacoraResource;
use App\Services\ConsultaAdminService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BitacoraAdminController extends Controller
{
    // GET /api/v1/admin/bitacora
    public function index(FiltrarBitacoraRequest $request, ConsultaAdminService $consultas): AnonymousResourceCollection
    {
        $eventos = $consultas->bitacora($request->validated(), $request->filled('requiere_atencion'), $request->boolean('requiere_atencion'), $request->boolean('pendientes'), $request->user());

        return BitacoraResource::collection($eventos);
    }
}
