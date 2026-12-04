<?php

use App\Models\Campus;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use App\Services\ProgramaAdminService;
use Database\Seeders\AdminPrincipalSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

test('el admin principal recibe San Isidro como campus predeterminado', function () {
    $antesEnv = $_ENV;
    $antesServidor = $_SERVER;
    $_ENV['ADMIN_PRINCIPAL_EMAIL'] = $_SERVER['ADMIN_PRINCIPAL_EMAIL'] = 'principal-test@unicah.edu';
    $_ENV['ADMIN_PRINCIPAL_PASSWORD'] = $_SERVER['ADMIN_PRINCIPAL_PASSWORD'] = 'password-test';
    unset($_ENV['ADMIN_PRINCIPAL_CAMPUS'], $_SERVER['ADMIN_PRINCIPAL_CAMPUS']);

    try {
        app(AdminPrincipalSeeder::class)->run();
    } finally {
        $_ENV = $antesEnv;
        $_SERVER = $antesServidor;
    }

    $principal = User::where('es_admin_principal', true)->firstOrFail();
    expect($principal->campus_id)->toBe(Campus::where('nombre', 'San Isidro')->value('id'));
});

test('el seeder usa el campus configurado por nombre', function () {
    $antesEnv = $_ENV;
    $antesServidor = $_SERVER;
    $_ENV['ADMIN_PRINCIPAL_EMAIL'] = $_SERVER['ADMIN_PRINCIPAL_EMAIL'] = 'principal-campus-test@unicah.edu';
    $_ENV['ADMIN_PRINCIPAL_PASSWORD'] = $_SERVER['ADMIN_PRINCIPAL_PASSWORD'] = 'password-test';
    $_ENV['ADMIN_PRINCIPAL_CAMPUS'] = $_SERVER['ADMIN_PRINCIPAL_CAMPUS'] = 'San Pedro y San Pablo';

    try {
        app(AdminPrincipalSeeder::class)->run();
    } finally {
        $_ENV = $antesEnv;
        $_SERVER = $antesServidor;
    }

    $principal = User::where('es_admin_principal', true)->firstOrFail();
    expect($principal->campus_id)->toBe(Campus::where('nombre', 'San Pedro y San Pablo')->value('id'));
});

test('la migración asigna campus al admin principal existente sin campus', function () {
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => null]);

    (require database_path('migrations/2026_12_02_000003_admin_principal_campus.php'))->up();

    expect($principal->fresh()->campus_id)->toBe(Campus::where('nombre', 'San Isidro')->value('id'));
});

test('Resumen del principal usa su campus por defecto', function () {
    $sanIsidro = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => $sanIsidro->id]);
    Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => $sanIsidro->id])->id]);
    Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => $otroCampus->id])->id]);

    $this->actingAs($principal)->get('/admin/')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ResumenView')
            ->where('campusId', $sanIsidro->id)
            ->where('auth.user.campus.id', $sanIsidro->id)
            ->where('graficas.estados', fn ($estados) => collect($estados)->sum('total') === 1));
});

test('Programa muestra datos de todos los campus y rechaza al admin de campus', function () {
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => Campus::where('nombre', 'San Isidro')->value('id')]);
    Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => Campus::where('nombre', 'San Isidro')->value('id')])->id]);
    Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => Campus::where('nombre', 'San Pedro y San Pablo')->value('id')])->id]);

    $this->actingAs($principal)->get('/admin/programa')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ProgramaView')
            ->where('programa.estados', fn ($estados) => collect($estados)->sum('total') === 2)
            ->has('comparacion.tutorias'));

    $this->get('/admin/programa?campus_id='.Campus::where('nombre', 'San Pedro y San Pablo')->value('id'))->assertInertia(fn (Assert $page) => $page
        ->where('campusId', Campus::where('nombre', 'San Pedro y San Pablo')->value('id'))
        ->where('graficasCampus.estados', fn ($estados) => collect($estados)->sum('total') === 1));

    $this->actingAs(User::factory()->admin()->create())->get('/admin/programa')->assertForbidden();
});

test('No realizadas del principal usa siempre su campus', function () {
    $sanIsidro = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => $sanIsidro->id]);
    $local = Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => $sanIsidro->id])->id]);
    $ajena = Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => $otroCampus->id])->id]);
    TutoriaNoRealizada::create(['tutoria_id' => $local->id, 'tipo' => 'NO_ASISTIO_TUTOR']);
    TutoriaNoRealizada::create(['tutoria_id' => $ajena->id, 'tipo' => 'NO_ASISTIO_ESTUDIANTE']);

    $this->actingAs($principal)->get('/admin/no-realizadas')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/NoRealizadasView')
            ->missing('campusId')->where('resumen.total', 1));

    // Pedir otro campus, o todos, no cambia nada: el principal trabaja con el suyo.
    $this->get('/admin/no-realizadas?campus_id='.$otroCampus->id)->assertInertia(fn (Assert $page) => $page
        ->missing('campusId')->missing('campus')->where('resumen.total', 1));
    $this->get('/admin/no-realizadas?campus_id=todos')->assertInertia(fn (Assert $page) => $page
        ->where('resumen.total', 1));
    Sanctum::actingAs($principal);
    $this->getJson('/api/v1/admin/no-realizadas?campus_id=todos')->assertOk()->assertJsonCount(1, 'data');
});

test('la comparación por campus conserva los totales por estado y omite campus sin tutorías', function () {
    $sede = Campus::firstOrFail();
    $estudiante = User::factory()->create(['campus_id' => $sede->id]);
    Tutoria::factory()->count(2)->create(['estudiante_id' => $estudiante->id, 'estado' => 'CONFIRMADA']);
    Tutoria::factory()->create(['estudiante_id' => $estudiante->id, 'estado' => 'COMPLETADA']);

    $comparacion = app(ProgramaAdminService::class)->comparacion();
    $fila = collect($comparacion['tutorias'])->firstWhere('nombre', $sede->nombre);

    expect($fila['CONFIRMADA'])->toBe(2)
        ->and($fila['COMPLETADA'])->toBe(1)
        ->and(collect($comparacion['tutorias'])->pluck('nombre')->all())->toBe([$sede->nombre])
        ->and(collect($comparacion['estrellas'])->pluck('nombre')->all())->toBe([$sede->nombre]);
});
