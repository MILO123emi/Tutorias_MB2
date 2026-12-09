<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarCampusRequest;
use App\Models\Campus;
use App\Services\PanelGestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Campus del sistema: solo el administrador principal los agrega, edita y desactiva. */
class CampusController extends Controller
{
    public function index(Request $request, PanelGestionService $service): RedirectResponse
    {
        return redirect('/admin/catalogo?seccion=campus');
    }

    public function store(GuardarCampusRequest $request, PanelGestionService $service): RedirectResponse
    {
        $service->guardarCampus($request->validated() + ['activo' => true], null, $request->user());

        return back()->with('ok', 'El campus se creó correctamente.');
    }

    public function update(GuardarCampusRequest $request, Campus $campus, PanelGestionService $service): RedirectResponse
    {
        $campus = $service->guardarCampus($request->validated(), $campus, $request->user());

        return back()->with('ok', $campus->activo ? 'El campus se guardó correctamente.' : 'El campus se desactivó.');
    }
}
