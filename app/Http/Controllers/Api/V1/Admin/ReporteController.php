<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReporteRequest;
use App\Services\ReporteService;
use Illuminate\Http\Response;

// Lo usan la API (/api/v1/admin/reportes/{tipo}) y la web (/admin/reportes/{tipo}).
class ReporteController extends Controller
{
    public function show(ReporteRequest $request, string $tipo, ReporteService $reportes): Response
    {
        $datos = $request->validated();
        $formato = $datos['formato'];
        unset($datos['formato']);

        $reporte = $reportes->generar($request->user(), $tipo, $datos);

        return $formato === 'pdf'
            ? $reportes->respuestaPdf($reporte, $request->user())
            : $reportes->respuestaCsv($reporte);
    }
}
