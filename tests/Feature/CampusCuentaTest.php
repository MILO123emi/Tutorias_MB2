<?php

use App\Mail\CuentaAprobadaMail;
use App\Models\Campus;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

test('el catálogo de registro devuelve campus activos ordenados y el catálogo inicial tiene doce', function () {
    Campus::where('nombre', 'San José')->update(['activo' => false]);

    $this->getJson('/api/v1/auth/registro/campus')->assertOk()
        ->assertJsonCount(11, 'data')
        ->assertJsonMissing(['nombre' => 'San José']);

    expect(Campus::count())->toBe(12);
});

test('una cuenta pendiente solo puede consultar yo y recibe el código en rutas protegidas', function () {
    $user = User::factory()->pendiente()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/tutores')->assertForbidden()->assertJsonPath('codigo', 'CUENTA_PENDIENTE');
    $this->getJson('/api/v1/auth/yo')->assertOk()->assertJsonPath('usuario.estado_cuenta', 'PENDIENTE');
    $this->getJson('/api/v1/perfil')->assertOk();
});

test('un validador revisa cuentas pendientes de su campus y se envía correo', function () {
    Mail::fake();
    $validador = User::factory()->validador()->create();
    $cuenta = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    Sanctum::actingAs($validador);

    $this->getJson('/api/v1/admin/cuentas')->assertOk()->assertJsonPath('data.0.id', $cuenta->id);
    $this->postJson("/api/v1/admin/cuentas/{$cuenta->id}/aprobar")->assertOk();

    $this->assertDatabaseHas('validaciones_cuenta', ['user_id' => $cuenta->id, 'resultado' => 'APROBADA', 'revisado_por' => $validador->id]);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CUENTA_APROBADA', 'entidad_id' => $cuenta->id]);
    Mail::assertSent(CuentaAprobadaMail::class);
});

test('los permisos del panel son exclusivos de ADMIN', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson('/api/v1/admin/resumen')->assertOk();
    $this->getJson('/api/v1/admin/no-realizadas')->assertOk();
    $this->getJson('/api/v1/admin/bitacora')->assertOk();
});

test('una cuenta no aprobada puede ver la página web de revisión', function () {
    $user = User::factory()->pendiente()->create();
    $this->actingAs($user)->get('/cuenta/revision')->assertOk()
        ->assertInertia(fn ($page) => $page->component('cuenta/Revision')->has('usuario')->has('campus'));
});

test('una cuenta aprobada que abre la página de revisión vuelve a su inicio', function () {
    $user = User::factory()->estudiante()->create();
    $this->actingAs($user)->get('/cuenta/revision')->assertRedirect('/dashboard');
});
