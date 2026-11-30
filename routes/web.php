<?php

use Inertia\Inertia;
use App\Http\Controllers\Auth\RegistroController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('registro', [RegistroController::class, 'mostrarCorreo'])->name('registro');
    Route::post('registro/enviar-codigo', [RegistroController::class, 'enviarCodigo'])->name('registro.enviar-codigo');
    Route::get('registro/codigo', [RegistroController::class, 'mostrarCodigo'])->name('registro.codigo');
    Route::post('registro/reenviar-codigo', [RegistroController::class, 'reenviarCodigo'])->name('registro.reenviar-codigo');
    Route::post('registro/verificar-codigo', [RegistroController::class, 'verificarCodigo'])->name('registro.verificar-codigo');
    Route::get('registro/completar', [RegistroController::class, 'mostrarCompletar'])->name('registro.completar');
    Route::post('registro/completar', [RegistroController::class, 'completar'])->name('registro.completar.store');
});


//5.19 estudiante
Route::get('/estudiante/explorar', function () {
    return Inertia::render('estudiante/ExplorarView');
});
Route::get('/estudiante/perfiltutor', function () {
    return Inertia::render('estudiante/PerfilTutorView');
});
Route::get('/estudiante/confirmacion', function () {
    return Inertia::render('estudiante/ConfirmacionView');
});
Route::get('/estudiante/solicitar', function () {
    return Inertia::render('estudiante/SolicitarView');
});

//5.21 estudiante (seguimiento)
Route::get('/estudiante/mis-tutorias', function () {
    return Inertia::render('estudiante/MisTutoriasView');
});
Route::get('/estudiante/postulacion', function () {
    return Inertia::render('estudiante/PostulacionView');
});

//5.19 tutor
Route::get('/tutor/agenda', function () {
    return Inertia::render('tutor/AgendaView');
});
Route::get('/tutor/horarios', function () {
    return Inertia::render('tutor/HorariosView');
});




Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
