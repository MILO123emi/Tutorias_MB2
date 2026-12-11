<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('una cuenta suspendida no inicia sesión y recibe el mensaje en correo', function () {
    $user = User::factory()->suspendido()->create();

    $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors(['email' => 'Su cuenta está suspendida. Comuníquese con Bienestar.']);

    $this->assertGuest();
    $this->get('/login')->assertOk();
});

test('una sesión activa se cierra al suspender la cuenta y login vuelve a cargar', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    User::whereKey($user->id)->update(['activo' => false]);
    $user->refresh();

    $this->get('/dashboard')->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => 'Su cuenta está suspendida. Comuníquese con Bienestar.']);
    $this->assertGuest();
    $this->get('/login')->assertOk();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    // El usuario ve el aviso de espera en el formulario, no una página de error.
    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email' => 'Demasiados intentos. Espere 60 segundos e intente de nuevo.']);
    $this->assertGuest();
});

test('al entrar con otro rol no vuelve a una página guardada que ese rol no puede abrir', function () {
    // Un invitado abre /admin: el middleware auth guarda /admin como url.intended.
    $this->get(route('admin.resumen'))->assertRedirect(route('login'));

    $estudiante = User::factory()->estudiante()->create();

    $this->post(route('login.store'), [
        'email' => $estudiante->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));
});

test('al entrar con el rol correcto sí vuelve a la página guardada', function () {
    $this->get(route('admin.resumen'))->assertRedirect(route('login'));

    $admin = User::factory()->admin()->create();

    $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.resumen'));
});

test('un validador con /admin/cuentas guardada vuelve a esa página al entrar', function () {
    $this->get(route('admin.cuentas'))->assertRedirect(route('login'));

    $validador = User::factory()->validador()->create();

    $this->post(route('login.store'), [
        'email' => $validador->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.cuentas'));
});
