<?php

use App\Http\Controllers\Api\V1\Admin\ReporteController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AvisoController;
use App\Http\Controllers\Web\AyudaController;
use App\Http\Controllers\Web\BuzonController;
use App\Http\Controllers\Web\CampusController;
use App\Http\Controllers\Web\CatalogoController;
use App\Http\Controllers\Web\CorreoCuentaController;
use App\Http\Controllers\Web\CuentaController;
use App\Http\Controllers\Web\EstudianteController;
use App\Http\Controllers\Web\GestionPanelController;
use App\Http\Controllers\Web\TutorController as WebTutorController;
use App\Http\Controllers\Web\UsuariosController;
use App\Services\ReporteService;
use Illuminate\Http\Request;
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

// Confirmación anual del correo: sirve aunque el correo ya esté vencido.
Route::middleware(['auth', 'cuenta.activa'])->prefix('cuenta/correo')->group(function () {
    Route::get('/', [CorreoCuentaController::class, 'mostrar'])->name('cuenta.correo');
    Route::post('enviar-codigo', [CorreoCuentaController::class, 'enviarCodigo'])->middleware('throttle:6,1')->name('cuenta.correo.enviar-codigo');
    Route::post('verificar', [CorreoCuentaController::class, 'verificar'])->middleware('throttle:10,1')->name('cuenta.correo.verificar');
});

// Ayuda y descarga de la app Android (públicas)
Route::get('ayuda', [AyudaController::class, 'index'])->name('ayuda');
Route::get('descargar-app', [AyudaController::class, 'descargarApp'])->name('descargar-app');

Route::middleware(['auth', 'cuenta.activa', 'correo.vigente'])->get('/cuenta/revision', [CuentaController::class, 'revision'])->name('cuenta.revision');
Route::middleware(['auth', 'cuenta.activa', 'correo.vigente'])->post('/cuenta/reenviar-revision', [CuentaController::class, 'reenviar'])->name('cuenta.reenviar');
Route::middleware(['auth', 'cuenta.activa', 'correo.vigente', 'cuenta.aprobada'])->group(function () {
    Route::middleware('estudiante')->group(function () {
        Route::get('/estudiante/explorar', [EstudianteController::class, 'explorar'])->name('estudiante.explorar');
        Route::get('/estudiante/tutores/{id}', [EstudianteController::class, 'tutor'])->whereNumber('id')->name('estudiante.tutor');
        Route::get('/estudiante/tutores/{id}/solicitar', [EstudianteController::class, 'solicitar'])->whereNumber('id')->name('estudiante.solicitar');
        Route::post('/estudiante/tutorias', [EstudianteController::class, 'reservar'])->name('estudiante.reservar');
        Route::get('/estudiante/tutorias/{tutoria}/confirmacion', [EstudianteController::class, 'confirmacion'])->name('estudiante.confirmacion');
        Route::get('/estudiante/mis-tutorias', [EstudianteController::class, 'misTutorias'])->name('estudiante.mis-tutorias');
        Route::get('/estudiante/postulacion', [EstudianteController::class, 'postulacion'])->name('estudiante.postulacion');
        Route::post('/estudiante/postulacion', [EstudianteController::class, 'postular'])->name('estudiante.postular');
        Route::post('/tutorias/{tutoria}/cancelar', [EstudianteController::class, 'cancelar'])->name('tutorias.cancelar');
        Route::post('/tutorias/{tutoria}/inasistencia', [EstudianteController::class, 'inasistencia'])->name('tutorias.inasistencia');
        Route::post('/tutorias/{tutoria}/asistencia', [EstudianteController::class, 'asistencia'])->name('tutorias.asistencia');
        Route::post('/tutorias/{tutoria}/calificar', [EstudianteController::class, 'calificar'])->name('tutorias.calificar');
        Route::get('/buzon', [BuzonController::class, 'index'])->name('buzon');
        Route::post('/buzon', [BuzonController::class, 'store'])->middleware('throttle:10,1')->name('buzon.store');
        Route::get('/avisos', [AvisoController::class, 'index'])->name('avisos');
        Route::post('/avisos/citaciones/{id}/enterado', [AvisoController::class, 'enterado'])->whereNumber('id')->name('avisos.citaciones.enterado');
    });
    Route::middleware('tutor')->group(function () {
        Route::get('/tutor/agenda', [WebTutorController::class, 'agenda'])->name('tutor.agenda');
        Route::get('/tutor/horarios', [WebTutorController::class, 'horarios'])->name('tutor.horarios');
        Route::put('/tutor/horarios', [WebTutorController::class, 'guardarHorarios'])->name('tutor.horarios.update');
        Route::get('/tutor/materias', [WebTutorController::class, 'materias'])->name('tutor.materias');
        Route::put('/tutor/materias', [WebTutorController::class, 'guardarMaterias'])->name('tutor.materias.update');
    });
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'resumen'])->name('admin.resumen');
        Route::get('/programa', [AdminController::class, 'programa'])->middleware('admin.principal')->name('admin.programa');
        Route::get('/postulaciones', [AdminController::class, 'postulaciones'])->name('admin.postulaciones');
        Route::post('/postulaciones/{perfil}/aprobar', [AdminController::class, 'aprobar'])->whereNumber('perfil')->name('admin.postulaciones.aprobar');
        Route::post('/postulaciones/{perfil}/rechazar', [AdminController::class, 'rechazar'])->whereNumber('perfil')->name('admin.postulaciones.rechazar');
        Route::get('/no-realizadas', [AdminController::class, 'noRealizadas'])->name('admin.no-realizadas');
        Route::get('/evaluaciones', [AdminController::class, 'evaluaciones'])->name('admin.evaluaciones');
        Route::post('/no-realizadas/{noRealizada}/revisar', [AdminController::class, 'revisarNoRealizada'])->whereNumber('noRealizada')->name('admin.no-realizadas.revisar');
        Route::post('/citaciones', [AdminController::class, 'crearCitacion'])->name('admin.citaciones.store');
        Route::get('/buzon', [BuzonController::class, 'bandeja'])->name('admin.buzon');
        Route::post('/buzon/{sugerencia}/tomar', [BuzonController::class, 'tomar'])->whereNumber('sugerencia')->name('admin.buzon.tomar');
        Route::post('/buzon/{sugerencia}/responder', [BuzonController::class, 'responder'])->whereNumber('sugerencia')->name('admin.buzon.responder');
        Route::get('/bitacora', [AdminController::class, 'bitacora'])->name('admin.bitacora');
        Route::get('/usuarios', [UsuariosController::class, 'index'])->name('admin.usuarios');
        Route::get('/usuarios/{user}/tutorias-completadas', [UsuariosController::class, 'tutoriasCompletadas'])->whereNumber('user')->name('admin.usuarios.tutorias-completadas');
        Route::get('/reportes/{tipo}', [ReporteController::class, 'show'])->where('tipo', ReporteService::TIPOS_RUTA)->name('admin.reportes');
    });

    Route::middleware('validador')->prefix('admin')->group(function () {
        Route::get('/cuentas', [GestionPanelController::class, 'cuentas'])->name('admin.cuentas');
        Route::post('/cuentas/{user}/aprobar', [GestionPanelController::class, 'aprobar'])->whereNumber('user')->name('admin.cuentas.aprobar');
        Route::post('/cuentas/{user}/rechazar', [GestionPanelController::class, 'rechazar'])->whereNumber('user')->name('admin.cuentas.rechazar');
        Route::get('/fotos', [AdminController::class, 'fotos'])->name('admin.fotos');
        Route::post('/fotos/{solicitud}/aprobar', [AdminController::class, 'aprobarFoto'])->whereNumber('solicitud')->name('admin.fotos.aprobar');
        Route::post('/fotos/{solicitud}/rechazar', [AdminController::class, 'rechazarFoto'])->whereNumber('solicitud')->name('admin.fotos.rechazar');
        Route::get('/ediciones-perfil', [AdminController::class, 'edicionesPerfil'])->name('admin.ediciones-perfil');
        Route::post('/ediciones-perfil/{solicitud}/aprobar', [AdminController::class, 'aprobarEdicionPerfil'])->whereNumber('solicitud')->name('admin.ediciones-perfil.aprobar');
        Route::post('/ediciones-perfil/{solicitud}/rechazar', [AdminController::class, 'rechazarEdicionPerfil'])->whereNumber('solicitud')->name('admin.ediciones-perfil.rechazar');
    });

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/validadores', [GestionPanelController::class, 'validadores'])->name('admin.validadores');
        Route::post('/validadores', [GestionPanelController::class, 'nombrar'])->name('admin.validadores.nombrar');
        Route::delete('/validadores/{user}', [GestionPanelController::class, 'quitar'])->whereNumber('user')->name('admin.validadores.quitar');
        Route::post('/validadores/{user}/activar', [GestionPanelController::class, 'activar'])->whereNumber('user')->name('admin.validadores.activar');
        Route::post('/validadores/{user}/restablecer-clave', [GestionPanelController::class, 'restablecerClave'])->whereNumber('user')->name('admin.validadores.restablecer-clave');
        Route::get('/administradores', [GestionPanelController::class, 'administradores'])->name('admin.administradores');
        Route::post('/administradores', [GestionPanelController::class, 'crear'])->name('admin.administradores.crear');
        Route::delete('/administradores/{user}', [GestionPanelController::class, 'desactivarAdmin'])->middleware('admin.principal')->whereNumber('user')->name('admin.administradores.desactivar');
        Route::post('/administradores/{user}/activar', [GestionPanelController::class, 'activarAdmin'])->middleware('admin.principal')->whereNumber('user')->name('admin.administradores.activar');
        Route::post('/administradores/{user}/principal', [GestionPanelController::class, 'cambiarPrincipal'])->middleware('admin.principal')->whereNumber('user')->name('admin.administradores.principal');
        // Campus del sistema: solo el admin principal.
        Route::middleware('admin.principal')->prefix('campus')->group(function () {
            Route::get('/', [CampusController::class, 'index'])->name('admin.campus');
            Route::post('/', [CampusController::class, 'store'])->name('admin.campus.crear');
            Route::put('/{campus}', [CampusController::class, 'update'])->whereNumber('campus')->name('admin.campus.actualizar');
        });
        // "Agregar clases": catálogo de clases y carreras, solo del admin principal.
        Route::middleware('admin.principal')->prefix('catalogo')->group(function () {
            Route::get('/', [CatalogoController::class, 'index'])->name('admin.catalogo');
            Route::get('/clases', [CatalogoController::class, 'clases'])->name('admin.catalogo.clases');
            Route::get('/clases/plantilla', [CatalogoController::class, 'plantilla'])->name('admin.catalogo.clases.plantilla');
            Route::post('/clases/importar', [CatalogoController::class, 'importar'])->name('admin.catalogo.clases.importar');
            Route::post('/clases', [CatalogoController::class, 'crearClase'])->name('admin.catalogo.clases.crear');
            Route::put('/clases/{materia}', [CatalogoController::class, 'editarClase'])->whereNumber('materia')->name('admin.catalogo.clases.editar');
            Route::delete('/clases/{materia}', [CatalogoController::class, 'eliminarClase'])->whereNumber('materia')->name('admin.catalogo.clases.eliminar');
            Route::get('/carreras', [CatalogoController::class, 'carreras'])->name('admin.catalogo.carreras');
            Route::post('/carreras', [CatalogoController::class, 'crearCarrera'])->name('admin.catalogo.carreras.crear');
            Route::put('/carreras/{carrera}', [CatalogoController::class, 'editarCarrera'])->whereNumber('carrera')->name('admin.catalogo.carreras.editar');
            Route::delete('/carreras/{carrera}', [CatalogoController::class, 'eliminarCarrera'])->whereNumber('carrera')->name('admin.catalogo.carreras.eliminar');
        });
    });
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        return redirect()->route($user->esAdmin() ? 'admin.resumen' : ($user->esValidador() ? 'admin.cuentas' : ($user->esTutorAprobado() ? 'tutor.agenda' : 'estudiante.explorar')));
    })->name('dashboard');
});

require __DIR__.'/settings.php';
