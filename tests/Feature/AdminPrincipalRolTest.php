<?php

use App\Models\Bitacora;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function urlPrincipal(User $admin): string
{
    return "/api/v1/admin/administradores/{$admin->id}/principal";
}

test('el principal promueve a un admin de campus por la API', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($principal);

    $this->postJson(urlPrincipal($admin), ['es_admin_principal' => true])
        ->assertOk()
        ->assertJsonPath('usuario.id', $admin->id)
        ->assertJsonPath('usuario.es_admin_principal', true);

    expect($admin->fresh()->es_admin_principal)->toBeTrue();
    $evento = Bitacora::where('tipo_evento', 'ADMIN_PROMOVIDO')->first();
    expect($evento->actor_id)->toBe($principal->id)->and($evento->entidad_id)->toBe($admin->id);
});

test('el principal quita el rol a otro principal si queda relevo', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $otro = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);

    $this->postJson(urlPrincipal($otro), ['es_admin_principal' => false])->assertOk()
        ->assertJsonPath('usuario.es_admin_principal', false);

    $evento = Bitacora::where('tipo_evento', 'ADMIN_DEGRADADO')->first();
    expect($otro->fresh()->es_admin_principal)->toBeFalse()
        ->and($evento->actor_id)->toBe($principal->id)->and($evento->entidad_id)->toBe($otro->id);
});

test('un principal puede quitarse el rol a sí mismo solo si queda otro', function () {
    $principal = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);

    $this->postJson(urlPrincipal($principal), ['es_admin_principal' => false])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Debe quedar al menos un administrador principal activo.');
    expect($principal->fresh()->es_admin_principal)->toBeTrue();

    User::factory()->adminPrincipal()->create();
    $this->postJson(urlPrincipal($principal), ['es_admin_principal' => false])->assertOk();
    expect($principal->fresh()->es_admin_principal)->toBeFalse();
});

test('un relevo inactivo no cuenta como principal restante', function () {
    $principal = User::factory()->adminPrincipal()->create();
    User::factory()->adminPrincipal()->suspendido()->create();
    Sanctum::actingAs($principal);

    $this->postJson(urlPrincipal($principal), ['es_admin_principal' => false])->assertStatus(422);
});

test('el admin de campus recibe 403 por API y web', function () {
    $admin = User::factory()->admin()->create();
    $otro = User::factory()->admin()->create();

    Sanctum::actingAs($admin);
    $this->postJson(urlPrincipal($otro), ['es_admin_principal' => true])->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.administradores.principal', $otro), ['es_admin_principal' => true])
        ->assertForbidden();
    expect($otro->fresh()->es_admin_principal)->toBeFalse();
});

test('el destino inactivo o que no es admin da 422', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $inactivo = User::factory()->admin()->suspendido()->create();
    $validador = User::factory()->validador()->create();
    Sanctum::actingAs($principal);

    foreach ([$inactivo, $validador] as $destino) {
        $this->postJson(urlPrincipal($destino), ['es_admin_principal' => true])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Solo se puede cambiar el rol de un administrador activo.');
    }
    expect(Bitacora::whereIn('tipo_evento', ['ADMIN_PROMOVIDO', 'ADMIN_DEGRADADO'])->exists())->toBeFalse();
});

test('si el valor no cambia responde OK sin registrar nada', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($principal);

    $this->postJson(urlPrincipal($admin), ['es_admin_principal' => false])->assertOk();
    expect(Bitacora::whereIn('tipo_evento', ['ADMIN_PROMOVIDO', 'ADMIN_DEGRADADO'])->exists())->toBeFalse();
});

test('el cuerpo exige es_admin_principal booleano', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $admin = User::factory()->admin()->create();

    $this->postJson(urlPrincipal($admin), [])->assertJsonValidationErrors('es_admin_principal');
});

test('el principal cambia el rol desde la web y ve el error si falla', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($principal)
        ->from('/admin/administradores')
        ->post(route('admin.administradores.principal', $admin), ['es_admin_principal' => true])
        ->assertRedirect('/admin/administradores')
        ->assertSessionHas('ok');
    expect($admin->fresh()->es_admin_principal)->toBeTrue();

    $this->actingAs($principal)
        ->from('/admin/administradores')
        ->post(route('admin.administradores.principal', $principal), ['es_admin_principal' => false])
        ->assertRedirect('/admin/administradores');
    expect($principal->fresh()->es_admin_principal)->toBeFalse();
});

test('desde la web el único principal ve el error del servidor al quitarse el rol', function () {
    $solo = User::factory()->adminPrincipal()->create();

    $this->actingAs($solo)
        ->from('/admin/administradores')
        ->post(route('admin.administradores.principal', $solo), ['es_admin_principal' => false])
        ->assertSessionHasErrors(['general' => 'Debe quedar al menos un administrador principal activo.']);
    expect($solo->fresh()->es_admin_principal)->toBeTrue();
});
