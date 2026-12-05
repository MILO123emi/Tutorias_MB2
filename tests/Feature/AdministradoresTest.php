<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\User;
use App\Services\PanelGestionService;
use Illuminate\Support\Arr;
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

test('el admin de campus lista solo los administradores de su campus', function () {
    $admin = User::factory()->admin()->create();
    $propio = User::factory()->admin()->create(['campus_id' => $admin->campus_id]);
    $ajeno = User::factory()->admin()->create(['campus_id' => Campus::whereKeyNot($admin->campus_id)->value('id')]);
    Sanctum::actingAs($admin);

    $ids = collect($this->getJson('/api/v1/admin/admins')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($admin->id, $propio->id)->not->toContain($ajeno->id);
});

test('el admin de campus crea admins solo en su campus y nunca principales', function () {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();
    Sanctum::actingAs($admin);

    // Aunque mande otro campus, el nuevo queda en el campus de quien lo crea.
    $datos = datosAdminCampus('ADMIN', $otroCampus->id);
    $this->postJson('/api/v1/admin/admins', $datos)
        ->assertCreated()->assertJsonPath('usuario.campus.id', $admin->campus_id)
        ->assertJsonPath('usuario.es_admin_principal', false);
    $this->assertDatabaseHas('users', ['email' => $datos['email'], 'rol' => 'ADMIN', 'campus_id' => $admin->campus_id, 'es_admin_principal' => false]);
    expect(Bitacora::where(['tipo_evento' => 'ADMIN_CREADO', 'actor_id' => $admin->id])->exists())->toBeTrue();

    // Sin campus_id también vale.
    $sinCampus = Arr::except(datosAdminCampus('ADMIN', 0), 'campus_id');
    $this->postJson('/api/v1/admin/admins', $sinCampus)->assertCreated()->assertJsonPath('usuario.campus.id', $admin->campus_id);

    // `false` se acepta; `true` se rechaza.
    $this->postJson('/api/v1/admin/admins', [...datosAdminCampus('ADMIN', $admin->campus_id), 'es_admin_principal' => false])->assertCreated();
    $principal = [...datosAdminCampus('ADMIN', $admin->campus_id), 'es_admin_principal' => true];
    $this->postJson('/api/v1/admin/admins', $principal)->assertUnprocessable()->assertJsonValidationErrors('es_admin_principal');
    $this->assertDatabaseMissing('users', ['email' => $principal['email']]);
});

test('el admin de campus no desactiva ni activa administradores', function () {
    $admin = User::factory()->admin()->create();
    $otro = User::factory()->admin()->create(['campus_id' => $admin->campus_id]);
    Sanctum::actingAs($admin);

    $this->deleteJson("/api/v1/admin/admins/{$otro->id}")->assertForbidden();
    $this->postJson("/api/v1/admin/admins/{$otro->id}/activar")->assertForbidden();
    expect($otro->fresh()->activo)->toBeTrue();
});

test('el servicio fuerza el campus propio y rechaza principales de un admin de campus', function () {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();

    $nuevo = app(PanelGestionService::class)->crearPersonal($admin, [...datosAdminCampus('ADMIN', $otroCampus->id), 'es_admin_principal' => true], 'ADMIN');

    expect($nuevo->campus_id)->toBe($admin->campus_id)->and($nuevo->es_admin_principal)->toBeFalse();
});

test('una cuenta inactiva no lista ni crea administradores', function () {
    $admin = User::factory()->admin()->create(['activo' => false]);
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/admins')->assertForbidden();
    $this->postJson('/api/v1/admin/admins', datosAdminCampus('ADMIN', $admin->campus_id))->assertForbidden();
});

test('el principal puede crear un admin en cualquier campus', function () {
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => Campus::where('nombre', 'San Isidro')->value('id')]);
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    Sanctum::actingAs($principal);

    $this->getJson('/api/v1/admin/admins')->assertOk();
    $this->postJson('/api/v1/admin/admins', datosAdminCampus('ADMIN', $otroCampus->id))
        ->assertCreated()->assertJsonPath('usuario.campus.id', $otroCampus->id);

    // El validador queda en el campus del principal; ya no se elige campus.
    $this->postJson('/api/v1/admin/validadores', [
        'name' => 'Validador del principal', 'email' => 'validador-principal@example.test',
        'password' => 'password-segura', 'password_confirmation' => 'password-segura',
    ])->assertCreated()->assertJsonPath('usuario.rol', 'VALIDADOR')->assertJsonPath('usuario.campus.id', $principal->campus_id);
    $this->postJson('/api/v1/admin/validadores', [
        'name' => 'Validador del otro campus', 'email' => 'validador-otro@example.test',
        'password' => 'password-segura', 'password_confirmation' => 'password-segura', 'campus_id' => $otroCampus->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('campus_id');
});

test('solo un admin principal crea otro admin principal', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $campus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    Sanctum::actingAs($principal);

    $this->postJson('/api/v1/admin/admins', [...datosAdminCampus('ADMIN', $campus->id), 'es_admin_principal' => true])
        ->assertCreated()->assertJsonPath('usuario.es_admin_principal', true);
    $nuevo = User::where('es_admin_principal', true)->whereKeyNot($principal->id)->sole();
    expect($nuevo->esAdminPrincipal())->toBeTrue()->and($nuevo->campus_id)->toBe($campus->id);

    // Un admin de campus entra a la ruta, pero no puede nombrar a un principal.
    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson('/api/v1/admin/admins', [...datosAdminCampus('ADMIN', $campus->id), 'email' => 'otro@example.test', 'es_admin_principal' => true])
        ->assertUnprocessable();
});

test('validador no administra cuentas de personal y solo el principal consulta el catalogo de campus', function () {
    Sanctum::actingAs(User::factory()->validador()->create());
    $this->getJson('/api/v1/admin/admins')->assertForbidden();
    $this->postJson('/api/v1/admin/admins', datosAdminCampus('ADMIN', 1))->assertForbidden();
    $this->getJson('/api/v1/admin/campus')->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson('/api/v1/admin/campus')->assertForbidden();

    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $this->getJson('/api/v1/admin/campus')->assertOk();
});

test('no se puede crear una cuenta con rol OBSERVADOR', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());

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

test('el servicio fuerza el campus propio al crear un validador', function () {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();
    $datos = datosAdminCampus('VALIDADOR', $otroCampus->id);

    $validador = app(PanelGestionService::class)->crearPersonal($admin, $datos, 'VALIDADOR');

    expect($validador->rol)->toBe('VALIDADOR')->and($validador->campus_id)->toBe($admin->campus_id);
    $this->assertDatabaseHas('users', ['id' => $validador->id, 'campus_id' => $admin->campus_id, 'estado_cuenta' => 'APROBADA']);
});

test('crear administradores limita el correo y rechaza un campus que no sea entero', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $datos = datosAdminCampus('ADMIN', 1);

    $this->postJson('/api/v1/admin/admins', [...$datos, 'email' => str_repeat('a', 250).'@example.test'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson('/api/v1/admin/admins', [...$datos, 'campus_id' => [1]])
        ->assertUnprocessable()->assertJsonValidationErrors('campus_id');
    $this->assertDatabaseMissing('users', ['email' => $datos['email']]);
});
