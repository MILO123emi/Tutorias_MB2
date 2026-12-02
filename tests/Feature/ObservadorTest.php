<?php

use App\Models\Bitacora;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('observador ve los tres listados de su campus y no ejecuta acciones', function () {
    $observador = User::factory()->observador()->create();
    $propio = User::factory()->create(['campus_id' => $observador->campus_id]);
    $ajeno = User::factory()->create(['campus_id' => $observador->campus_id]);
    $tutoria = Tutoria::factory()->create(['estudiante_id' => $propio->id, 'tutor_id' => $ajeno->id]);
    $item = TutoriaNoRealizada::create(['tutoria_id' => $tutoria->id, 'tipo' => 'SIN_CONFIRMAR']);
    Bitacora::create(['actor_id' => $propio->id, 'tipo_evento' => 'EVENTO_LOCAL', 'detalle' => 'Local']);
    Sanctum::actingAs($observador);

    $this->getJson('/api/v1/admin/resumen')->assertOk();
    $this->getJson('/api/v1/admin/no-realizadas')->assertOk()->assertJsonPath('data.0.id', $item->id);
    $this->getJson('/api/v1/admin/bitacora')->assertOk()->assertJsonFragment(['tipo_evento' => 'EVENTO_LOCAL']);
    $this->postJson('/api/v1/admin/citaciones', [])->assertForbidden();
    $this->postJson('/api/v1/admin/postulaciones/1/aprobar')->assertForbidden();
});
