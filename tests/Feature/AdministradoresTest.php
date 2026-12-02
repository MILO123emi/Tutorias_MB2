<?php

use App\Models\Campus;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function datosAdminCampus(string $rol, int $campusId): array
{
    return [
        'name' => 'Admin de prueba',
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password-segura',
        'password_confirmation' => 'password-segura',
        'rol' => $rol,
        'campus_id' => $campusId,
    ];
}

test('admin de campus crea ADMIN y OBSERVADOR forzados a su campus', function (string $rol) {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/admin/admins', datosAdminCampus($rol, $otroCampus->id))
        ->assertCreated()->assertJsonPath('usuario.rol', $rol)->assertJsonPath('usuario.campus.id', $admin->campus_id);

    $this->assertDatabaseHas('users', ['email' => User::where('rol', $rol)->latest('id')->value('email'), 'campus_id' => $admin->campus_id, 'estado_cuenta' => 'APROBADA', 'activo' => true]);
})->with(['ADMIN', 'OBSERVADOR']);

test('el principal puede crear un admin en cualquier campus', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    Sanctum::actingAs($principal);

    $this->postJson('/api/v1/admin/admins', datosAdminCampus('ADMIN', $otroCampus->id))
        ->assertCreated()->assertJsonPath('usuario.campus.id', $otroCampus->id);
});

test('validador no administra cuentas de personal y solo el principal consulta el catalogo de campus', function () {
    Sanctum::actingAs(User::factory()->validador()->create());
    $this->getJson('/api/v1/admin/admins')->assertForbidden();
    $this->getJson('/api/v1/admin/campus')->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson('/api/v1/admin/campus')->assertForbidden();

    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $this->getJson('/api/v1/admin/campus')->assertOk();
});
