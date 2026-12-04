<?php

use App\Mail\TutoriaReservadaMail;
use App\Models\Carrera;
use App\Models\Disponibilidad;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('las pantallas web requieren iniciar sesión', function () {
    $this->get('/estudiante/explorar')->assertRedirect(route('login'));
    $this->get('/tutor/agenda')->assertRedirect(route('login'));
});

test('estudiante ve explorar y solo sus tutorías', function () {
    $carrera = Carrera::factory()->create();
    $estudiante = User::factory()->create(['carrera_id' => $carrera->id]);
    $tutor = User::factory()->create(['carrera_id' => $carrera->id]);
    PerfilTutor::factory()->aprobado()->for($tutor)->create();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $propia = Tutoria::factory()->create(['estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id, 'materia_id' => $materia->id]);
    Tutoria::factory()->create(['tutor_id' => $tutor->id, 'materia_id' => $materia->id]);

    $this->actingAs($estudiante)->get('/estudiante/explorar')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('estudiante/ExplorarView')->has('tutores.data'));
    $this->actingAs($estudiante)->get('/estudiante/mis-tutorias')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('estudiante/MisTutoriasView')->where('tutorias.data.0.id', $propia->id)->has('tutorias.data', 1));
});

test('dashboard envía al estudiante al área de exploración', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('estudiante.explorar'));
});

test('un estudiante no entra a la agenda de tutor', function () {
    $this->actingAs(User::factory()->create())->get('/tutor/agenda')->assertForbidden();
});

test('un validador no entra al area de tutor aunque tenga un perfil aprobado', function () {
    $validador = User::factory()->validador()->create();
    PerfilTutor::factory()->aprobado()->for($validador)->create();

    $this->actingAs($validador)->get('/tutor/agenda')->assertForbidden();
});

test('estudiante consulta perfil real y sus bloques para solicitar', function () {
    $carrera = Carrera::factory()->create();
    $estudiante = User::factory()->create(['carrera_id' => $carrera->id]);
    $tutor = User::factory()->create(['carrera_id' => $carrera->id]);
    PerfilTutor::factory()->aprobado()->for($tutor)->create();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $tutor->materias()->attach($materia);
    $fecha = now()->addDays(2);
    while ($fecha->isSunday()) {
        $fecha = $fecha->addDay();
    }
    Disponibilidad::create(['tutor_id' => $tutor->id, 'dia_semana' => $fecha->isoWeekday(), 'hora_inicio' => 20, 'modalidad' => 'VIRTUAL']);

    $this->actingAs($estudiante)->get("/estudiante/tutores/{$tutor->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('estudiante/PerfilTutorView')->where('tutor.data.id', $tutor->id));
    $this->get("/estudiante/tutores/{$tutor->id}/solicitar?fecha={$fecha->toDateString()}&hora=20")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('estudiante/SolicitarView')->where('bloque.hora_inicio', 20)->has('materias.data', 1));
});

test('tutor guarda disponibilidad semanal desde la web', function () {
    $tutor = User::factory()->create();
    PerfilTutor::factory()->aprobado()->for($tutor)->create();
    $this->actingAs($tutor)->put('/tutor/horarios', ['bloques' => [['dia_semana' => 2, 'hora_inicio' => 10, 'modalidad' => 'VIRTUAL', 'lugar_o_enlace' => 'https://meet.google.com/abc']]])
        ->assertRedirect();
    $this->assertDatabaseHas('disponibilidad', ['tutor_id' => $tutor->id, 'dia_semana' => 2, 'hora_inicio' => 10]);
});

test('reservar desde web crea la tutoría y abre su confirmación', function () {
    Mail::fake();
    $carrera = Carrera::factory()->create();
    $estudiante = User::factory()->create(['carrera_id' => $carrera->id]);
    $tutor = User::factory()->create(['carrera_id' => $carrera->id]);
    PerfilTutor::factory()->aprobado()->for($tutor)->create();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $tutor->materias()->attach($materia);
    $fecha = now()->addDays(2);
    while ($fecha->isSunday()) {
        $fecha = $fecha->addDay();
    }
    $tutor->disponibilidad()->create(['dia_semana' => $fecha->isoWeekday(), 'hora_inicio' => 20, 'modalidad' => 'PRESENCIAL', 'lugar_o_enlace' => 'Biblioteca']);

    $response = $this->actingAs($estudiante)->post('/estudiante/tutorias', [
        'tutor_id' => $tutor->id, 'fecha' => $fecha->toDateString(), 'hora_inicio' => 20,
        'materia_id' => $materia->id, 'tema' => 'Repaso de ejercicios', 'descripcion' => 'Preparación para el examen parcial.',
    ]);
    $this->assertDatabaseHas('tutorias', ['estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id]);
    $response->assertRedirect(route('estudiante.confirmacion', Tutoria::latest('id')->first()));
    Mail::assertQueued(TutoriaReservadaMail::class);
});
