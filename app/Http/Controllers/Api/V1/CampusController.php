<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CampusResource;
use App\Models\Campus;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampusController extends Controller
{
    public function catalogo(): AnonymousResourceCollection
    {
        return CampusResource::collection(Campus::where('activo', true)->orderBy('nombre')->get());
    }
}
