<?php

use App\Models\Dispositivo;
use App\Models\Materia;
use App\Models\Tutoria;
use App\Models\User;
use App\Notifications\TutoriaReservada;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function prepararPush(User $tutor): Tutoria
{
    $materia = Materia::factory()->create();
    $estudiante = User::factory()->create();
    Dispositivo::create(['user_id' => $tutor->id, 'fcm_token' => 'device-token']);
    $tutoria = Tutoria::factory()->create(['tutor_id' => $tutor->id, 'estudiante_id' => $estudiante->id, 'materia_id' => $materia->id]);
    Cache::put('fcm_access_token', 'oauth-token', now()->addMinutes(50));
    config(['services.fcm.project_id' => 'proyecto-prueba', 'services.fcm.credentials' => __FILE__]);

    return $tutoria->load(['materia', 'estudiante']);
}

test('una tutoría reservada se envía a FCM con sus datos como texto', function () {
    Http::fake(['fcm.googleapis.com/*' => Http::response(['name' => 'messages/1'], 200)]);
    $tutor = User::factory()->create();
    $tutor->notify(new TutoriaReservada(prepararPush($tutor)));

    Http::assertSent(fn ($request) => $request['message']['data']['tutoria_id'] !== ''
        && $request['message']['data']['tipo'] === 'tutoria_reservada'
        && $request['message']['notification']['title'] === 'Nueva tutoría reservada');
});

test('FCM no configurado no bloquea la notificación', function () {
    Http::fake();
    $tutor = User::factory()->create();
    $tutoria = prepararPush($tutor);
    config(['services.fcm.project_id' => null, 'services.fcm.credentials' => null]);
    $tutor->notify(new TutoriaReservada($tutoria));
    Http::assertNothingSent();
});

test('un token no registrado se elimina', function () {
    Http::fake(['fcm.googleapis.com/*' => Http::response(['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]], 404)]);
    $tutor = User::factory()->create();
    $tutoria = prepararPush($tutor);
    $tutor->notify(new TutoriaReservada($tutoria));
    $this->assertDatabaseMissing('dispositivos', ['fcm_token' => 'device-token']);

});

test('un error del servidor FCM no se propaga a la reserva', function () {
    Http::fake(['fcm.googleapis.com/*' => Http::response([], 500)]);
    $otra = User::factory()->create();
    $otraTutoria = prepararPush($otra);
    $otra->notify(new TutoriaReservada($otraTutoria));
    $this->assertDatabaseHas('dispositivos', ['fcm_token' => 'device-token']);
});
