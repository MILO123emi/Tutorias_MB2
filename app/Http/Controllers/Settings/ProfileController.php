<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Http\Requests\SolicitarEdicionPerfilRequest;
use App\Http\Requests\SubirFotoRequest;
use App\Models\Campus;
use App\Models\Carrera;
use App\Services\EdicionPerfilService;
use App\Services\PanelGestionService;
use App\Services\PerfilService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request, PerfilService $perfil, EdicionPerfilService $ediciones): Response
    {
        $usuario = $request->user();
        $ultimaEdicion = $usuario->rol === 'ESTUDIANTE'
            ? $usuario->edicionesPerfil()->latest('created_at')->orderByDesc('id')->first()
            : null;

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'fotoSolicitud' => $perfil->estadoSolicitudFoto($request->user()),
            'carreras' => Carrera::orderBy('nombre')->get(['id', 'nombre']),
            'campus' => Campus::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'ultimaEdicion' => $ultimaEdicion,
            'edicionPendiente' => $ediciones->tienePendiente($usuario),
        ]);
    }

    public function subirFoto(SubirFotoRequest $request, PerfilService $perfil): RedirectResponse
    {
        $perfil->subirFoto($request->user(), $request->file('foto'));

        return back()->with('ok', 'Foto enviada.');
    }

    public function quitarFoto(Request $request, PerfilService $perfil): RedirectResponse
    {
        $perfil->quitarFoto($request->user());

        return back()->with('ok', 'Foto quitada.');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, EdicionPerfilService $ediciones): RedirectResponse
    {
        $ediciones->actualizarDirecto($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    // Nombre, número de cuenta, carrera y campus solo cambian con aprobación del admin.
    public function solicitarEdicion(SolicitarEdicionPerfilRequest $request, EdicionPerfilService $ediciones): RedirectResponse
    {
        $ediciones->solicitar($request->user(), $request->validated());

        return to_route('profile.edit')->with('ok', 'La solicitud se envió. Le avisaremos cuando la revisen.');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request, PanelGestionService $gestion): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->esAdminPrincipal(), 403, 'No se puede eliminar la cuenta de un administrador principal.');

        Auth::logout();

        // No se borran datos: la cuenta queda inactiva y el admin principal puede activarla.
        $gestion->desactivarCuentaPropia($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
