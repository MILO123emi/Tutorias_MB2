<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarSugerenciasRequest;
use App\Http\Requests\ResponderSugerenciaRequest;
use App\Http\Resources\SugerenciaResource;
use App\Models\Sugerencia;
use App\Services\SugerenciaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SugerenciaAdminController extends Controller
{
    // GET /api/v1/admin/sugerencias?estado=&tipo=&campus_id=&page=
    public function index(FiltrarSugerenciasRequest $request, SugerenciaService $buzon): AnonymousResourceCollection
    {
        return SugerenciaResource::collection($buzon->bandeja($request->user(), $request->validated()));
    }

    // POST /api/v1/admin/sugerencias/{sugerencia}/tomar
    public function tomar(Request $request, Sugerencia $sugerencia, SugerenciaService $buzon): SugerenciaResource
    {
        return new SugerenciaResource($buzon->tomar($request->user(), $sugerencia));
    }

    // POST /api/v1/admin/sugerencias/{sugerencia}/responder
    public function responder(ResponderSugerenciaRequest $request, Sugerencia $sugerencia, SugerenciaService $buzon): SugerenciaResource
    {
        return new SugerenciaResource($buzon->responder($request->user(), $sugerencia, $request->validated('respuesta')));
    }
}
