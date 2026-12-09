<?php

use App\Http\Controllers\Api\V1\Admin\BitacoraAdminController;
use App\Http\Controllers\Api\V1\Admin\CarreraAdminController;
use App\Http\Controllers\Api\V1\Admin\CitacionAdminController;
use App\Http\Controllers\Api\V1\Admin\CuentaAdminController;
use App\Http\Controllers\Api\V1\Admin\FotoAdminController;
use App\Http\Controllers\Api\V1\Admin\MateriaAdminController;
use App\Http\Controllers\Api\V1\Admin\NoRealizadaAdminController;
use App\Http\Controllers\Api\V1\Admin\PanelGestionController;
use App\Http\Controllers\Api\V1\Admin\PostulacionAdminController;
use App\Http\Controllers\Api\V1\Admin\ReporteController as ReporteAdminController;
use App\Http\Controllers\Api\V1\Admin\ResumenController;
use App\Http\Controllers\Api\V1\Admin\SugerenciaAdminController;
use App\Http\Controllers\Api\V1\Admin\UsuarioAdminController;
use App\Http\Controllers\Api\V1\AgendaController;
use App\Http\Controllers\Api\V1\AppController;
use App\Http\Controllers\Api\V1\BloqueController;
use App\Http\Controllers\Api\V1\CampusController;
use App\Http\Controllers\Api\V1\CarreraController;
use App\Http\Controllers\Api\V1\CitacionController;
use App\Http\Controllers\Api\V1\CorreoCuentaController;
use App\Http\Controllers\Api\V1\CuentaController;
use App\Http\Controllers\Api\V1\DisponibilidadController;
use App\Http\Controllers\Api\V1\DispositivoController;
use App\Http\Controllers\Api\V1\MateriaController;
use App\Http\Controllers\Api\V1\MisTutoriasController;
use App\Http\Controllers\Api\V1\NotificacionController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Controllers\Api\V1\PostulacionController;
use App\Http\Controllers\Api\V1\RecuperacionController;
use App\Http\Controllers\Api\V1\RegistroController;
use App\Http\Controllers\Api\V1\SesionController;
use App\Http\Controllers\Api\V1\SugerenciaController;
use App\Http\Controllers\Api\V1\TutorController;
use App\Http\Controllers\Api\V1\TutoriaController;
use App\Services\ReporteService;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        // ---------- Sin token ----------
        Route::post('registro/enviar-codigo', [RegistroController::class, 'enviarCodigo'])
            ->middleware('throttle:api-registro-enviar-codigo');
        Route::post('registro/verificar-codigo', [RegistroController::class, 'verificarCodigo'])
            ->middleware('throttle:api-registro-verificar-codigo');
        Route::post('registro/completar', [RegistroController::class, 'completar'])
            ->middleware('throttle:api-registro-completar');
        Route::get('registro/carreras', [CarreraController::class, 'index'])
            ->middleware('throttle:api-registro-carreras');
        Route::get('registro/campus', [CampusController::class, 'catalogo'])->middleware('throttle:api-registro-carreras');

        Route::post('recuperar/enviar-codigo', [RecuperacionController::class, 'enviarCodigo'])
            ->middleware('throttle:api-recuperar-enviar-codigo');
        Route::post('recuperar/restablecer', [RecuperacionController::class, 'restablecer'])
            ->middleware('throttle:api-recuperar-restablecer');

        Route::post('login', [SesionController::class, 'login'])
            ->middleware('throttle:api-login');

        // ---------- Con token ----------
        Route::middleware(['auth:sanctum', 'cuenta.activa', 'correo.vigente', 'cuenta.aprobada'])->group(function () {
            Route::post('logout', [SesionController::class, 'logout']);
            Route::get('yo', [SesionController::class, 'yo']);
        });
    });
    // Versión de la app Android y enlaces de descarga (público)
    Route::get('app/version', [AppController::class, 'version']);

    // Confirmación anual del correo: sirve aunque el correo ya esté vencido
    Route::middleware(['auth:sanctum', 'cuenta.activa'])->prefix('cuenta/correo')->group(function () {
        Route::post('enviar-codigo', [CorreoCuentaController::class, 'enviarCodigo'])->middleware('throttle:api-correo-enviar-codigo');
        Route::post('verificar', [CorreoCuentaController::class, 'verificar'])->middleware('throttle:api-correo-verificar');
    });
    Route::post('cuenta/reenviar-revision', [CuentaController::class, 'reenviar'])->middleware(['auth:sanctum', 'cuenta.activa', 'correo.vigente', 'estudiante']);

    // ---------- Cualquier rol (con token) ----------
    Route::middleware(['auth:sanctum', 'cuenta.activa', 'correo.vigente', 'cuenta.aprobada'])->group(function () {
        // Catálogos
        Route::middleware('estudiante')->group(function () {
            Route::get('carreras', [CarreraController::class, 'index']);
            Route::get('materias', [MateriaController::class, 'index']);
        });

        // Perfil
        Route::get('perfil', [PerfilController::class, 'show']);
        Route::delete('perfil', [PerfilController::class, 'destroy']);
        Route::put('perfil', [PerfilController::class, 'update']);
        Route::put('perfil/password', [PerfilController::class, 'updatePassword']);
        Route::post('perfil/foto', [PerfilController::class, 'subirFoto']);
        Route::delete('perfil/foto', [PerfilController::class, 'quitarFoto'])->middleware('admin');
        Route::get('perfil/foto/solicitud', [PerfilController::class, 'solicitudFoto']);

        Route::middleware('estudiante')->group(function () {
            Route::get('perfil/ediciones', [PerfilController::class, 'ediciones']);
            Route::post('perfil/ediciones', [PerfilController::class, 'solicitarEdicion']);
        });

        Route::middleware('estudiante')->group(function () {
            // Postulación a tutor
            Route::middleware('estudiante')->group(function () {
                Route::post('postulaciones', [PostulacionController::class, 'store']);
                Route::get('postulaciones/mia', [PostulacionController::class, 'mia']);
            });

            // Notificaciones (campanita)
            Route::get('notificaciones', [NotificacionController::class, 'index']);
            Route::get('notificaciones/no-leidas', [NotificacionController::class, 'noLeidas']);
            Route::post('notificaciones/leer-todas', [NotificacionController::class, 'leerTodas']);
            Route::post('notificaciones/{id}/leida', [NotificacionController::class, 'leida']);

            // Citaciones del usuario
            Route::get('citaciones', [CitacionController::class, 'index']);
            Route::post('citaciones/{id}/enterado', [CitacionController::class, 'enterado']);

            // Buzón de sugerencias y quejas
            Route::get('sugerencias', [SugerenciaController::class, 'index']);
            Route::post('sugerencias', [SugerenciaController::class, 'store'])->middleware('throttle:10,1');
            Route::get('sugerencias/{id}', [SugerenciaController::class, 'show'])->whereNumber('id');

            // Dispositivos para push (FCM)
            Route::post('dispositivos', [DispositivoController::class, 'store']);
            Route::delete('dispositivos', [DispositivoController::class, 'destroy']);

            // Búsqueda y perfil público de tutores
            Route::middleware('estudiante')->group(function () {
                Route::get('tutores', [TutorController::class, 'index']);
                Route::get('tutores/{id}', [TutorController::class, 'show'])->whereNumber('id');

                // Tutorías del estudiante
                Route::get('mis-tutorias', [MisTutoriasController::class, 'index']);

                Route::get('tutores/{id}/bloques', [BloqueController::class, 'index'])->whereNumber('id');
                Route::post('tutorias/{tutoria}/cancelar', [TutoriaController::class, 'cancelar'])->whereNumber('tutoria');
                Route::post('tutorias/{tutoria}/asistencia', [TutoriaController::class, 'asistencia'])->whereNumber('tutoria');
                Route::post('tutorias/{tutoria}/inasistencia', [TutoriaController::class, 'inasistencia'])->whereNumber('tutoria');
                Route::post('tutorias/{tutoria}/calificar', [TutoriaController::class, 'calificar'])->whereNumber('tutoria');
                Route::post('tutorias', [TutoriaController::class, 'store']);
                Route::get('tutorias/{tutoria}', [TutoriaController::class, 'show'])->whereNumber('tutoria');
            });

            Route::middleware('tutor')->group(function () {
                Route::get('tutor/materias', [TutorController::class, 'materias']);
                Route::put('tutor/materias', [TutorController::class, 'actualizarMaterias']);
                Route::get('mi-agenda', [AgendaController::class, 'index']);
                Route::get('mi-disponibilidad', [DisponibilidadController::class, 'show']);
                Route::put('mi-disponibilidad', [DisponibilidadController::class, 'update']);
            });
        });

    });

    Route::middleware(['auth:sanctum', 'cuenta.activa', 'correo.vigente', 'cuenta.aprobada', 'validador'])->prefix('admin')->group(function () {
        Route::get('cuentas', [CuentaAdminController::class, 'index']);
        Route::post('cuentas/{user}/aprobar', [CuentaAdminController::class, 'aprobar'])->whereNumber('user');
        Route::post('cuentas/{user}/rechazar', [CuentaAdminController::class, 'rechazar'])->whereNumber('user');
        Route::get('fotos', [FotoAdminController::class, 'index']);
        Route::post('fotos/{solicitud}/aprobar', [FotoAdminController::class, 'aprobar'])->whereNumber('solicitud');
        Route::post('fotos/{solicitud}/rechazar', [FotoAdminController::class, 'rechazar'])->whereNumber('solicitud');
        // Las ediciones de perfil también las revisa el validador, solo de su campus.
        Route::get('ediciones-perfil', [PanelGestionController::class, 'edicionesPerfil']);
        Route::post('ediciones-perfil/{solicitud}/aprobar', [PanelGestionController::class, 'aprobarEdicionPerfil'])->whereNumber('solicitud');
        Route::post('ediciones-perfil/{solicitud}/rechazar', [PanelGestionController::class, 'rechazarEdicionPerfil'])->whereNumber('solicitud');
    });

    Route::middleware(['auth:sanctum', 'cuenta.activa', 'correo.vigente', 'cuenta.aprobada', 'admin'])->prefix('admin')->group(function () {
        Route::get('resumen', [ResumenController::class, 'show']);
        Route::get('evaluaciones', [PanelGestionController::class, 'evaluaciones']);
        Route::get('no-realizadas', [NoRealizadaAdminController::class, 'index']);
        Route::post('no-realizadas/{noRealizada}/revisar', [NoRealizadaAdminController::class, 'revisar'])->whereNumber('noRealizada');
        Route::get('bitacora', [BitacoraAdminController::class, 'index']);
        Route::get('reportes/{tipo}', [ReporteAdminController::class, 'show'])->where('tipo', ReporteService::TIPOS_RUTA);
    });

    // ---------- Solo admin ----------
    Route::middleware(['auth:sanctum', 'cuenta.activa', 'correo.vigente', 'cuenta.aprobada', 'admin'])
        ->prefix('admin')
        ->group(function () {
            Route::get('postulaciones', [PostulacionAdminController::class, 'index']);
            Route::post('postulaciones/{perfil}/aprobar', [PostulacionAdminController::class, 'aprobar'])->whereNumber('perfil');
            Route::post('postulaciones/{perfil}/rechazar', [PostulacionAdminController::class, 'rechazar'])->whereNumber('perfil');

            // Seguimiento
            Route::post('citaciones', [CitacionAdminController::class, 'store']);
            Route::get('sugerencias', [SugerenciaAdminController::class, 'index']);
            Route::post('sugerencias/{sugerencia}/tomar', [SugerenciaAdminController::class, 'tomar'])->whereNumber('sugerencia');
            Route::post('sugerencias/{sugerencia}/responder', [SugerenciaAdminController::class, 'responder'])->whereNumber('sugerencia');
            Route::get('validadores', [PanelGestionController::class, 'validadores']);
            Route::post('validadores', [PanelGestionController::class, 'nombrar']);
            Route::delete('validadores/{user}', [PanelGestionController::class, 'quitar'])->whereNumber('user');
            Route::post('validadores/{user}/activar', [PanelGestionController::class, 'activar'])->whereNumber('user');
            Route::post('validadores/{user}/restablecer-clave', [PanelGestionController::class, 'restablecerClave'])->whereNumber('user');
            Route::get('usuarios', [UsuarioAdminController::class, 'index']);
            Route::get('usuarios/{user}/tutorias-completadas', [UsuarioAdminController::class, 'tutoriasCompletadas'])->whereNumber('user');
            Route::get('admins', [PanelGestionController::class, 'admins']);
            Route::post('admins', [PanelGestionController::class, 'crearAdmin']);
        });
    Route::middleware(['auth:sanctum', 'cuenta.activa', 'correo.vigente', 'cuenta.aprobada', 'admin.principal'])->prefix('admin')->group(function () {
        Route::delete('admins/{user}', [PanelGestionController::class, 'desactivarAdmin'])->whereNumber('user');
        Route::post('admins/{user}/activar', [PanelGestionController::class, 'activarAdmin'])->whereNumber('user');
        Route::post('administradores/{user}/principal', [PanelGestionController::class, 'cambiarPrincipal'])->whereNumber('user');
        Route::get('programa', [ResumenController::class, 'programa']);
        Route::get('campus', [PanelGestionController::class, 'campus']);
        Route::post('campus', [PanelGestionController::class, 'crearCampus']);
        Route::put('campus/{campus}', [PanelGestionController::class, 'actualizarCampus'])->whereNumber('campus');
        // Catálogo de clases y carreras (solo admin principal).
        Route::get('carreras', [CarreraAdminController::class, 'index']);
        Route::post('carreras', [CarreraAdminController::class, 'store']);
        Route::put('carreras/{carrera}', [CarreraAdminController::class, 'update'])->whereNumber('carrera');
        Route::delete('carreras/{carrera}', [CarreraAdminController::class, 'destroy'])->whereNumber('carrera');
        Route::get('materias', [MateriaAdminController::class, 'index']);
        Route::post('materias', [MateriaAdminController::class, 'store']);
        Route::put('materias/{materia}', [MateriaAdminController::class, 'update'])->whereNumber('materia');
        Route::delete('materias/{materia}', [MateriaAdminController::class, 'destroy'])->whereNumber('materia');
    });
});
