<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('estudiante ve la solicitud de foto pendiente en su perfil web', function () {
    Storage::fake('public');
    $estudiante = User::factory()->create(['foto_url' => '/storage/fotos/anterior.jpg']);
    $this->actingAs($estudiante)->post('/settings/profile/foto', ['foto' => UploadedFile::fake()->image('nueva.png')])
        ->assertRedirect();
    $this->assertDatabaseHas('solicitudes_foto', ['user_id' => $estudiante->id, 'estado' => 'PENDIENTE']);
    $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->where('fotoSolicitud.estado', 'PENDIENTE'));
});

test('validador no tiene sección ni acceso para cambiar foto desde el perfil web', function () {
    $validador = User::factory()->validador()->create();
    $this->actingAs($validador)->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.rol', 'VALIDADOR'));
    $this->post('/settings/profile/foto', ['foto' => UploadedFile::fake()->image('foto.png')])->assertForbidden();
});
