<?php

use App\Mail\CuentaAprobadaMail;
use App\Mail\CuentaRechazadaMail;
use App\Models\Campus;
use App\Models\User;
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
