<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Services\CuentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CuentaController extends Controller
{
    public function revision(Request $r): Response|RedirectResponse
    {
        // Una cuenta ya aprobada no tiene nada que revisar.
        if ($r->user()->cuentaAprobada()) {
            return redirect('/dashboard');
        }

        $u = $r->user()->load('campus');
        $v = $u->validaciones()->where('resultado', 'RECHAZADA')->latest('created_at')->first();

        return Inertia::render('cuenta/Revision', ['usuario' => $u, 'validacion' => $v, 'campus' => Campus::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'ciudad'])]);
    }

    public function reenviar(Request $r, CuentaService $s): RedirectResponse
    {
        $u = $r->user();
        $d = $r->validate(['campus_id' => ['sometimes', Rule::exists('campus', 'id')->where('activo', true)], 'numero_cuenta' => ['sometimes', 'digits:13', Rule::unique('users')->ignore($u->id)], 'foto' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:4096', 'name' => 'sometimes|string|max:255', 'telefono' => 'sometimes|string|regex:/^\d{8}$/', 'carrera_id' => 'sometimes|exists:carreras,id']);
        $s->reenviarRevision($u, $d);

        return redirect('/cuenta/revision');
    }
}
