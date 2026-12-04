<?php

use App\Models\PerfilTutor;
use App\Models\User;

test('la página de usuarios presenta listas del campus del administrador', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->create(['campus_id' => $admin->campus_id, 'name' => 'Tutor de prueba']);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);

    $this->actingAs($admin)->get('/admin/usuarios')->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/UsuariosView')
        ->where('tutores.data.0.id', $tutor->id)
        ->where('tutores.data.0.tutorias_completadas', 0)
        ->has('estudiantes.data'));
});

test('la ruta web devuelve el detalle de tutorías en JSON', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->create(['campus_id' => $admin->campus_id]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);

    $this->actingAs($admin)->get("/admin/usuarios/{$tutor->id}/tutorias-completadas")
        ->assertOk()->assertJsonPath('data.tutor_id', $tutor->id)->assertJsonPath('data.completadas', 0)
        ->assertJsonPath('data.horas', 0)->assertJsonPath('data.ultima_completada', null)->assertJsonPath('data.por_clase', []);
});
