<?php

use App\Models\Campus;
use App\Models\Evaluacion;
use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

test('admin ve las evaluaciones recientes con detalle y resumen por tutor', function () {
    $admin = User::factory()->admin()->create();
    $tutoria = Tutoria::factory()->estado('COMPLETADA')->create([
        'estudiante_id' => User::factory()->create(['campus_id' => $admin->campus_id])->id,
    ]);
    $evaluacion = Evaluacion::factory()->create([
        'tutoria_id' => $tutoria->id,
        'estudiante_id' => $tutoria->estudiante_id,
        'tutor_id' => $tutoria->tutor_id,
        'puntuacion' => 4,
        'comentario' => 'Buen acompañamiento.',
    ]);

    $this->actingAs($admin)->get('/admin/evaluaciones')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/EvaluacionesView')
            ->has('evaluaciones.data', 1)
            ->where('evaluaciones.data.0.id', $evaluacion->id)
            ->where('evaluaciones.data.0.comentario', 'Buen acompañamiento.')
            ->has('resumenTutores', 1));
});

test('API de evaluaciones aplica filtros y el alcance del campus', function () {
    $admin = User::factory()->admin()->create();
    $tutoria = Tutoria::factory()->estado('COMPLETADA')->create([
        'estudiante_id' => User::factory()->create(['campus_id' => $admin->campus_id])->id,
    ]);
    $evaluacion = Evaluacion::factory()->create([
        'tutoria_id' => $tutoria->id,
        'estudiante_id' => $tutoria->estudiante_id,
        'tutor_id' => $tutoria->tutor_id,
        'puntuacion' => 5,
        'comentario' => 'Muy claro.',
    ]);
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/evaluaciones?puntuacion=5&solo_con_comentario=1')
        ->assertOk()->assertJsonPath('data.0.id', $evaluacion->id)
        ->assertJsonPath('data.0.comentario', 'Muy claro.')
        ->assertJsonPath('resumen_tutores.0.cantidad', 1);
});

test('validador y estudiante no pueden ver evaluaciones administrativas', function () {
    $this->actingAs(User::factory()->validador()->create())->get('/admin/evaluaciones')->assertForbidden();
    Sanctum::actingAs(User::factory()->validador()->create());
    $this->getJson('/api/v1/admin/evaluaciones')->assertForbidden();
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/v1/admin/evaluaciones')->assertForbidden();
});

test('el admin de campus solo recibe evaluaciones de estudiantes de su campus', function () {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::create(['nombre' => 'Campus Evaluación', 'ciudad' => 'Tegucigalpa', 'direccion' => 'Centro', 'activo' => true]);
    $local = Tutoria::factory()->estado('COMPLETADA')->create(['estudiante_id' => User::factory()->create(['campus_id' => $admin->campus_id])->id]);
    $ajena = Tutoria::factory()->estado('COMPLETADA')->create(['estudiante_id' => User::factory()->create(['campus_id' => $otroCampus->id])->id]);
    $localEval = Evaluacion::factory()->create(['tutoria_id' => $local->id, 'estudiante_id' => $local->estudiante_id, 'tutor_id' => $local->tutor_id]);
    Evaluacion::factory()->create(['tutoria_id' => $ajena->id, 'estudiante_id' => $ajena->estudiante_id, 'tutor_id' => $ajena->tutor_id]);
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/evaluaciones')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $localEval->id);
});

test('el tutor no recibe comentarios de evaluaciones en su agenda', function () {
    $tutoria = Tutoria::factory()->estado('COMPLETADA')->create();
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutoria->tutor_id]);
    Evaluacion::factory()->create([
        'tutoria_id' => $tutoria->id,
        'estudiante_id' => $tutoria->estudiante_id,
        'tutor_id' => $tutoria->tutor_id,
        'comentario' => 'Comentario secreto de tutoría.',
    ]);
    Sanctum::actingAs($tutoria->tutor);

    $this->getJson('/api/v1/mi-agenda?tipo=historial')->assertOk()->assertDontSee('Comentario secreto de tutoría.');
});
