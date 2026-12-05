<?php

use App\Models\Campus;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\SolicitudEdicionPerfil;
use App\Models\Tutoria;
use App\Models\User;
use App\Services\AdminResumenService;
use App\Services\AlcanceCampusService;
use App\Services\ConsultaAdminService;
use App\Services\EdicionPerfilService;
use App\Services\UsuarioAdminService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('la unificación conserva datos y relaciones al migrar y revertir', function () {
    $migracion = require database_path('migrations/2026_12_05_100000_unificar_carrera_y_facultad.php');
    $migracion->down();
    $facultad = DB::table('facultades')->insertGetId(['codigo' => 'ING', 'nombre' => 'Ingeniería']);
    $carrera = Carrera::factory()->create();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    DB::table('materias')->where('id', $materia->id)->update(['facultad_id' => $facultad]);
    $usuario = User::factory()->create(['carrera_id' => $carrera->id]);
    $usuario->materias()->attach($materia->id);

    try {
        $migracion->up();
        expect(Schema::hasColumn('carreras', 'codigo'))->toBeTrue();
        $this->assertDatabaseHas('facultades', ['id' => $facultad, 'codigo' => 'ING']);
        $this->assertDatabaseHas('materias', ['id' => $materia->id, 'facultad_id' => $facultad, 'carrera_id' => $carrera->id]);
        $migracion->down();
        expect(Schema::hasColumn('carreras', 'codigo'))->toBeFalse();
        $this->assertDatabaseHas('facultades', ['id' => $facultad, 'codigo' => 'ING']);
        $this->assertDatabaseHas('materias', ['id' => $materia->id, 'facultad_id' => $facultad, 'carrera_id' => $carrera->id]);
        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'carrera_id' => $carrera->id]);
        $this->assertDatabaseHas('tutor_materias', ['tutor_id' => $usuario->id, 'materia_id' => $materia->id]);
    } finally {
        if (! Schema::hasColumn('carreras', 'codigo')) {
            $migracion->up();
        }
    }
});

test('un actor sin campus no lista usuarios ni comparte alcance con otro sin campus', function () {
    $actor = User::factory()->admin()->create(['campus_id' => null]);
    $otro = User::factory()->create(['campus_id' => null]);
    User::factory()->create();
    $alcance = app(AlcanceCampusService::class);

    expect($alcance->filtrarUsuarios(User::query(), $actor, null)->count())->toBe(0);
    expect($alcance->mismoCampus($actor, $otro))->toBeFalse();
    $usuarios = app(UsuarioAdminService::class);
    expect($usuarios->listar($actor, ['tipo' => 'estudiantes'])->total())->toBe(0);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $otro->id]);
    expect(fn () => $usuarios->tutoriasCompletadas($actor, $otro->id))
        ->toThrow(NotFoundHttpException::class);
});

test('un validador sin campus no lista ediciones de otros campus', function () {
    $estudiante = User::factory()->create();
    SolicitudEdicionPerfil::create([
        'user_id' => $estudiante->id, 'campus_id' => $estudiante->campus_id,
        'motivo' => 'Corregir nombre en la cuenta.',
        'cambios' => ['name' => ['antes' => $estudiante->name, 'despues' => 'Nombre corregido']],
    ]);
    $actor = User::factory()->validador()->create(['campus_id' => null]);
    Sanctum::actingAs($actor);

    $this->getJson('/api/v1/admin/ediciones-perfil')->assertOk()->assertJsonCount(0, 'data');
    expect(app(EdicionPerfilService::class)->pendientesAdmin($actor)->total())->toBe(0);
});

test('un administrador sin campus no obtiene resúmenes globales', function (string $accion) {
    $actor = User::factory()->admin()->create(['campus_id' => null]);
    User::factory()->create();

    expect(fn () => match ($accion) {
        'resumen' => app(AdminResumenService::class)->resumen($actor),
        'graficas' => app(AdminResumenService::class)->graficas($actor),
        'no realizadas' => app(ConsultaAdminService::class)->noRealizadas([], false, false, $actor),
        'resumen no realizadas' => app(ConsultaAdminService::class)->resumenNoRealizadas([], $actor),
        'gráficas no realizadas' => app(ConsultaAdminService::class)->graficasNoRealizadas($actor),
        'evaluaciones' => app(ConsultaAdminService::class)->evaluaciones($actor, []),
    })->toThrow(HttpException::class, 'Su cuenta no tiene un campus asignado.');
})->with(['resumen', 'graficas', 'no realizadas', 'resumen no realizadas', 'gráficas no realizadas', 'evaluaciones']);

test('el principal no puede pedir gráficas de otro campus', function () {
    $propio = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $ajeno = Campus::where('id', '!=', $propio->id)->firstOrFail();
    $actor = User::factory()->adminPrincipal()->create(['campus_id' => $propio->id]);
    $estudiante = User::factory()->create(['campus_id' => $ajeno->id]);
    Tutoria::factory()->create(['estudiante_id' => $estudiante->id]);

    expect(app(AdminResumenService::class)->graficas($actor, $ajeno->id)['estados'])->toBe([]);
});

test('la reversión admite una base donde ya corrió la versión que eliminaba facultades', function () {
    $migracion = require database_path('migrations/2026_12_05_100000_unificar_carrera_y_facultad.php');
    $materia = Materia::factory()->create();
    Schema::table('materias', function (Blueprint $table) {
        $table->dropForeign(['facultad_id']);
        $table->dropColumn('facultad_id');
    });
    Schema::drop('facultades');

    try {
        $migracion->down();
        expect(Schema::hasTable('facultades'))->toBeTrue();
        expect(Schema::hasColumn('materias', 'facultad_id'))->toBeTrue();
        $this->assertDatabaseHas('materias', ['id' => $materia->id]);
    } finally {
        if (! Schema::hasColumn('carreras', 'codigo')) {
            $migracion->up();
        }
    }
});

test('el servicio de Usuarios rechaza actores que no administran', function (string $accion) {
    $actor = User::factory()->create();
    $servicio = app(UsuarioAdminService::class);

    try {
        if ($accion === 'listar') {
            $servicio->listar($actor, ['tipo' => 'estudiantes']);
        } else {
            $servicio->tutoriasCompletadas($actor, $actor->id);
        }
        $this->fail('La consulta debió rechazarse.');
    } catch (HttpException $error) {
        expect($error->getStatusCode())->toBe(403);
    }
})->with(['listar', 'detalle']);
