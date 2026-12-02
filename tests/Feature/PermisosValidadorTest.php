<?php

use App\Models\SolicitudFoto;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('validador solo entra a cuentas y fotos del panel', function () {
    $validador = User::factory()->validador()->create();
    $cuenta = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    SolicitudFoto::factory()->create(['user_id' => User::factory()->create(['campus_id' => $validador->campus_id])->id]);
    Sanctum::actingAs($validador);

    $this->getJson('/api/v1/admin/cuentas')->assertOk();
    $this->getJson('/api/v1/admin/fotos')->assertOk();
    $this->getJson('/api/v1/admin/postulaciones')->assertForbidden();
    $this->getJson('/api/v1/admin/bitacora')->assertForbidden();
    $this->getJson('/api/v1/admin/no-realizadas')->assertForbidden();
    $this->getJson('/api/v1/admin/resumen')->assertForbidden();
    $this->getJson('/api/v1/admin/no-realizadas')->assertForbidden();
    $this->getJson('/api/v1/tutores')->assertForbidden();
    $this->getJson('/api/v1/tutor/materias')->assertForbidden();
    $this->postJson('/api/v1/postulaciones', ['materias' => [1]])->assertForbidden();
    $this->postJson('/api/v1/tutorias', [])->assertForbidden();
    $this->postJson('/api/v1/admin/citaciones', [])->assertForbidden();
    $this->getJson('/api/v1/auth/yo')->assertOk()->assertJsonPath('usuario.es_validador', true);
});

test('un validador desactivado recibe CUENTA_SUSPENDIDA', function () {
    $validador = User::factory()->validador()->suspendido()->create();
    Sanctum::actingAs($validador);
    $this->getJson('/api/v1/admin/cuentas')->assertForbidden()->assertJsonPath('codigo', 'CUENTA_SUSPENDIDA');
});
