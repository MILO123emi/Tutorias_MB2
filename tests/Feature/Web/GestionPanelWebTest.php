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

test('solo el principal puede consultar y crear administradores', function () {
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

    $this->actingAs($admin)->get('/admin/administradores')->assertForbidden();
    $this->post('/admin/administradores', $datos)->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => $datos['email']]);

    $this->actingAs($principal)->get('/admin/administradores')->assertInertia(
        fn (Assert $page) => $page->where('rol.es_admin_principal', true)->has('campus', Campus::count()),
    );
    $this->post('/admin/administradores', array_replace($datos, ['email' => 'admin-web@example.test', 'rol' => 'ADMIN']))
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => 'admin-web@example.test', 'rol' => 'ADMIN', 'campus_id' => $otroCampus->id]);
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
