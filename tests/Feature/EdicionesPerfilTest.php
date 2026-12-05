<?php

use App\Mail\EdicionPerfilRevisadaMail;
use App\Models\Campus;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\SolicitudEdicionPerfil;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

test('un estudiante no cambia el nombre directamente por el API', function () {
    $estudiante = User::factory()->create(['carrera_id' => Carrera::factory()->create()->id]);
    Sanctum::actingAs($estudiante);

    $this->putJson('/api/v1/perfil', [
        'name' => 'Nombre actualizado',
        'telefono' => '12345678',
        'carrera_id' => $estudiante->carrera_id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    expect($estudiante->fresh()->name)->not->toBe('Nombre actualizado');
});

test('una solicitud sin datos distintos devuelve 422', function () {
    $carrera = Carrera::factory()->create();
    $usuario = User::factory()->create(['carrera_id' => $carrera->id]);
    Sanctum::actingAs($usuario);

    $this->postJson('/api/v1/perfil/ediciones', [
        'name' => $usuario->name,
        'numero_cuenta' => $usuario->numero_cuenta,
        'carrera_id' => $usuario->carrera_id,
        'campus_id' => $usuario->campus_id,
        'motivo' => 'Quiero actualizar mis datos.',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('general')
        ->assertJsonPath('errors.general.0', 'No cambió ningún dato.');

    $this->assertDatabaseCount('solicitudes_edicion_perfil', 0);
});

test('una solicitud guarda solo los cambios y no permite una segunda pendiente', function () {
    $estudiante = User::factory()->create();
    $carreraNueva = Carrera::factory()->create();
    $campusViejo = $estudiante->campus_id;
    Sanctum::actingAs($estudiante);

    $respuesta = $this->postJson('/api/v1/perfil/ediciones', [
        'name' => 'Nombre corregido',
        'numero_cuenta' => '1234567890123',
        'carrera_id' => $carreraNueva->id,
        'campus_id' => $estudiante->campus_id,
        'motivo' => 'El nombre de mi cuenta está incorrecto.',
    ])->assertCreated();

    $respuesta->assertJsonPath('solicitud.estado', 'PENDIENTE')
        ->assertJsonPath('solicitud.campus_id', $campusViejo)
        ->assertJsonPath('solicitud.cambios.name.antes', $estudiante->name)
        ->assertJsonPath('solicitud.cambios.name.despues', 'Nombre corregido')
        ->assertJsonPath('solicitud.cambios.carrera_id.despues', $carreraNueva->id);
    $solicitudId = $respuesta->json('solicitud.id');
    $solicitud = SolicitudEdicionPerfil::findOrFail($solicitudId);
    expect(array_keys($solicitud->cambios))->toEqualCanonicalizing(['name', 'numero_cuenta', 'carrera_id']);
    $this->assertDatabaseHas('bitacora', [
        'actor_id' => $estudiante->id,
        'tipo_evento' => 'EDICION_PERFIL_SOLICITADA',
        'entidad_id' => $solicitudId,
    ]);

    $this->postJson('/api/v1/perfil/ediciones', [
        'name' => 'Otro nombre',
        'motivo' => 'También quiero cambiar otro dato.',
    ])->assertConflict();
});

test('el admin principal desactiva y reactiva admins y elimina sus tokens', function () {
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => Campus::where('nombre', 'San Isidro')->value('id')]);
    $admin = User::factory()->admin()->create();
    $token = $admin->createToken('prueba')->plainTextToken;
    Sanctum::actingAs($principal);
    $this->deleteJson("/api/v1/admin/admins/{$admin->id}")->assertOk()->assertJsonPath('message', 'Administrador desactivado.');
    expect($admin->fresh()->activo)->toBeFalse();
    $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $admin->id]);
    $this->postJson("/api/v1/admin/admins/{$admin->id}/activar")->assertOk();
    expect($admin->fresh()->activo)->toBeTrue();
});

test('admin de campus no puede desactivar y principal no puede desactivarse', function () {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $adminCampus = User::factory()->admin()->create(['campus_id' => $campus->id]);
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($adminCampus);
    $this->deleteJson("/api/v1/admin/admins/{$admin->id}")->assertForbidden();
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => $campus->id]);
    Sanctum::actingAs($principal);
    $this->deleteJson("/api/v1/admin/admins/{$principal->id}")->assertStatus(422);
    $noAdmin = User::factory()->create();
    $this->deleteJson("/api/v1/admin/admins/{$noAdmin->id}")->assertNotFound();
});

test('un numero de cuenta repetido no se puede solicitar', function () {
    $otro = User::factory()->create();
    $estudiante = User::factory()->create();
    Sanctum::actingAs($estudiante);

    $this->postJson('/api/v1/perfil/ediciones', [
        'numero_cuenta' => $otro->numero_cuenta,
        'motivo' => 'El número actual tiene un error.',
    ])->assertUnprocessable()->assertJsonValidationErrors('numero_cuenta');
});

test('el admin aprueba y aplica los cambios sin alterar las materias del tutor', function () {
    Mail::fake();
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $carreraActual = Carrera::factory()->create();
    $carreraNueva = Carrera::factory()->create();
    $usuario = User::factory()->create(['campus_id' => $campus->id, 'carrera_id' => $carreraActual->id]);
    PerfilTutor::factory()->aprobado()->for($usuario)->create();
    $materia = Materia::factory()->create(['carrera_id' => $carreraActual->id]);
    $usuario->materias()->attach($materia);
    $admin = User::factory()->admin()->create(['campus_id' => $campus->id]);
    $numero = '1234567890123';

    Sanctum::actingAs($usuario);
    $solicitudId = $this->postJson('/api/v1/perfil/ediciones', [
        'numero_cuenta' => $numero,
        'carrera_id' => $carreraNueva->id,
        'motivo' => 'La carrera de mi perfil cambió.',
    ])->assertCreated()->json('solicitud.id');

    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitudId}/aprobar")
        ->assertOk()->assertJsonPath('solicitud.estado', 'APROBADA');

    expect($usuario->fresh()->numero_cuenta)->toBe($numero)
        ->and($usuario->fresh()->carrera_id)->toBe($carreraNueva->id)
        ->and($usuario->fresh()->materias()->pluck('materias.id')->all())->toBe([$materia->id]);
    $this->assertDatabaseHas('bitacora', ['actor_id' => $admin->id, 'tipo_evento' => 'EDICION_PERFIL_APROBADA']);
    Mail::assertQueued(EdicionPerfilRevisadaMail::class, fn ($mail) => $mail->estado === 'APROBADA');
});

test('al aprobar se vuelve a comprobar que el numero siga libre', function () {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $usuario = User::factory()->create(['campus_id' => $campus->id]);
    $admin = User::factory()->admin()->create(['campus_id' => $campus->id]);
    $numero = '1234567890123';
    Sanctum::actingAs($usuario);
    $solicitudId = $this->postJson('/api/v1/perfil/ediciones', [
        'numero_cuenta' => $numero,
        'motivo' => 'Necesito corregir el número.',
    ])->assertCreated()->json('solicitud.id');

    $otro = User::factory()->create();
    $otro->forceFill(['numero_cuenta' => $numero])->save();
    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitudId}/aprobar")
        ->assertUnprocessable()->assertJsonValidationErrors('numero_cuenta');

    expect($usuario->fresh()->numero_cuenta)->not->toBe($numero);
    $this->assertDatabaseHas('solicitudes_edicion_perfil', ['id' => $solicitudId, 'estado' => 'PENDIENTE']);
});

test('el rechazo guarda el motivo y envía un correo', function () {
    Mail::fake();
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $estudiante = User::factory()->create(['campus_id' => $campus->id]);
    $admin = User::factory()->admin()->create(['campus_id' => $campus->id]);
    Sanctum::actingAs($estudiante);
    $solicitudId = $this->postJson('/api/v1/perfil/ediciones', [
        'name' => 'Nombre solicitado',
        'motivo' => 'Necesito corregir mi nombre.',
    ])->assertCreated()->json('solicitud.id');

    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitudId}/rechazar", ['motivo' => 'La documentación está incompleta.'])
        ->assertOk()->assertJsonPath('solicitud.estado', 'RECHAZADA')
        ->assertJsonPath('solicitud.motivo_rechazo', 'La documentación está incompleta.');

    expect($estudiante->fresh()->name)->not->toBe('Nombre solicitado');
    Mail::assertQueued(EdicionPerfilRevisadaMail::class, fn ($mail) => $mail->estado === 'RECHAZADA' && str_contains($mail->motivo, 'incompleta'));
});

test('el alcance de campus y los permisos de admin se aplican a ediciones', function () {
    $campusOrigen = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $campusOtro = Campus::where('id', '!=', $campusOrigen->id)->firstOrFail();
    $estudiante = User::factory()->create(['campus_id' => $campusOrigen->id]);
    Sanctum::actingAs($estudiante);
    $solicitudId = $this->postJson('/api/v1/perfil/ediciones', [
        'name' => 'Nombre solicitado',
        'motivo' => 'Necesito corregir mi nombre.',
    ])->assertCreated()->json('solicitud.id');

    $adminOtro = User::factory()->admin()->create(['campus_id' => $campusOtro->id]);
    Sanctum::actingAs($adminOtro);
    $this->getJson('/api/v1/admin/ediciones-perfil')->assertOk()->assertJsonPath('meta.total', 0);
    $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitudId}/aprobar")->assertNotFound();

    $validador = User::factory()->validador()->create(['campus_id' => $campusOrigen->id]);
    Sanctum::actingAs($validador);
    // D6: el validador revisa ediciones de su campus (ver EdicionesPerfilValidadorTest), pero no solicita las suyas.
    $this->getJson('/api/v1/admin/ediciones-perfil')->assertOk();
    $this->getJson('/api/v1/perfil/ediciones')->assertForbidden();
});

test('auth yo informa si hay una edición pendiente sin cambiar usuario', function () {
    $estudiante = User::factory()->create();
    Sanctum::actingAs($estudiante);
    $this->postJson('/api/v1/perfil/ediciones', [
        'name' => 'Nombre solicitado',
        'motivo' => 'Necesito corregir mi nombre.',
    ])->assertCreated();

    $this->getJson('/api/v1/auth/yo')->assertOk()
        ->assertJsonPath('edicion_pendiente', true)
        ->assertJsonPath('usuario.name', $estudiante->name)
        ->assertJsonMissingPath('usuario.edicion_pendiente');
});

test('el estudiante conserva el put de perfil si name y carrera no cambian', function () {
    $carrera = Carrera::factory()->create();
    $estudiante = User::factory()->create(['carrera_id' => $carrera->id]);
    Sanctum::actingAs($estudiante);

    $this->putJson('/api/v1/perfil', [
        'name' => $estudiante->name,
        'telefono' => '12345678',
        'carrera_id' => $estudiante->carrera_id,
    ])->assertOk();

    expect($estudiante->fresh()->telefono)->toBe('12345678');
});

test('la web no permite editar el correo del estudiante', function () {
    $estudiante = User::factory()->create(['carrera_id' => Carrera::factory()->create()->id]);

    $this->actingAs($estudiante)->patch('/settings/profile', [
        'email' => 'otro@unicah.edu',
        'telefono' => '12345678',
    ])->assertSessionHasErrors('email');

    expect($estudiante->fresh()->email)->not->toBe('otro@unicah.edu');
});
