<?php

use App\Models\Campus;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('observador no puede entrar a la gestión del panel', function () {
    $this->actingAs(User::factory()->observador()->create());
    foreach (['cuentas', 'validadores', 'administradores'] as $pagina) {
        $this->get('/admin/'.$pagina)->assertForbidden();
    }
});

test('admin busca candidatos de su campus y puede nombrarlos y quitarlos', function () {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();
    $local = User::factory()->create(['name' => 'Candidato local']);
    User::factory()->pendiente()->create(['name' => 'Candidato pendiente']);
    User::factory()->create(['name' => 'Candidato ajeno', 'campus_id' => $otroCampus->id]);
    User::factory()->validador()->create(['name' => 'Candidato nombrado']);
    User::factory()->create(['name' => 'Candidato inactivo', 'activo' => false]);

    $this->actingAs($admin)->get('/admin/validadores?q=candidato')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ValidadoresView')
            ->has('candidatos', 1)->where('candidatos.0.id', $local->id));
    foreach ([$local->email, $local->numero_cuenta] as $busqueda) {
        $this->get('/admin/validadores?'.http_build_query(['q' => $busqueda]))->assertInertia(
            fn (Assert $page) => $page->has('candidatos', 1)->where('candidatos.0.id', $local->id),
        );
    }
    $this->get('/admin/validadores?q=c')->assertInertia(fn (Assert $page) => $page->has('candidatos', 0));
    $this->from('/admin/validadores')->post('/admin/validadores', ['user_id' => $local->id])
        ->assertRedirect('/admin/validadores')->assertSessionHasNoErrors();
    expect($local->refresh()->es_validador)->toBeTrue();

    $this->delete('/admin/validadores/'.$local->id)->assertRedirect()->assertSessionHasNoErrors();
    expect($local->refresh()->es_validador)->toBeFalse();
});

test('admin crea personal en su campus y el principal puede escoger otra sede', function () {
    $admin = User::factory()->admin()->create();
    $principal = User::factory()->adminPrincipal()->create();
    $otroCampus = Campus::whereKeyNot($admin->campus_id)->firstOrFail();
    $datos = [
        'name' => 'Cuenta de personal',
        'email' => 'observador-web@example.test',
        'password' => 'clave-de-prueba',
        'password_confirmation' => 'clave-de-prueba',
        'rol' => 'OBSERVADOR',
        'campus_id' => $otroCampus->id,
    ];

    $this->actingAs($admin)->get('/admin/administradores')->assertInertia(
        fn (Assert $page) => $page->component('admin/AdministradoresView')->where('rol.es_admin_principal', false)->has('campus', 0),
    );
    $this->post('/admin/administradores', $datos)->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => $datos['email'], 'rol' => 'OBSERVADOR', 'campus_id' => $admin->campus_id]);

    $this->actingAs($principal)->get('/admin/administradores')->assertInertia(
        fn (Assert $page) => $page->where('rol.es_admin_principal', true)->has('campus', Campus::count()),
    );
    $this->post('/admin/administradores', array_replace($datos, ['email' => 'admin-web@example.test', 'rol' => 'ADMIN']))
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => 'admin-web@example.test', 'rol' => 'ADMIN', 'campus_id' => $otroCampus->id]);
});
