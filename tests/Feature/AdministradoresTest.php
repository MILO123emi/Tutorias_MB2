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

test('admin de campus crea ADMIN forzado a su campus', function (string $rol) {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/admin/admins', datosAdminCampus($rol, $otroCampus->id))
        ->assertCreated()->assertJsonPath('usuario.rol', $rol)->assertJsonPath('usuario.campus.id', $admin->campus_id);

    $this->assertDatabaseHas('users', ['email' => User::where('rol', $rol)->latest('id')->value('email'), 'campus_id' => $admin->campus_id, 'estado_cuenta' => 'APROBADA', 'activo' => true]);
})->with(['ADMIN']);

test('el principal puede crear un admin en cualquier campus', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    Sanctum::actingAs($principal);

    $this->postJson('/api/v1/admin/admins', datosAdminCampus('ADMIN', $otroCampus->id))
        ->assertCreated()->assertJsonPath('usuario.campus.id', $otroCampus->id);

    $this->postJson('/api/v1/admin/validadores', [
        'name' => 'Validador del otro campus', 'email' => 'validador-principal@example.test',
        'password' => 'password-segura', 'password_confirmation' => 'password-segura', 'campus_id' => $otroCampus->id,
    ])->assertCreated()->assertJsonPath('usuario.rol', 'VALIDADOR')->assertJsonPath('usuario.campus.id', $otroCampus->id);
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

test('no se puede crear una cuenta con rol OBSERVADOR', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/admin/admins', datosAdminCampus('OBSERVADOR', User::factory()->admin()->create()->campus_id))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rol');
});

test('admin crea un validador propio y puede activarlo y desactivarlo', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);
    $datos = ['name' => 'Validadora de prueba', 'email' => 'validadora-nueva@example.test', 'password' => 'password-segura', 'password_confirmation' => 'password-segura'];

    $this->postJson('/api/v1/admin/validadores', $datos)->assertCreated()
        ->assertJsonPath('usuario.rol', 'VALIDADOR')->assertJsonPath('usuario.es_validador', true)
        ->assertJsonPath('usuario.campus.id', $admin->campus_id);
    $id = User::where('email', $datos['email'])->value('id');
    $this->deleteJson("/api/v1/admin/validadores/$id")->assertOk();
    $this->assertDatabaseHas('users', ['id' => $id, 'activo' => false]);
    $this->postJson("/api/v1/admin/validadores/$id/activar")->assertOk();
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'VALIDADOR_ACTIVADO', 'entidad_id' => $id]);
});

test('crear validador ya no acepta user_id', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $datos = ['name' => 'Validador nuevo', 'email' => 'sin-user-id@example.test', 'password' => 'password-segura', 'password_confirmation' => 'password-segura', 'user_id' => 12];
    $this->postJson('/api/v1/admin/validadores', $datos)->assertUnprocessable()->assertJsonValidationErrors('user_id');
});
