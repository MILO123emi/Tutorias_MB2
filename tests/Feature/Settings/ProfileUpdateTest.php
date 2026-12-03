<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('el correo del perfil web no se puede cambiar', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), ['email' => 'test@example.com', 'telefono' => '12345678']);

    $response
        ->assertSessionHasErrors('email');

    $user->refresh();

    expect($user->email)->not->toBe('test@example.com');
    expect($user->email_verified_at)->not->toBeNull();
});

test('email verification status remains unchanged with a phone update', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), ['telefono' => '12345678']);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('eliminar la cuenta la deja inactiva sin borrar datos', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->not->toBeNull()
        ->and($user->fresh()->activo)->toBeFalse();
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CUENTA_DESACTIVADA', 'entidad_id' => $user->id]);
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

test('el administrador principal no puede eliminar su cuenta', function (array $datos) {
    $principal = User::factory()->adminPrincipal()->create();

    $this->actingAs($principal)->delete(route('profile.destroy'), $datos)->assertForbidden();

    $this->assertAuthenticatedAs($principal);
    expect($principal->fresh())->not->toBeNull();
})->with([
    'contraseña correcta' => [['password' => 'password']],
    'contraseña incorrecta' => [['password' => 'incorrecta']],
    'sin contraseña' => [[]],
]);
