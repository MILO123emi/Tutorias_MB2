<?php

use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('un tutor aprobado puede consultar y actualizar sus materias', function () {
    $tutor = User::factory()->create();
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);
    $carrera = Carrera::factory()->create();
    $tutor->update(['carrera_id' => $carrera->id]);
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $materiaNueva = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $otraCarrera = Carrera::factory()->create();
    $materiaAjena = Materia::factory()->create(['carrera_id' => $otraCarrera->id]);
    $tutoriaVieja = Tutoria::factory()->create(['tutor_id' => $tutor->id, 'materia_id' => $materia->id]);
    Sanctum::actingAs($tutor);

    $this->getJson('/api/v1/tutor/materias')->assertOk()->assertJsonFragment(['id' => $materia->id]);
    $this->putJson('/api/v1/tutor/materias', ['materias' => [$materia->id]])->assertOk();
    $this->putJson('/api/v1/tutor/materias', ['materias' => [$materiaAjena->id]])->assertUnprocessable()->assertJsonValidationErrors('materias.0');
    $this->putJson('/api/v1/tutor/materias', ['materias' => []])->assertUnprocessable()->assertJsonValidationErrors('materias');
    $this->putJson('/api/v1/tutor/materias', ['materias' => [$materiaNueva->id]])->assertOk();
    $this->assertDatabaseHas('tutor_materias', ['tutor_id' => $tutor->id, 'materia_id' => $materiaNueva->id]);
    $this->assertDatabaseMissing('tutor_materias', ['tutor_id' => $tutor->id, 'materia_id' => $materia->id]);
    $this->assertDatabaseHas('tutorias', ['id' => $tutoriaVieja->id, 'materia_id' => $materia->id]);
});

test('una cuenta sin tutoría aprobada no puede gestionar materias', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/v1/tutor/materias')->assertForbidden();
    $this->putJson('/api/v1/tutor/materias', ['materias' => [1]])->assertForbidden();
});
