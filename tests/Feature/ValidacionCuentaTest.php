<?php

use App\Http\Resources\NotificacionResource;
use App\Mail\CuentaAprobadaMail;
use App\Mail\CuentaRechazadaMail;
use App\Models\Campus;
use App\Models\User;
use App\Services\PushService;
use App\Services\ValidacionCuentaService;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

test('validador aprueba y rechaza cuentas de su campus, guarda historial y envía correos', function () {
    Mail::fake();
    $validador = User::factory()->validador()->create();
    $aprobada = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    $rechazada = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/cuentas/{$aprobada->id}/aprobar")->assertOk();
    $this->postJson("/api/v1/admin/cuentas/{$rechazada->id}/rechazar", [
        'categoria_motivo' => 'DATOS',
        'motivo' => 'Revisá el número de cuenta enviado.',
    ])->assertOk();

    $this->assertDatabaseHas('validaciones_cuenta', ['user_id' => $aprobada->id, 'resultado' => 'APROBADA', 'revisado_por' => $validador->id]);
    $this->assertDatabaseHas('validaciones_cuenta', ['user_id' => $rechazada->id, 'resultado' => 'RECHAZADA', 'categoria_motivo' => 'DATOS']);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CUENTA_APROBADA', 'entidad_id' => $aprobada->id]);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'CUENTA_RECHAZADA', 'entidad_id' => $rechazada->id]);
    expect($aprobada->notifications()->sole()->data['tipo'])->toBe('cuenta_aprobada');
    expect($rechazada->notifications()->sole()->data)->toMatchArray(['tipo' => 'cuenta_rechazada', 'categoria_motivo' => 'DATOS', 'motivo' => 'Revisá el número de cuenta enviado.']);
    Mail::assertSent(CuentaAprobadaMail::class);
    Mail::assertSent(CuentaRechazadaMail::class);
});

test('la validación rechaza otra sede, revisión propia, cuentas administrativas y estados ya revisados', function () {
    $validador = User::factory()->validador()->create();
    $otraSede = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $cuentaAjena = User::factory()->pendiente()->create(['campus_id' => $otraSede->id]);
    $admin = User::factory()->admin()->create(['campus_id' => $validador->campus_id]);
    $admin->forceFill(['estado_cuenta' => 'PENDIENTE'])->save();
    $aprobada = User::factory()->create(['campus_id' => $validador->campus_id]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/cuentas/{$cuentaAjena->id}/aprobar")->assertNotFound();
    $this->postJson("/api/v1/admin/cuentas/{$validador->id}/aprobar")->assertForbidden();
    $this->postJson("/api/v1/admin/cuentas/{$admin->id}/aprobar")->assertForbidden();
    $this->postJson("/api/v1/admin/cuentas/{$aprobada->id}/aprobar")->assertConflict();
});

test('reenviar una cuenta rechazada la devuelve a pendiente', function () {
    $user = User::factory()->rechazada()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/cuenta/reenviar-revision', ['name' => 'Nombre corregido'])
        ->assertOk()->assertJsonPath('usuario.estado_cuenta', 'PENDIENTE');
    $this->assertDatabaseHas('bitacora', ['actor_id' => $user->id, 'tipo_evento' => 'CUENTA_SOLICITADA', 'requiere_atencion' => true]);
});

test('el correo y el push esperan el commit de la revisión', function (string $accion, string $tipo, string $correo) {
    Mail::fake();
    $validador = User::factory()->validador()->create();
    $usuario = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    $pushEnviado = false;
    $push = $this->mock(PushService::class);
    $push->shouldReceive('enviar')->once()->withArgs(function (User $destino, string $titulo, string $mensaje, array $data) use ($usuario, $tipo): bool {
        return $destino->is($usuario) && $data['tipo'] === $tipo;
    })->andReturnUsing(function () use (&$pushEnviado): void {
        $pushEnviado = true;
    });
    Sanctum::actingAs($validador);
    DB::beginTransaction();

    $this->postJson("/api/v1/admin/cuentas/{$usuario->id}/{$accion}", ['categoria_motivo' => 'FOTO', 'motivo' => 'La foto no permite reconocer el rostro.'])->assertOk();

    Mail::assertNothingSent();
    expect($pushEnviado)->toBeFalse();
    $notificacion = $usuario->notifications()->sole();
    expect((new NotificacionResource($notificacion))->resolve()['tipo'])->toBe($tipo);
    DB::commit();
    expect($pushEnviado)->toBeTrue();
    Mail::assertSent($correo, fn ($mail) => $mail->hasTo($usuario->email));
})->with([
    'aprobación' => ['aprobar', 'cuenta_aprobada', CuentaAprobadaMail::class],
    'rechazo' => ['rechazar', 'cuenta_rechazada', CuentaRechazadaMail::class],
]);

test('un fallo SMTP no revierte la revisión ni la campanita', function (string $resultado, string $accion, ?string $categoria, ?string $motivo) {
    Exceptions::fake();
    $error = new RuntimeException('SMTP no disponible');
    $pendiente = Mockery::mock(PendingMail::class);
    $pendiente->shouldReceive('send')->once()->andThrow($error);
    Mail::shouldReceive('to')->once()->andReturn($pendiente);
    $validador = User::factory()->validador()->create();
    $usuario = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/cuentas/{$usuario->id}/{$accion}", ['categoria_motivo' => $categoria, 'motivo' => $motivo])->assertOk();

    $this->assertDatabaseHas('users', ['id' => $usuario->id, 'estado_cuenta' => $resultado]);
    $this->assertDatabaseHas('validaciones_cuenta', ['user_id' => $usuario->id, 'resultado' => $resultado]);
    expect($usuario->notifications()->sole()->data['tipo'])->toBe($resultado === 'APROBADA' ? 'cuenta_aprobada' : 'cuenta_rechazada');
    Exceptions::assertReported(fn (RuntimeException $e): bool => $e === $error);
})->with([
    'aprobar' => ['APROBADA', 'aprobar', null, null],
    'rechazar' => ['RECHAZADA', 'rechazar', 'FOTO', 'La foto no permite reconocer el rostro.'],
]);

test('una revisión revertida no envía correo ni push ni guarda campanita', function () {
    Mail::fake();
    $this->mock(PushService::class)->shouldNotReceive('enviar');
    $validador = User::factory()->validador()->create();
    $usuario = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    DB::beginTransaction();

    app(ValidacionCuentaService::class)->revisar($validador, $usuario, 'APROBADA');
    DB::rollBack();

    $this->assertDatabaseHas('users', ['id' => $usuario->id, 'estado_cuenta' => 'PENDIENTE']);
    $this->assertDatabaseMissing('validaciones_cuenta', ['user_id' => $usuario->id]);
    expect($usuario->notifications()->count())->toBe(0);
    Mail::assertNothingSent();
});
