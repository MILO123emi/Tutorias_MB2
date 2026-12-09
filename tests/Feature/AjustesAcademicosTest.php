<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\Carrera;
use App\Models\Citacion;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\User;
use App\Services\AdminResumenService;
use App\Services\CatalogoService;
use App\Services\CodigoVerificacionService;
use App\Services\Listado;
use App\Services\MateriasTutorService;
use App\Services\ReporteService;
use App\Services\UsuarioAdminService;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

test('una clase general se ofrece para cualquier carrera y tutor', function () {
    $general = Materia::factory()->create(['carrera_id' => null]);
    $carrera = Carrera::factory()->create();
    $propia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $ajena = Materia::factory()->create();
    $tutor = User::factory()->create(['carrera_id' => $carrera->id]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);
    Sanctum::actingAs($tutor);
    $ids = collect($this->getJson('/api/v1/materias?carrera_id='.$carrera->id)->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($general->id, $propia->id)->not->toContain($ajena->id);
    expect(app(MateriasTutorService::class)->disponibles($tutor)->modelKeys())->toContain($general->id);
    $this->putJson('/api/v1/tutor/materias', ['materias' => [$general->id]])->assertOk();
});

test('el catálogo permite generales y no repite su nombre', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $datos = ['codigo' => 'GEN-1', 'nombre' => 'Español general', 'carrera_id' => null];
    $this->postJson('/api/v1/admin/materias', $datos)->assertCreated()->assertJsonPath('data.carrera', null);
    $this->postJson('/api/v1/admin/materias', [...$datos, 'codigo' => 'GEN-2'])->assertJsonValidationErrors('nombre');
    $this->getJson('/api/v1/admin/materias?carrera_id=generales')->assertOk()->assertJsonCount(1, 'data');
});

test('el CSV admite carrera vacía y valida nombres generales', function () {
    $actor = User::factory()->adminPrincipal()->create();
    $reporte = app(CatalogoService::class)->importarMaterias($actor, "codigo,nombre,carrera_codigo\nG-1,Español,\nG-2,Español,\n");
    expect($reporte['importadas'])->toBe(1)->and($reporte['errores'])->toHaveCount(1);
    $this->assertDatabaseHas('materias', ['codigo' => 'G-1', 'carrera_id' => null]);
});

test('gestión académica redirige campus y guarda facultad', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $this->actingAs($principal)->get('/admin/campus')->assertRedirect('/admin/catalogo?seccion=campus');
    Sanctum::actingAs($principal);
    $this->postJson('/api/v1/admin/carreras', ['codigo' => 'SAL', 'nombre' => 'Salud', 'facultad' => 'Ciencias de la Salud'])->assertCreated()->assertJsonPath('data.facultad', 'Ciencias de la Salud');
});

test('facultad filtra solo las carreras de las gráficas', function () {
    $actor = User::factory()->adminPrincipal()->create(['campus_id' => Campus::first()->id]);
    $ingenieria = Carrera::factory()->create(['facultad' => 'Ingeniería']);
    $salud = Carrera::factory()->create(['facultad' => 'Salud']);
    foreach ([$ingenieria, $salud] as $carrera) {
        $estudiante = User::factory()->create(['campus_id' => $actor->campus_id, 'carrera_id' => $carrera->id]);
        Tutoria::factory()->create(['estudiante_id' => $estudiante->id]);
    }
    $service = app(AdminResumenService::class);
    $todo = $service->graficas($actor);
    $filtrado = $service->graficas($actor, null, 'Ingeniería');
    expect($filtrado['carreras'])->toHaveCount(1)->and($filtrado['carreras'][0]['nombre'])->toBe($ingenieria->nombre)
        ->and($filtrado['estados'])->toBe($todo['estados'])->and($filtrado['facultades'])->toContain('Ingeniería', 'Salud');
    expect($service->graficasPrograma($actor, null, 'desconocida')['carreras'])->toBe($todo['carreras']);
    Sanctum::actingAs($actor);
    $this->getJson('/api/v1/admin/programa?facultad=Salud')->assertOk()->assertJsonCount(1, 'data.graficas.carreras');
});

test('detalle y reporte del tutor agrupan realizadas canceladas y rechazadas', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->create(['campus_id' => $admin->campus_id]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);
    foreach (['COMPLETADA', 'CANCELADA_TUTOR', 'CANCELADA_ESTUDIANTE', 'CONFIRMADA'] as $estado) {
        Tutoria::factory()->create(['tutor_id' => $tutor->id, 'estado' => $estado]);
    }
    $datos = app(UsuarioAdminService::class)->tutoriasCompletadas($admin, $tutor->id);
    expect($datos['por_resultado'])->toBe([
        ['nombre' => 'Realizadas', 'total' => 1], ['nombre' => 'Canceladas', 'total' => 2], ['nombre' => 'Rechazadas', 'total' => 0],
    ]);
    $reporte = app(ReporteService::class)->generar($admin, 'tutor', ['usuario_id' => $tutor->id]);
    expect($reporte['graficas'])->toHaveCount(3)->and(app(ReporteService::class)->csv($reporte))->toContain('Canceladas');
});

test('Listado normaliza fechas imposibles y rangos invertidos', function () {
    expect(Listado::fechas(['desde' => '2026-02-30', 'hasta' => '2026-12-08']))->toBe(['desde' => null, 'hasta' => '2026-12-08'])
        ->and(Listado::fechas(['desde' => '2026-12-09', 'hasta' => '2026-12-08']))->toBe(['desde' => null, 'hasta' => null]);
});

test('una general se admite en postulación y el buscador encuentra tutores de otra carrera', function () {
    $general = Materia::factory()->create(['carrera_id' => null]);
    $alumno = User::factory()->create(['carrera_id' => Carrera::factory()->create()->id]);
    $tutor = User::factory()->create(['campus_id' => $alumno->campus_id, 'carrera_id' => Carrera::factory()->create()->id]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);
    $tutor->materias()->attach($general);
    Sanctum::actingAs($alumno);
    $this->postJson('/api/v1/postulaciones', ['materias' => [$general->id]])->assertCreated();
    $ids = collect($this->getJson('/api/v1/tutores?materia_id='.$general->id)->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($tutor->id);
});

test('la migración conserva cascada y bloquea la reversión con generales', function () {
    $carrera = Carrera::factory()->create();
    $propia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $carrera->delete();
    $this->assertDatabaseMissing('materias', ['id' => $propia->id]);
    Materia::factory()->create(['carrera_id' => null]);
    $migracion = require database_path('migrations/2026_12_08_120000_permitir_clases_generales.php');
    expect(fn () => $migracion->down())->toThrow(RuntimeException::class, 'existen clases generales');
});

test('fechas inclusivas llegan a cinco listados y al reporte de bitácora', function () {
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => Campus::first()->id]);
    $actual = '2026-12-08';
    $anterior = '2026-12-07';
    $adminViejo = User::factory()->admin()->create(['created_at' => $anterior.' 23:59:59']);
    $adminNuevo = User::factory()->admin()->create(['created_at' => $actual.' 00:00:00']);
    $vViejo = User::factory()->validador()->create(['campus_id' => $principal->campus_id, 'created_at' => $anterior.' 12:00:00']);
    $vNuevo = User::factory()->validador()->create(['campus_id' => $principal->campus_id, 'created_at' => $actual.' 23:59:59']);
    $estudiante = User::factory()->create();
    $eventos = [];
    $citaciones = [];
    $sugerencias = [];
    foreach ([$anterior, $actual] as $fecha) {
        $evento = Bitacora::create(['actor_id' => $principal->id, 'tipo_evento' => 'FECHA_PRUEBA', 'detalle' => $fecha]);
        $evento->forceFill(['created_at' => $fecha.' 12:00:00'])->save();
        $eventos[] = $evento;
        $citaciones[] = Citacion::factory()->create(['user_id' => $estudiante->id, 'created_at' => $fecha.' 12:00:00']);
        $sugerencias[] = Sugerencia::factory()->create(['autor_id' => $estudiante->id, 'created_at' => $fecha.' 12:00:00']);
    }
    Sanctum::actingAs($principal);
    foreach ([
        ['/api/v1/admin/admins', $adminNuevo->id, $adminViejo->id],
        ['/api/v1/admin/validadores', $vNuevo->id, $vViejo->id],
        ['/api/v1/admin/bitacora?tipo_evento=FECHA_PRUEBA', $eventos[1]->id, $eventos[0]->id],
        ['/api/v1/citaciones', $citaciones[1]->id, $citaciones[0]->id],
        ['/api/v1/sugerencias', $sugerencias[1]->id, $sugerencias[0]->id],
    ] as [$ruta, $incluido, $excluido]) {
        Sanctum::actingAs(str_contains($ruta, '/admin/') ? $principal : $estudiante);
        $union = str_contains($ruta, '?') ? '&' : '?';
        $ids = collect($this->getJson($ruta.$union.'desde='.$actual.'&hasta='.$actual)->assertOk()->json('data'))->pluck('id');
        expect($ids)->toContain($incluido)->not->toContain($excluido);
    }
    Sanctum::actingAs($principal);
    $csv = $this->get('/api/v1/admin/reportes/bitacora?formato=csv&tipo_evento=FECHA_PRUEBA&desde='.$actual.'&hasta='.$actual)->assertOk()->getContent();
    expect($csv)->toContain($actual)->not->toContain($anterior);
    $this->getJson('/api/v1/admin/bitacora?desde=2026-02-30&hasta=no')->assertOk();
});

test('registro y recuperación devuelven el correo exacto sin consultar DNS en pruebas', function () {
    Mail::fake();
    expect(config('magnus.validar_dns_correo'))->toBeFalse();
    $this->postJson('/api/v1/auth/registro/enviar-codigo', ['correo' => ' NUEVA@UNICAH.EDU '])
        ->assertOk()->assertJsonPath('correo', 'nueva@unicah.edu')->assertJsonPath('message', CodigoVerificacionService::mensajeEnviado('nueva@unicah.edu'));
    $this->postJson('/api/v1/auth/recuperar/enviar-codigo', ['correo' => 'nadie@unicah.edu'])->assertOk()->assertJsonPath('correo', 'nadie@unicah.edu');
    $usuario = User::factory()->create();
    Sanctum::actingAs($usuario);
    $this->postJson('/api/v1/cuenta/correo/enviar-codigo')->assertOk()->assertJsonPath('correo', $usuario->email);
});

test('DNS encendido rechaza un dominio reservado sin depender de red', function () {
    config(['magnus.validar_dns_correo' => true, 'tutorias.dominio' => '@unicah.invalid']);
    $this->postJson('/api/v1/auth/registro/enviar-codigo', ['correo' => 'persona@unicah.invalid'])
        ->assertUnprocessable()->assertJsonPath('errors.correo.0', 'No encontramos el dominio de este correo. Revise que esté bien escrito.');
    $this->assertDatabaseMissing('codigos_verificacion', ['correo' => 'persona@unicah.invalid']);
});
