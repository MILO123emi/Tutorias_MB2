<?php

use App\Models\PerfilTutor;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users are sent to their home panel', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('estudiante.explorar'));
});

test('tutor aprobado y admin llegan a su panel', function () {
    $tutor = User::factory()->create();
    PerfilTutor::factory()->aprobado()->for($tutor)->create();
    $this->actingAs($tutor)->get('/dashboard')->assertRedirect(route('tutor.agenda'));

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.resumen'));
});
