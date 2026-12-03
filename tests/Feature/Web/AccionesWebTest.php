<?php

use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\User;

test('estudiante cancela una tutoría desde la web', function () {
    $estudiante = User::factory()->create();
    $tutoria = Tutoria::factory()->create(['estudiante_id' => $estudiante->id, 'fecha' => now()->addDays(3)->toDateString(), 'estado' => 'CONFIRMADA']);

    $this->actingAs($estudiante)->post("/tutorias/{$tutoria->id}/cancelar", ['motivo' => 'No podré asistir ese día.'])->assertRedirect();
    $this->assertDatabaseHas('tutorias', ['id' => $tutoria->id, 'estado' => 'CANCELADA_ESTUDIANTE']);
});

test('estudiante reporta inasistencia y califica desde la web', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(10, 30));
    $inasistencia = Tutoria::factory()->create(['fecha' => '2026-11-30', 'hora_inicio' => 10]);
    $this->actingAs($inasistencia->estudiante)->post("/tutorias/{$inasistencia->id}/inasistencia", ['motivo' => 'El tutor no se presentó.'])->assertRedirect();
    $this->assertDatabaseHas('tutorias', ['id' => $inasistencia->id, 'estado' => 'NO_ASISTIO_TUTOR']);

    $calificar = Tutoria::factory()->estado('COMPLETADA')->create();
    PerfilTutor::factory()->aprobado()->for($calificar->tutor)->create();
    $this->actingAs($calificar->estudiante)->post("/tutorias/{$calificar->id}/calificar", ['puntuacion' => 5, 'comentario' => 'Explicó con claridad.'])->assertRedirect();
    $this->assertDatabaseHas('evaluaciones', ['tutoria_id' => $calificar->id, 'puntuacion' => 5]);
});

test('estudiante confirma asistencia desde la web', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(10, 15));
    $tutoria = Tutoria::factory()->create(['fecha' => '2026-11-30', 'hora_inicio' => 10]);
    PerfilTutor::factory()->aprobado()->for($tutoria->tutor)->create();
    $this->actingAs($tutoria->estudiante)->post("/tutorias/{$tutoria->id}/asistencia", ['puntuacion' => 5])->assertRedirect();
    $this->assertDatabaseHas('tutorias', ['id' => $tutoria->id, 'estado' => 'COMPLETADA']);
});
