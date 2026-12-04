<?php

use App\Models\Campus;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('el acceso al panel requiere el rol ADMIN', function () {
    $this->actingAs(User::factory()->validador()->create());
    foreach (['', '/no-realizadas', '/bitacora', '/administradores'] as $pagina) {
        $this->get('/admin'.$pagina)->assertForbidden();
    }
});

test('las props de rol ya no incluyen es_observador', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('rol', fn ($rol) => ! $rol->has('es_observador')));
});

test('admin crea y desactiva validadores de su campus', function () {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();
    $this->actingAs($admin)->get('/admin/validadores')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ValidadoresView')
            ->has('validadores.data', 0)->missing('campus'));
    // El formulario manda campus_id vacío; antes eso fallaba sin mostrar el error.
    $datos = ['name' => 'Validadora web', 'email' => 'validadora-web@example.test', 'password' => 'clave-de-prueba', 'password_confirmation' => 'clave-de-prueba', 'campus_id' => null];
    $this->from('/admin/validadores')->post('/admin/validadores', $datos)->assertRedirect('/admin/validadores')->assertSessionHasNoErrors();
    $validadora = User::where('email', $datos['email'])->sole();
    expect($validadora->rol)->toBe('VALIDADOR')->and($validadora->campus_id)->toBe($admin->campus_id);
    $this->delete('/admin/validadores/'.$validadora->id)->assertRedirect()->assertSessionHasNoErrors();
    expect($validadora->refresh()->activo)->toBeFalse();
});

test('el principal consulta y crea administradores en cualquier campus', function () {
    $admin = User::factory()->admin()->create();
    $principal = User::factory()->adminPrincipal()->create();
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();
    $datos = [
        'name' => 'Cuenta de personal',
        'email' => 'rector-web@example.test',
        'password' => 'clave-de-prueba',
        'password_confirmation' => 'clave-de-prueba',
        'rol' => 'ADMIN',
        'campus_id' => $otroCampus->id,
    ];

    $this->actingAs($principal)->get('/admin/administradores')->assertInertia(
        fn (Assert $page) => $page->where('rol.es_admin_principal', true)->has('campus', Campus::count()),
    );
    $this->post('/admin/administradores', $datos)->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => $datos['email'], 'rol' => 'ADMIN', 'campus_id' => $otroCampus->id]);
});

test('el admin de campus consulta y crea administradores solo de su campus', function () {
    $admin = User::factory()->admin()->create();
    $ajeno = User::factory()->admin()->create(['campus_id' => Campus::whereKeyNot($admin->campus_id)->value('id')]);
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();
    $datos = [
        'name' => 'Admin de mi campus',
        'email' => 'admin-campus-web@example.test',
        'password' => 'clave-de-prueba',
        'password_confirmation' => 'clave-de-prueba',
        'rol' => 'ADMIN',
        'campus_id' => null,
    ];

    $this->actingAs($admin)->get('/admin/administradores')->assertOk()->assertInertia(
        fn (Assert $page) => $page->component('admin/AdministradoresView')
            ->where('rol.es_admin_principal', false)->where('campus', [])
            ->where('administradores.data', fn ($filas) => collect($filas)->pluck('id')->contains($admin->id) && ! collect($filas)->pluck('id')->contains($ajeno->id)),
    );
    $this->from('/admin/administradores')->post('/admin/administradores', $datos)
        ->assertRedirect('/admin/administradores')->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => $datos['email'], 'rol' => 'ADMIN', 'campus_id' => $admin->campus_id, 'es_admin_principal' => false]);

    $this->post('/admin/administradores', [...$datos, 'email' => 'otro-campus-web@example.test', 'campus_id' => $otroCampus->id])->assertRedirect();
    $this->assertDatabaseHas('users', ['email' => 'otro-campus-web@example.test', 'campus_id' => $admin->campus_id]);

    $this->post('/admin/administradores', [...$datos, 'email' => 'principal-web@example.test', 'es_admin_principal' => true])
        ->assertSessionHasErrors('es_admin_principal');
    $this->assertDatabaseMissing('users', ['email' => 'principal-web@example.test']);
});

test('una cuenta inactiva no entra a administradores en la web', function () {
    $this->actingAs(User::factory()->admin()->create(['activo' => false]))->get('/admin/administradores')->assertRedirect();
});

test('el principal desactiva y activa un administrador desde la web', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->delete("/admin/administradores/{$principal->id}")->assertForbidden();

    $this->actingAs($principal)->delete("/admin/administradores/{$admin->id}")->assertRedirect();
    expect($admin->fresh()->activo)->toBeFalse();

    $this->post("/admin/administradores/{$admin->id}/activar")->assertRedirect();
    expect($admin->fresh()->activo)->toBeTrue();
});
