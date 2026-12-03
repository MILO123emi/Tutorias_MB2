<?php

use App\Models\Bitacora;
use App\Models\Citacion;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('admin cita a un usuario por un evento de la bitacora', function () {
    $admin = User::factory()->admin()->create();
    $tutoria = Tutoria::factory()->estado('NO_ASISTIO_TUTOR')->create();
    $evento = Bitacora::create([
        'actor_id' => $tutoria->estudiante_id, 'tipo_evento' => 'INASISTENCIA_REPORTADA',
        'entidad' => 'tutorias', 'entidad_id' => $tutoria->id, 'detalle' => 'Faltó', 'requiere_atencion' => true,
    ]);
    Sanctum::actingAs($admin);

    $respuesta = $this->postJson('/api/v1/admin/citaciones', [
        'user_id' => $tutoria->tutor_id,
        'mensaje' => '  Preséntate en Bienestar Estudiantil para hablar de la tutoría.  ',
        'fecha_cita' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'tutoria_id' => $tutoria->id,
        'bitacora_id' => $evento->id,
    ]);

    $respuesta->assertCreated()
        ->assertJsonPath('data.citado.id', $tutoria->tutor_id)
        ->assertJsonPath('data.mensaje', 'Preséntate en Bienestar Estudiantil para hablar de la tutoría.')
        ->assertJsonPath('data.enterado', false);
    $this->assertDatabaseHas('citaciones', ['admin_id' => $admin->id, 'user_id' => $tutoria->tutor_id, 'tutoria_id' => $tutoria->id]);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CITACION_CREADA', 'actor_id' => $admin->id, 'entidad_id' => $respuesta->json('data.id')]);
    $this->assertDatabaseHas('notifications', ['notifiable_id' => $tutoria->tutor_id]);
    expect($evento->fresh()->revisado_por)->toBe($admin->id);

    Sanctum::actingAs(User::find($tutoria->tutor_id));
    $this->getJson('/api/v1/citaciones')->assertOk()->assertJsonCount(1, 'data');
});

test('valida los datos de la citacion', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();
    $tutoriaAjena = Tutoria::factory()->create();
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/admin/citaciones', ['user_id' => $admin->id, 'mensaje' => 'Mensaje suficientemente largo.'])
        ->assertUnprocessable()->assertJsonValidationErrors(['user_id' => 'No puede citarse a sí mismo.']);
    $this->postJson('/api/v1/admin/citaciones', ['user_id' => $usuario->id, 'mensaje' => 'corto'])
        ->assertUnprocessable()->assertJsonValidationErrors('mensaje');
    $this->postJson('/api/v1/admin/citaciones', [
        'user_id' => $usuario->id, 'mensaje' => 'Mensaje suficientemente largo.', 'fecha_cita' => now()->subDay()->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors('fecha_cita');
    $this->postJson('/api/v1/admin/citaciones', [
        'user_id' => $usuario->id, 'mensaje' => 'Mensaje suficientemente largo.', 'tutoria_id' => $tutoriaAjena->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['tutoria_id' => 'La persona citada no participa en esa tutoría.']);
    $this->postJson('/api/v1/admin/citaciones', [
        'user_id' => $usuario->id, 'mensaje' => 'Mensaje suficientemente largo.', 'admin_id' => $usuario->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('admin_id');

    expect(Citacion::count())->toBe(0);
});

test('la web cita con solo la fecha y el caso no realizado queda revisado', function () {
    $admin = User::factory()->admin()->create();
    $tutoria = Tutoria::factory()->estado('NO_ASISTIO_ESTUDIANTE')->create();
    $caso = TutoriaNoRealizada::create(['tutoria_id' => $tutoria->id, 'tipo' => 'NO_ASISTIO_ESTUDIANTE']);

    $this->actingAs($admin)->from('/admin/no-realizadas')->post('/admin/citaciones', [
        'user_id' => $tutoria->estudiante_id,
        'mensaje' => 'Preséntese en Bienestar Estudiantil, por favor.',
        'fecha_cita' => now()->toDateString(),
        'tutoria_id' => $tutoria->id,
    ])->assertRedirect('/admin/no-realizadas')->assertSessionHasNoErrors()
        ->assertSessionHas('ok', 'La citación se envió correctamente.');

    expect($caso->fresh()->revisado_por)->toBe($admin->id)
        ->and(Citacion::sole()->fecha_cita->toDateString())->toBe(now()->toDateString());

    $this->from('/admin/no-realizadas')->post('/admin/citaciones', [
        'user_id' => $tutoria->estudiante_id, 'mensaje' => 'Preséntese en Bienestar Estudiantil.',
        'fecha_cita' => now()->subDay()->toDateString(),
    ])->assertSessionHasErrors(['fecha_cita' => 'La fecha de la cita no puede ser anterior a hoy.']);
});

test('no se puede citar a un administrador ni a un validador', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    foreach ([User::factory()->admin()->create(['campus_id' => $admin->campus_id]), User::factory()->validador()->create(['campus_id' => $admin->campus_id])] as $personal) {
        $this->postJson('/api/v1/admin/citaciones', ['user_id' => $personal->id, 'mensaje' => 'Mensaje suficientemente largo.'])
            ->assertUnprocessable()->assertJsonValidationErrors(['user_id' => 'Solo se puede citar a estudiantes y tutores.']);
    }

    $this->assertDatabaseCount('citaciones', 0);
});
