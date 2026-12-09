<?php

use App\Mail\CuentaAprobadaMail;
use App\Models\Bitacora;
use App\Models\User;
use App\Notifications\CuentaRevisada;
use App\Services\BitacoraService;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Mail\PendingMail;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

// Simula que el servidor de correo rechaza el envío directo.
function correoCaido(): RuntimeException
{
    $error = new RuntimeException('SMTP no disponible');
    $pendiente = Mockery::mock(PendingMail::class);
    $pendiente->shouldReceive('send')->andThrow($error);
    Mail::shouldReceive('to')->andReturn($pendiente);

    return $error;
}

test('el registro responde 503 y borra el código si el correo falla', function () {
    Exceptions::fake();
    $error = correoCaido();

    $this->postJson('/api/v1/auth/registro/enviar-codigo', ['correo' => 'nuevo@unicah.edu'])
        ->assertStatus(503)
        ->assertJson(['codigo' => 'CORREO_NO_ENVIADO', 'message' => 'No se pudo enviar el correo. Intente de nuevo en unos minutos.']);

    $this->assertDatabaseMissing('codigos_verificacion', ['correo' => 'nuevo@unicah.edu']);
    Exceptions::assertReported(fn (RuntimeException $e): bool => $e === $error);
});

test('recuperar contraseña responde 503 si el correo falla', function () {
    Exceptions::fake();
    User::factory()->create(['email' => 'existe@unicah.edu']);
    correoCaido();

    $this->postJson('/api/v1/auth/recuperar/enviar-codigo', ['correo' => 'existe@unicah.edu'])
        ->assertStatus(503)->assertJsonPath('codigo', 'CORREO_NO_ENVIADO');
    $this->assertDatabaseMissing('codigos_verificacion', ['correo' => 'existe@unicah.edu']);
});

test('revalidar el correo responde 503 si el correo falla', function () {
    Exceptions::fake();
    $usuario = User::factory()->create();
    Sanctum::actingAs($usuario);
    correoCaido();

    $this->postJson('/api/v1/cuenta/correo/enviar-codigo')->assertStatus(503)->assertJsonPath('codigo', 'CORREO_NO_ENVIADO');
    $this->assertDatabaseMissing('codigos_verificacion', ['correo' => $usuario->email]);
});

test('en la web el fallo del correo aparece como error del formulario', function () {
    Exceptions::fake();
    correoCaido();

    $this->from('/registro')->post('/registro/enviar-codigo', ['correo' => 'nuevo@unicah.edu'])
        ->assertRedirect('/registro')
        ->assertSessionHasErrors(['correo' => 'No se pudo enviar el correo. Intente de nuevo en unos minutos.']);
});

test('aprobar con el correo caído guarda la aprobación, avisa al admin y deja bitácora', function () {
    Exceptions::fake();
    correoCaido();
    $validador = User::factory()->validador()->create();
    $usuario = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/cuentas/{$usuario->id}/aprobar")
        ->assertOk()
        ->assertJsonPath('aviso', 'La cuenta se aprobó, pero no se pudo enviar el correo.');

    expect($usuario->refresh()->estado_cuenta)->toBe('APROBADA');
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CORREO_FALLIDO', 'entidad' => 'users', 'entidad_id' => $usuario->id, 'requiere_atencion' => true]);
    expect(Bitacora::where('tipo_evento', 'CORREO_FALLIDO')->value('detalle'))->toContain($usuario->email)->toContain('SMTP no disponible');
});

test('en la web aprobar con el correo caído manda el aviso por flash', function () {
    Exceptions::fake();
    correoCaido();
    $validador = User::factory()->validador()->create();
    $usuario = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);

    $this->actingAs($validador)->from('/admin/cuentas')->post("/admin/cuentas/{$usuario->id}/aprobar")
        ->assertRedirect('/admin/cuentas')
        ->assertSessionHas('aviso', 'La cuenta se aprobó, pero no se pudo enviar el correo.');
    expect($usuario->refresh()->estado_cuenta)->toBe('APROBADA');
});

test('sin fallo no hay aviso', function () {
    Mail::fake();
    $validador = User::factory()->validador()->create();
    $usuario = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/cuentas/{$usuario->id}/aprobar")->assertOk()->assertJsonMissingPath('aviso');
    $this->assertDatabaseMissing('bitacora', ['tipo_evento' => 'CORREO_FALLIDO']);
});

test('un correo encolado que agota sus intentos deja un evento en la bitácora', function () {
    $usuario = User::factory()->create();
    $mailable = (new CuentaAprobadaMail($usuario))->to($usuario->email);

    app(BitacoraService::class)->registrarFalloDeCola(new SendQueuedMailable($mailable), new RuntimeException('Conexión rechazada'));

    $evento = Bitacora::where('tipo_evento', 'CORREO_FALLIDO')->sole();
    expect($evento->entidad_id)->toBe($usuario->id)
        ->and($evento->detalle)->toContain('Conexión rechazada')
        ->and($evento->requiere_atencion)->toBeTrue();
});

test('el listener de la cola registra el fallo de una notificación por correo', function () {
    $usuario = User::factory()->create();
    $comando = new SendQueuedNotifications($usuario, new CuentaRevisada('APROBADA', null, null), ['mail']);
    $trabajo = Mockery::mock(Job::class);
    $trabajo->shouldReceive('payload')->andReturn(['data' => ['command' => serialize($comando)]]);

    event(new JobFailed('database', $trabajo, new RuntimeException('Sin conexión')));

    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CORREO_FALLIDO', 'entidad_id' => $usuario->id]);
});
