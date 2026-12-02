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
    $this->postJson('/api/v1/admin/citaciones', [])->assertForbidden();
});
