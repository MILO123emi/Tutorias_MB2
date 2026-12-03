<?php

use App\Models\Campus;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\User;
use App\Notifications\SugerenciaRespondida;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

function datosSugerencia(array $extra = []): array
{
    return [
        'tipo' => 'QUEJA',
        'categoria' => 'SOBRE_TUTOR',
        'asunto' => 'El tutor no llegó',
        'descripcion' => 'Esperé quince minutos y el tutor nunca llegó a la tutoría.',
        ...$extra,
    ];
}

test('un estudiante envía una queja ligada a su tutoría y queda abierta en su campus', function () {
    $estudiante = User::factory()->create();
    $tutoria = Tutoria::factory()->create(['estudiante_id' => $estudiante->id]);
    Sanctum::actingAs($estudiante);

    $this->postJson('/api/v1/sugerencias', datosSugerencia(['tutoria_id' => $tutoria->id]))
        ->assertCreated()
        ->assertJsonPath('data.estado', 'ABIERTA')
        ->assertJsonPath('data.tutoria.id', $tutoria->id)
        ->assertJsonMissingPath('data.autor');

    $this->assertDatabaseHas('sugerencias', [
        'autor_id' => $estudiante->id,
        'campus_id' => $estudiante->campus_id,
        'tipo' => 'QUEJA',
    ]);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'SUGERENCIA_CREADA', 'actor_id' => $estudiante->id]);
});

test('no se puede ligar una tutoría ajena ni mandar el estado', function () {
    $estudiante = User::factory()->create();
    $ajena = Tutoria::factory()->create();
    Sanctum::actingAs($estudiante);

    $this->postJson('/api/v1/sugerencias', datosSugerencia(['tutoria_id' => $ajena->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('tutoria_id');
    $this->postJson('/api/v1/sugerencias', datosSugerencia(['estado' => 'CERRADA']))
        ->assertUnprocessable()->assertJsonValidationErrors('estado');

    $this->assertDatabaseCount('sugerencias', 0);
});

test('un usuario no puede tener más de cinco envíos sin responder', function () {
    $estudiante = User::factory()->create();
    Sugerencia::factory()->count(5)->create(['autor_id' => $estudiante->id]);
    Sanctum::actingAs($estudiante);

    $this->postJson('/api/v1/sugerencias', datosSugerencia())
        ->assertUnprocessable()->assertJsonValidationErrors('general');
});

test('el personal no usa el buzón como autor', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson('/api/v1/sugerencias', datosSugerencia())->assertForbidden();

    Sanctum::actingAs(User::factory()->validador()->create());
    $this->postJson('/api/v1/sugerencias', datosSugerencia())->assertForbidden();
});

test('cada persona ve solo lo que envió', function () {
    $estudiante = User::factory()->create();
    $propia = Sugerencia::factory()->create(['autor_id' => $estudiante->id]);
    $ajena = Sugerencia::factory()->create();
    Sanctum::actingAs($estudiante);

    $this->getJson('/api/v1/sugerencias')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $propia->id);
    $this->getJson("/api/v1/sugerencias/{$propia->id}")->assertOk();
    $this->getJson("/api/v1/sugerencias/{$ajena->id}")->assertNotFound();
});

test('un estudiante no entra a la bandeja del buzón', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/admin/sugerencias')->assertForbidden();
});

test('el admin de campus ve y atiende solo las de su campus', function () {
    $admin = User::factory()->admin()->create();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $local = Sugerencia::factory()->create();
    $ajena = Sugerencia::factory()->create(['autor_id' => User::factory()->create(['campus_id' => $otroCampus->id])->id]);
    Sanctum::actingAs($admin);

    $ids = collect($this->getJson('/api/v1/admin/sugerencias')->assertOk()->json('data'))->pluck('id');
    expect($ids->all())->toBe([$local->id]);

    $this->postJson("/api/v1/admin/sugerencias/{$ajena->id}/tomar")->assertNotFound();
    $this->postJson("/api/v1/admin/sugerencias/{$ajena->id}/responder", ['respuesta' => 'Gracias por avisarnos.'])->assertNotFound();
    expect($ajena->fresh()->estado)->toBe('ABIERTA');
});

test('el admin principal ve todos los campus y filtra por campus y tipo', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $sanPedro = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $local = Sugerencia::factory()->create(['tipo' => 'QUEJA']);
    $otra = Sugerencia::factory()->create(['tipo' => 'SUGERENCIA', 'autor_id' => User::factory()->create(['campus_id' => $sanPedro->id])->id]);
    Sanctum::actingAs($principal);

    $this->getJson('/api/v1/admin/sugerencias')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson("/api/v1/admin/sugerencias?campus_id={$sanPedro->id}")->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $otra->id);
    $this->getJson('/api/v1/admin/sugerencias?tipo=QUEJA')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $local->id);
});

test('tomar en revisión y responder cierra el envío y avisa al autor', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $sugerencia = Sugerencia::factory()->create();
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/admin/sugerencias/{$sugerencia->id}/tomar")->assertOk()->assertJsonPath('data.estado', 'EN_REVISION');
    $this->postJson("/api/v1/admin/sugerencias/{$sugerencia->id}/tomar")->assertConflict();

    $this->postJson("/api/v1/admin/sugerencias/{$sugerencia->id}/responder", ['respuesta' => 'corto'])
        ->assertUnprocessable()->assertJsonValidationErrors('respuesta');
    $this->postJson("/api/v1/admin/sugerencias/{$sugerencia->id}/responder", ['respuesta' => 'Ya hablamos con el tutor. Gracias por avisar.'])
        ->assertOk()->assertJsonPath('data.estado', 'CERRADA');
    $this->postJson("/api/v1/admin/sugerencias/{$sugerencia->id}/responder", ['respuesta' => 'Otra respuesta distinta.'])
        ->assertConflict();

    $sugerencia->refresh();
    expect($sugerencia->respuesta)->toBe('Ya hablamos con el tutor. Gracias por avisar.')
        ->and($sugerencia->atendida_por)->toBe($admin->id)
        ->and($sugerencia->atendida_at)->not->toBeNull();
    Notification::assertSentTo($sugerencia->autor, SugerenciaRespondida::class,
        fn ($notificacion, array $canales) => in_array('mail', $canales, true) && in_array('database', $canales, true));
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'SUGERENCIA_RESPONDIDA', 'actor_id' => $admin->id]);
});

test('el estudiante usa el buzón desde la web y el admin lo responde', function () {
    $estudiante = User::factory()->create();

    $this->actingAs($estudiante)->get('/buzon')->assertOk()
        ->assertInertia(fn ($page) => $page->component('estudiante/BuzonView')->has('sugerencias.data', 0));
    $this->actingAs($estudiante)->post('/buzon', datosSugerencia(['tipo' => 'SUGERENCIA', 'categoria' => 'SOBRE_EL_SISTEMA']))
        ->assertRedirect()->assertSessionHasNoErrors();
    $sugerencia = Sugerencia::firstOrFail();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin/buzon')->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/BuzonView')->has('sugerencias.data', 1)
            ->where('sugerencias.data.0.autor.id', $estudiante->id));
    $this->actingAs($admin)->post("/admin/buzon/{$sugerencia->id}/responder", ['respuesta' => 'Lo tomaremos en cuenta. Gracias.'])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($sugerencia->fresh()->estado)->toBe('CERRADA');
    $this->actingAs($estudiante)->get('/admin/buzon')->assertForbidden();
});
