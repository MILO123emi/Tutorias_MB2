<?php

use App\Models\CodigoVerificacion;
use App\Models\Parametro;
use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Parametro::query()->updateOrCreate(['clave' => 'horas_para_confirmar'], ['valor' => '24']);
    Parametro::query()->updateOrCreate(['clave' => 'horas_para_sin_confirmar'], ['valor' => '48']);
    Cache::flush();
});

test('las banderas de plazo siguen las mismas ventanas que el servicio', function (string $momento, bool $confirmar, bool $reportar) {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(9, 0));
    $tutoria = Tutoria::factory()->create(['fecha' => '2026-11-30', 'hora_inicio' => 10]);
    $this->travelTo(Carbon::parse($momento));

    $this->actingAs($tutoria->estudiante)->get('/estudiante/mis-tutorias')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tutorias.data.0.puede_confirmar_asistencia', $confirmar)
            ->where('tutorias.data.0.puede_reportar_inasistencia', $reportar));
})->with([
    'antes de empezar' => ['2026-11-30 09:30:00', false, false],
    'dentro de ambos plazos' => ['2026-11-30 10:15:00', true, true],
    'vencido el de confirmar' => ['2026-12-01 12:00:00', false, true],
    'vencidos los dos' => ['2026-12-02 12:00:00', false, false],
]);

test('el servidor manda el mensaje del plazo vencido en la clave tutoria', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(9, 0));
    $tutoria = Tutoria::factory()->create(['fecha' => '2026-11-30', 'hora_inicio' => 10]);
    PerfilTutor::factory()->aprobado()->for($tutoria->tutor)->create();
    $this->travelTo(now()->setDate(2026, 12, 3)->setTime(12, 0));

    $this->actingAs($tutoria->estudiante)->post("/tutorias/{$tutoria->id}/asistencia", ['puntuacion' => 5])
        ->assertSessionHasErrors(['tutoria' => 'Ya pasó el plazo para confirmar la asistencia.']);
    expect($tutoria->fresh()->estado)->toBe('CONFIRMADA');
});

test('quitar un bloque deja sus reservas y la pantalla recibe cuántas hay', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(8, 0)); // lunes
    $tutor = User::factory()->create();
    PerfilTutor::factory()->aprobado()->for($tutor)->create();
    $tutor->disponibilidad()->create(['dia_semana' => 1, 'hora_inicio' => 10, 'modalidad' => 'VIRTUAL']);
    $activa = Tutoria::factory()->create(['tutor_id' => $tutor->id, 'fecha' => '2026-12-07', 'hora_inicio' => 10]);
    Tutoria::factory()->create(['tutor_id' => $tutor->id, 'fecha' => '2026-12-14', 'hora_inicio' => 10]);
    Tutoria::factory()->estado('CANCELADA_ESTUDIANTE')->create(['tutor_id' => $tutor->id, 'fecha' => '2026-12-21', 'hora_inicio' => 10]);
    Tutoria::factory()->create(['tutor_id' => $tutor->id, 'fecha' => '2026-11-23', 'hora_inicio' => 10]);

    $this->actingAs($tutor)->get('/tutor/horarios')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('tutor/HorariosView')->where('reservas', ['1:10' => 2]));

    $this->put('/tutor/horarios', ['bloques' => []])->assertRedirect();
    $this->assertDatabaseMissing('disponibilidad', ['tutor_id' => $tutor->id]);
    expect($activa->fresh()->estado)->toBe('CONFIRMADA');
});

test('la pantalla del código calcula la espera desde el último envío', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(8, 0));
    CodigoVerificacion::create([
        'correo' => 'nuevo@unicah.edu',
        'tipo' => 'VERIFICAR_CORREO',
        'codigo_hash' => Hash::make('123456'),
        'intentos' => 0,
        'expira_at' => now()->addMinutes(15),
        'ultimo_envio_at' => now()->subSeconds(45),
    ]);

    $pagina = fn () => $this->withSession(['registro_correo' => 'nuevo@unicah.edu'])->get('/registro/codigo');

    $pagina()->assertInertia(fn (Assert $page) => $page->where('reenviarEnSegundos', 15));

    $this->travel(5)->minutes();
    $pagina()->assertInertia(fn (Assert $page) => $page->where('reenviarEnSegundos', 0));
});

test('el teléfono del perfil acepta el guion y deja solo los dígitos', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['telefono' => '9988-7766'])
        ->assertSessionHasNoErrors();
    expect($user->fresh()->telefono)->toBe('99887766');

    $this->actingAs($user)->patch(route('profile.update'), ['telefono' => '998877665'])
        ->assertSessionHasErrors(['telefono' => 'El teléfono debe tener 8 dígitos (ej: 9988-7766).']);
    expect($user->fresh()->telefono)->toBe('99887766');
});

test('los mensajes de Fortify y de ajustes salen en español', function () {
    expect(__('Profile updated.'))->toBe('Perfil actualizado.')
        ->and(__('Password updated.'))->toBe('Contraseña actualizada.')
        ->and(__('The provided password was incorrect.'))->toBe('La contraseña es incorrecta.');

    $user = User::factory()->create();
    $this->actingAs($user)->post('/user/confirm-password', ['password' => 'incorrecta'])
        ->assertSessionHasErrors(['password' => 'La contraseña es incorrecta.']);
});
