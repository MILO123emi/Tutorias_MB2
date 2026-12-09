<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AppController extends Controller
{
    // GET /api/v1/app/version (público): lo usa la app para avisar de una versión nueva
    public function version(): JsonResponse
    {
        return response()->json([
            'version' => config('tutorias.apk_version'),
            'url' => url('/descargar-app'),
            'ayuda' => url('/ayuda'),
        ]);
    }
}
