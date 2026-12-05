<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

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

const MENSAJE_UNICO_PRINCIPAL = 'No puede desactivar su cuenta: es el único administrador principal activo.';

test('un principal desactiva su cuenta si hay otro principal activo', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $otro = User::factory()->adminPrincipal()->create();
    $token = $principal->createToken('movil');

    $this->actingAs($principal)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect(route('home'));

    $this->assertGuest();
    expect($principal->fresh()->activo)->toBeFalse()
        ->and($otro->fresh()->activo)->toBeTrue()
        ->and($principal->tokens()->count())->toBe(0);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CUENTA_DESACTIVADA', 'entidad_id' => $principal->id]);
});

test('el único principal activo no puede desactivar su cuenta', function () {
    $principal = User::factory()->adminPrincipal()->create();

    $this->actingAs($principal)->from(route('profile.edit'))->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['cuenta' => MENSAJE_UNICO_PRINCIPAL]);

    $this->assertAuthenticatedAs($principal);
    expect($principal->fresh()->activo)->toBeTrue();
    $this->assertDatabaseMissing('bitacora', ['tipo_evento' => 'CUENTA_DESACTIVADA', 'entidad_id' => $principal->id]);
});

test('otro principal inactivo o un admin de campus no cuentan como relevo', function () {
    $principal = User::factory()->adminPrincipal()->create();
    User::factory()->adminPrincipal()->suspendido()->create();
    User::factory()->admin()->create();
    User::factory()->validador()->create();

    $this->actingAs($principal)->from(route('profile.edit'))->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['cuenta' => MENSAJE_UNICO_PRINCIPAL]);

    expect($principal->fresh()->activo)->toBeTrue();
});

test('el principal que rechazan sigue pidiendo la contraseña correcta', function (array $datos) {
    $principal = User::factory()->adminPrincipal()->create();
    User::factory()->adminPrincipal()->create();

    $this->actingAs($principal)->from(route('profile.edit'))->delete(route('profile.destroy'), $datos)
        ->assertSessionHasErrors('password');

    $this->assertAuthenticatedAs($principal);
    expect($principal->fresh()->activo)->toBeTrue();
})->with([
    'contraseña incorrecta' => [['password' => 'incorrecta']],
    'sin contraseña' => [[]],
]);

test('un admin de campus desactiva su cuenta como siempre', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect(route('home'));

    expect($admin->fresh()->activo)->toBeFalse();
});

test('el perfil del principal ofrece desactivar la cuenta', function () {
    $principal = User::factory()->adminPrincipal()->create();

    $this->actingAs($principal)->get(route('profile.edit'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('auth.user.es_admin_principal', true)->where('auth.user.rol', 'ADMIN'));
});

test('un principal sin cuenta aprobada no sirve como relevo', function () {
    $principal = User::factory()->adminPrincipal()->create();
    User::factory()->adminPrincipal()->pendiente()->create();

    $this->actingAs($principal)->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['cuenta' => MENSAJE_UNICO_PRINCIPAL]);

    expect($principal->fresh()->activo)->toBeTrue();
});

test('el último principal recibe el mismo rechazo al desactivar por API', function () {
    $principal = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);

    $this->deleteJson('/api/v1/perfil', ['password' => 'password'])
        ->assertUnprocessable()->assertJsonPath('errors.cuenta.0', MENSAJE_UNICO_PRINCIPAL);
    expect($principal->fresh()->activo)->toBeTrue();
});

test('la desactivación por API exige clave y revoca los tokens con un relevo', function () {
    $principal = User::factory()->adminPrincipal()->create();
    User::factory()->adminPrincipal()->create();
    $token = $principal->createToken('prueba')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/v1/perfil', ['password' => 'incorrecta'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    expect($principal->fresh()->activo)->toBeTrue();
    $this->withToken($token)->deleteJson('/api/v1/perfil', ['password' => 'password'])->assertOk();
    expect($principal->fresh()->activo)->toBeFalse();
    expect($principal->tokens()->count())->toBe(0);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CUENTA_DESACTIVADA', 'entidad_id' => $principal->id]);
});
