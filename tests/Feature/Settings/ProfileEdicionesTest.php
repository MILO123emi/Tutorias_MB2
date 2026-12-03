<?php

use App\Models\SolicitudEdicionPerfil;
use App\Models\User;

test('el estudiante solicita una edición desde su perfil web', function () {
    $estudiante = User::factory()->estudiante()->create();

    $this->actingAs($estudiante)->post('/perfil/ediciones', [
        'name' => 'Nombre corregido',
        'motivo' => 'Mi nombre necesita esta corrección.',
    ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));

    $solicitud = SolicitudEdicionPerfil::where('user_id', $estudiante->id)->sole();
    expect($solicitud->estado)->toBe('PENDIENTE')
        ->and($solicitud->motivo)->toBe('Mi nombre necesita esta corrección.')
        ->and($solicitud->cambios)->toBe([
            'name' => ['antes' => $estudiante->name, 'despues' => 'Nombre corregido'],
        ])
        ->and($estudiante->fresh()->name)->toBe($estudiante->name);
});

test('una edición pendiente impide crear otra solicitud desde la web', function () {
    $estudiante = User::factory()->estudiante()->create();
    $this->actingAs($estudiante)->post('/perfil/ediciones', [
        'name' => 'Primera corrección',
        'motivo' => 'Mi nombre necesita esta corrección.',
    ])->assertRedirect(route('profile.edit'));

    $this->post('/perfil/ediciones', [
        'name' => 'Segunda corrección',
        'motivo' => 'Necesito corregir mi nombre otra vez.',
    ])->assertStatus(409);

    expect(SolicitudEdicionPerfil::where('user_id', $estudiante->id)->count())->toBe(1);
});

test('un administrador no puede solicitar ediciones de perfil desde la web', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/perfil/ediciones', [
        'name' => 'Nombre corregido',
        'motivo' => 'Mi nombre necesita esta corrección.',
    ])->assertForbidden();

    $this->assertDatabaseMissing('solicitudes_edicion_perfil', ['user_id' => $admin->id]);
});
