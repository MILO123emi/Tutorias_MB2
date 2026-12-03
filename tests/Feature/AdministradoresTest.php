<?php

use App\Models\Campus;
use App\Models\User;
use App\Services\PanelGestionService;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

test('admin de campus recibe 403 al consultar o crear administradores', function () {
    $admin = User::factory()->admin()->create();
    $datos = datosAdminCampus('ADMIN', $admin->campus_id);
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/admins')->assertForbidden();
    $this->postJson('/api/v1/admin/admins', $datos)->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => $datos['email']]);
});

test('el servicio impide que un admin de campus cree administradores', function () {
    $admin = User::factory()->admin()->create();
    $datos = datosAdminCampus('ADMIN', $admin->campus_id);

    try {
        app(PanelGestionService::class)->crearPersonal($admin, $datos, 'ADMIN');
        $this->fail('La creación debía devolver 403.');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }

    $this->assertDatabaseMissing('users', ['email' => $datos['email']]);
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

    // Un admin de campus no llega a la ruta: es solo del principal.
    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson('/api/v1/admin/admins', [...datosAdminCampus('ADMIN', $campus->id), 'email' => 'otro@example.test', 'es_admin_principal' => true])
        ->assertForbidden();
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
