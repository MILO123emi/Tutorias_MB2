<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('el middleware devuelve código para cuenta pendiente y permite reenviar la rechazada', function () {
    $user = User::factory()->pendiente()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/tutores')->assertForbidden()->assertJsonPath('codigo', 'CUENTA_PENDIENTE');
    $this->getJson('/api/v1/auth/yo')->assertOk();
    $this->getJson('/api/v1/perfil')->assertOk();

    $user->forceFill(['estado_cuenta' => 'RECHAZADA'])->save();
    $this->getJson('/api/v1/tutores')->assertForbidden()->assertJsonPath('codigo', 'CUENTA_RECHAZADA');
    $this->postJson('/api/v1/cuenta/reenviar-revision')->assertOk()
        ->assertJsonPath('usuario.estado_cuenta', 'PENDIENTE');
});
