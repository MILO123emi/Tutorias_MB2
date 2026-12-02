<?php

use App\Mail\CuentaAprobadaMail;
use App\Mail\CuentaRechazadaMail;
use App\Models\Campus;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('el validador puede consultar las fotos en la web', function () {
    $this->actingAs(User::factory()->validador()->create())->get('/admin/fotos')->assertOk();
});

test('el validador solo ve estudiantes pendientes de su campus en la bandeja', function () {
    $validador = User::factory()->validador()->create();
    $pendiente = User::factory()->pendiente()->create();
    User::factory()->create();
    User::factory()->admin()->create(['estado_cuenta' => 'PENDIENTE']);
    User::factory()->observador()->create(['estado_cuenta' => 'PENDIENTE']);
    User::factory()->pendiente()->create(['campus_id' => Campus::whereKeyNot($validador->campus_id)->value('id')]);

    $this->actingAs($validador)->get('/admin/cuentas?estado=APROBADA')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/CuentasView')->where('estado', 'PENDIENTE')
            ->has('cuentas.data', 1)->where('cuentas.data.0.id', $pendiente->id));

    foreach (['', '/postulaciones', '/bitacora', '/no-realizadas', '/validadores', '/administradores'] as $ruta) {
        $this->get('/admin'.$ruta)->assertForbidden();
    }
});

test('validador revisa cuentas de su campus y recibe errores de revisión', function () {
    Mail::fake();
    $validador = User::factory()->validador()->create();
    $aprobar = User::factory()->pendiente()->create();
    $rechazar = User::factory()->pendiente()->create();
    $ajena = User::factory()->pendiente()->create(['campus_id' => Campus::whereKeyNot($validador->campus_id)->value('id')]);
    $this->actingAs($validador)->from('/admin/cuentas');

    $this->post("/admin/cuentas/{$aprobar->id}/aprobar")->assertRedirect()->assertSessionHasNoErrors();
    $this->post("/admin/cuentas/{$rechazar->id}/rechazar", ['categoria_motivo' => 'FOTO', 'motivo' => 'Subí una foto más clara.'])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($aprobar->refresh()->estado_cuenta)->toBe('APROBADA');
    expect($rechazar->refresh()->estado_cuenta)->toBe('RECHAZADA');
    Mail::assertSent(CuentaAprobadaMail::class, fn ($mail) => $mail->hasTo($aprobar->email));
    Mail::assertSent(CuentaRechazadaMail::class, fn ($mail) => $mail->hasTo($rechazar->email));

    foreach ([$ajena, $validador, $aprobar] as $cuenta) {
        $this->post("/admin/cuentas/{$cuenta->id}/aprobar")->assertRedirect('/admin/cuentas')->assertSessionHasErrors('general');
    }
    expect($ajena->refresh()->estado_cuenta)->toBe('PENDIENTE');
    Mail::assertSentCount(2);
});
