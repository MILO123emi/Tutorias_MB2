<?php

use App\Models\Campus;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('estudiante ve y consulta solo tutores de su campus y no puede reservar en otra sede', function () {
    $estudiante = User::factory()->create();
    $campusAjeno = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $tutorAjeno = User::factory()->create(['campus_id' => $campusAjeno->id]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutorAjeno->id]);
    Sanctum::actingAs($estudiante);

    $this->getJson('/api/v1/tutores?carrera_id=todas')->assertOk()->assertJsonMissing(['id' => $tutorAjeno->id]);
    $this->getJson("/api/v1/tutores/{$tutorAjeno->id}")->assertNotFound();
    $this->getJson("/api/v1/tutores/{$tutorAjeno->id}/bloques?fecha=2027-01-15")->assertNotFound();

    $this->postJson('/api/v1/tutorias', [
        'tutor_id' => $tutorAjeno->id,
        'fecha' => '2027-01-15',
        'hora_inicio' => 10,
        'materia_id' => Materia::factory()->create()->id,
        'tema' => 'Tema de prueba',
    ])->assertNotFound();
});
