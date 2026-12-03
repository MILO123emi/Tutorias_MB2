<?php

use App\Models\Citacion;
use App\Models\User;
use App\Notifications\CitacionRecibida;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

test('una citación llega a la campanita y por correo', function () {
    $canales = [];
    Event::listen(NotificationSent::class, function (NotificationSent $evento) use (&$canales) {
        $canales[] = $evento->channel;
    });
    $admin = User::factory()->admin()->create();
    $estudiante = User::factory()->create();
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/admin/citaciones', [
        'user_id' => $estudiante->id,
        'mensaje' => 'Preséntese en Bienestar Estudiantil, por favor.',
        'fecha_cita' => now()->addDay()->toDateString(),
    ])->assertCreated();

    expect($canales)->toContain('database')->toContain('mail');
    expect($estudiante->notifications()->count())->toBe(1)
        ->and($estudiante->notifications()->first()->type)->toBe(CitacionRecibida::class);
});

test('el correo del aviso lleva el título, el mensaje y el enlace', function () {
    $estudiante = User::factory()->create(['name' => 'Ana Prueba']);
    $citacion = Citacion::factory()->create(['user_id' => $estudiante->id, 'mensaje' => 'Pase a Bienestar el lunes.']);

    $html = (new CitacionRecibida($citacion))->toMail($estudiante)->render();

    expect((string) $html)->toContain('Tiene una citación')
        ->toContain('Ana Prueba')
        ->toContain('Pase a Bienestar el lunes.')
        ->toContain(url('/avisos'));
});

test('la página de avisos muestra las citaciones y marca las notificaciones como leídas', function () {
    $estudiante = User::factory()->create();
    $citacion = Citacion::factory()->create(['user_id' => $estudiante->id]);
    $estudiante->notify(new CitacionRecibida($citacion));
    expect($estudiante->unreadNotifications()->count())->toBe(1);

    $this->actingAs($estudiante)->get('/avisos')->assertOk()
        ->assertInertia(fn ($page) => $page->component('estudiante/AvisosView')
            ->has('citaciones', 1)
            ->has('notificaciones.data', 1)
            ->where('notificaciones.data.0.leida', false));

    expect($estudiante->unreadNotifications()->count())->toBe(0);

    $this->actingAs($estudiante)->post("/avisos/citaciones/{$citacion->id}/enterado")->assertRedirect();
    expect($citacion->fresh()->enterado_at)->not->toBeNull();
});

test('nadie marca como enterada la citación de otra persona desde la web', function () {
    $citacion = Citacion::factory()->create();

    $this->actingAs(User::factory()->create())->post("/avisos/citaciones/{$citacion->id}/enterado")->assertNotFound();
    expect($citacion->fresh()->enterado_at)->toBeNull();
});
