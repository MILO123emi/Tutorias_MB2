<?php

use App\Models\Campus;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('admin lista tutores y estudiantes aprobados activos solo de su campus', function () {
    $admin = User::factory()->admin()->create();
    $campusAjeno = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $tutor = User::factory()->create(['campus_id' => $admin->campus_id, 'name' => 'Ana Tutora']);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);
    $estudiante = User::factory()->create(['campus_id' => $admin->campus_id, 'name' => 'Beto Alumno']);
    $otro = User::factory()->create(['campus_id' => $campusAjeno->id, 'name' => 'Celia Ajena']);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $otro->id]);
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/usuarios?tipo=tutores')->assertOk()->assertJsonPath('data.0.id', $tutor->id)->assertJsonPath('data.0.tutorias_completadas', 0);
    $this->getJson('/api/v1/admin/usuarios?tipo=estudiantes')->assertOk()->assertJsonPath('data.0.id', $estudiante->id)->assertJsonMissing(['id' => $tutor->id])->assertJsonMissing(['id' => $otro->id]);
});

test('admin principal busca por nombre y correo y pagina de cinco en su campus', function () {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => $campus->id]);
    foreach (range(1, 6) as $indice) {
        User::factory()->create(['campus_id' => $campus->id, 'name' => "Alumno {$indice}", 'email' => "alumno{$indice}@ejemplo.test"]);
    }
    Sanctum::actingAs($principal);

    $primera = $this->getJson('/api/v1/admin/usuarios?tipo=estudiantes')->assertOk()
        ->assertJsonPath('meta.per_page', 5)->assertJsonPath('meta.total', 6)->assertJsonPath('meta.last_page', 2);
    expect($primera->json('data'))->toHaveCount(5);
    $this->getJson('/api/v1/admin/usuarios?tipo=estudiantes&buscar=alumno6%40ejemplo.test')
        ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Alumno 6');
});

test('no incluye cuentas sin aprobar ni perfiles de tutor no aprobados como tutores', function () {
    $admin = User::factory()->admin()->create();
    $campus = $admin->campus_id;
    $pendiente = User::factory()->pendiente()->create(['campus_id' => $campus]);
    $rechazada = User::factory()->rechazada()->create(['campus_id' => $campus]);
    $inactivo = User::factory()->suspendido()->create(['campus_id' => $campus]);
    $perfilPendiente = User::factory()->create(['campus_id' => $campus]);
    PerfilTutor::factory()->create(['user_id' => $perfilPendiente->id, 'estado' => 'PENDIENTE']);
    $perfilRechazado = User::factory()->create(['campus_id' => $campus]);
    PerfilTutor::factory()->create(['user_id' => $perfilRechazado->id, 'estado' => 'RECHAZADO']);
    $adminOtro = User::factory()->admin()->create(['campus_id' => $campus]);
    $validador = User::factory()->validador()->create(['campus_id' => $campus]);
    Sanctum::actingAs($admin);

    $tutores = $this->getJson('/api/v1/admin/usuarios?tipo=tutores')->assertOk();
    foreach ([$pendiente, $rechazada, $inactivo, $perfilPendiente, $perfilRechazado, $adminOtro, $validador] as $excluido) {
        $tutores->assertJsonMissing(['id' => $excluido->id]);
    }
    $estudiantes = $this->getJson('/api/v1/admin/usuarios?tipo=estudiantes')->assertOk();
    $estudiantes->assertJsonFragment(['id' => $perfilPendiente->id])->assertJsonFragment(['id' => $perfilRechazado->id]);
});

test('lista y detalle cuentan únicamente tutorías completadas', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->create(['campus_id' => $admin->campus_id]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);
    $estudiante = User::factory()->create(['campus_id' => $admin->campus_id]);
    $materia = Materia::factory()->create();
    $otraMateria = Materia::factory()->create();
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $estudiante->id, 'materia_id' => $materia->id, 'fecha' => '2026-12-01']);
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $estudiante->id, 'materia_id' => $materia->id, 'fecha' => '2026-12-02']);
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $estudiante->id, 'materia_id' => $otraMateria->id, 'fecha' => '2026-12-03']);
    foreach (['CONFIRMADA', 'CANCELADA_TUTOR', 'CANCELADA_ESTUDIANTE', 'NO_ASISTIO_TUTOR', 'NO_ASISTIO_ESTUDIANTE', 'SIN_CONFIRMAR'] as $estado) {
        Tutoria::factory()->estado($estado)->create(['tutor_id' => $tutor->id, 'estudiante_id' => $estudiante->id]);
    }
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/usuarios?tipo=tutores')->assertJsonPath('data.0.tutorias_completadas', 3);
    $this->getJson("/api/v1/admin/usuarios/{$tutor->id}/tutorias-completadas")
        ->assertOk()->assertJsonPath('data.completadas', 3)->assertJsonPath('data.horas', 3)
        ->assertJsonPath('data.ultima_completada', '2026-12-03')->assertJsonPath('data.por_clase.0.completadas', 2)
        ->assertJsonPath('data.por_clase.1.completadas', 1);
});

test('detalle no expone estudiantes ni tutores de otro campus', function () {
    $admin = User::factory()->admin()->create();
    $campusAjeno = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $ajeno = User::factory()->create(['campus_id' => $campusAjeno->id]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $ajeno->id]);
    $estudiante = User::factory()->create(['campus_id' => $admin->campus_id]);
    Sanctum::actingAs($admin);
    $this->getJson("/api/v1/admin/usuarios/{$ajeno->id}/tutorias-completadas")->assertNotFound();
    $this->getJson("/api/v1/admin/usuarios/{$estudiante->id}/tutorias-completadas")->assertNotFound();
    $this->getJson('/api/v1/admin/usuarios/999999/tutorias-completadas')->assertNotFound();
});

test('tipo es obligatorio y quien no es admin no consulta usuarios', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/admin/usuarios')->assertUnprocessable();
    $estudiante = User::factory()->create(['campus_id' => $admin->campus_id]);
    Sanctum::actingAs($estudiante);
    $this->getJson('/api/v1/admin/usuarios?tipo=tutores')->assertForbidden();
    $validador = User::factory()->validador()->create(['campus_id' => $admin->campus_id]);
    Sanctum::actingAs($validador);
    $this->getJson('/api/v1/admin/usuarios?tipo=tutores')->assertForbidden();
});

test('un estudiante que postula a tutor sale con la lista de clases vacía y sin tutorías completadas', function () {
    $admin = User::factory()->admin()->create();
    $postulante = User::factory()->create(['campus_id' => $admin->campus_id]);
    PerfilTutor::factory()->create(['user_id' => $postulante->id, 'estado' => 'PENDIENTE']);
    $postulante->materias()->attach(Materia::factory()->create()->id);
    Sanctum::actingAs($admin);

    $fila = $this->getJson('/api/v1/admin/usuarios?tipo=estudiantes')->assertOk()->assertJsonPath('data.0.id', $postulante->id)->json('data.0');

    expect($fila['materias'])->toBe([])->and($fila)->not->toHaveKey('tutorias_completadas');
});
