<?php

use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\SolicitudFoto;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('estudiantes y tutores no pueden entrar al panel administrativo', function () {
    $estudiante = User::factory()->create();
    $this->actingAs($estudiante)->get('/admin')->assertForbidden();
    $this->actingAs($estudiante)->get('/admin/postulaciones')->assertForbidden();
    $this->actingAs($estudiante)->get('/admin/fotos')->assertForbidden();
    $this->get('/admin/no-realizadas')->assertForbidden();
    $this->get('/admin/bitacora')->assertForbidden();
    $this->post('/admin/postulaciones/1/aprobar')->assertForbidden();
    $this->post('/admin/postulaciones/1/rechazar')->assertForbidden();
    $this->post('/admin/fotos/1/aprobar')->assertForbidden();
    $this->post('/admin/fotos/1/rechazar')->assertForbidden();

    $tutor = User::factory()->create();
    PerfilTutor::factory()->aprobado()->for($tutor)->create();
    $this->actingAs($tutor)->get('/admin')->assertForbidden();
    $this->get('/admin/bitacora')->assertForbidden();
});

test('admin ve las colas de postulaciones y fotos', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin/postulaciones')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/PostulacionesView')->has('postulaciones.data'));
    $this->actingAs($admin)->get('/admin/fotos')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/FotosView')->has('fotos.data'));
    $this->actingAs($admin)->get('/admin/no-realizadas')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/NoRealizadasView')->has('noRealizadas.data'));
    $this->actingAs($admin)->get('/admin/bitacora')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/BitacoraView')->has('eventos.data'));
    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ResumenView')->has('contadores.postulaciones_pendientes'));
});

test('aprobar postulacion desde web usa el servicio administrativo', function () {
    $admin = User::factory()->admin()->create();
    $carrera = Carrera::factory()->create();
    $tutor = User::factory()->create(['carrera_id' => $carrera->id]);
    $perfil = PerfilTutor::factory()->create(['user_id' => $tutor->id]);
    $evento = Bitacora::create(['actor_id' => $tutor->id, 'tipo_evento' => 'TUTOR_POSTULADO', 'entidad' => 'perfil_tutor', 'entidad_id' => $perfil->id, 'detalle' => 'Postuló', 'requiere_atencion' => true]);
    $tutor->materias()->attach(Materia::factory()->create(['carrera_id' => $carrera->id]));

    $this->actingAs($admin)->post("/admin/postulaciones/{$perfil->id}/aprobar")
        ->assertRedirect();
    $this->assertDatabaseHas('perfil_tutor', ['id' => $perfil->id, 'estado' => 'APROBADO']);
    expect($evento->fresh()->revisado_at)->not->toBeNull();
});

test('los rechazos administrativos exigen motivo y se guardan', function () {
    $admin = User::factory()->admin()->create();
    $carrera = Carrera::factory()->create();
    $postulante = User::factory()->create(['carrera_id' => $carrera->id]);
    $perfil = PerfilTutor::factory()->create(['user_id' => $postulante->id]);
    $solicitanteFoto = User::factory()->create();
    $foto = SolicitudFoto::create(['user_id' => $solicitanteFoto->id, 'foto_nueva_url' => '/storage/fotos/nueva.jpg']);
    $fotoParaAprobar = SolicitudFoto::create(['user_id' => $solicitanteFoto->id, 'foto_nueva_url' => '/storage/fotos/aprobada.jpg']);

    $this->actingAs($admin)->post("/admin/postulaciones/{$perfil->id}/rechazar", [])->assertSessionHasErrors('motivo');
    $this->post("/admin/postulaciones/{$perfil->id}/rechazar", ['motivo' => 'No cumple los requisitos establecidos.'])->assertRedirect();
    $this->assertDatabaseHas('perfil_tutor', ['id' => $perfil->id, 'estado' => 'RECHAZADO']);

    $this->post("/admin/fotos/{$foto->id}/rechazar", [])->assertSessionHasErrors('motivo');
    $this->post("/admin/fotos/{$foto->id}/rechazar", ['motivo' => 'La imagen no cumple los criterios solicitados.'])->assertRedirect();
    $this->assertDatabaseHas('solicitudes_foto', ['id' => $foto->id, 'estado' => 'RECHAZADA']);
    $this->post("/admin/fotos/{$fotoParaAprobar->id}/aprobar")->assertRedirect();
    $this->assertDatabaseHas('solicitudes_foto', ['id' => $fotoParaAprobar->id, 'estado' => 'APROBADA']);
});
