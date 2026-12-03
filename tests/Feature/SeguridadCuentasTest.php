<?php

use App\Mail\CuentaAprobadaMail;
use App\Mail\CuentaRechazadaMail;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('el correo de rechazo escapa la categoría y el motivo', function () {
    $usuario = User::factory()->pendiente()->create();

    $html = (new CuentaRechazadaMail($usuario, 'DATOS', '<a href="https://falso.test">Corregí aquí</a>'))->render();

    expect($html)->not->toContain('<a href="https://falso.test">')
        ->and($html)->toContain('&lt;a href=&quot;https://falso.test&quot;&gt;');
});

test('el correo de aprobación escapa el nombre', function () {
    $usuario = User::factory()->create(['name' => '<b>Ana</b>']);

    $html = (new CuentaAprobadaMail($usuario))->render();

    expect($html)->not->toContain('<b>Ana</b>')
        ->and($html)->toContain('&lt;b&gt;Ana&lt;/b&gt;');
});

test('el correo de rechazo usa la etiqueta de categoría y escapa valores desconocidos', function () {
    $usuario = User::factory()->pendiente()->create();

    foreach ([
        'FOTO' => 'Foto',
        'NUMERO_CUENTA' => 'Número de cuenta',
        'CAMPUS' => 'Campus',
        'DATOS' => 'Datos personales',
        'OTRO' => 'Otro',
        '<b>Categoría</b>' => '&lt;b&gt;Categoría&lt;/b&gt;',
    ] as $codigo => $etiqueta) {
        $html = (new CuentaRechazadaMail($usuario, $codigo, 'Revisá tu solicitud.'))->render();

        expect($html)->toContain($etiqueta.': Revisá tu solicitud.')
            ->not->toContain($codigo.': Revisá tu solicitud.');
    }
});

test('el validador solo recibe cuentas pendientes de estudiantes aunque pida otro estado', function () {
    $validador = User::factory()->validador()->create();
    $pendiente = User::factory()->pendiente()->create(['campus_id' => $validador->campus_id]);
    $aprobada = User::factory()->create(['campus_id' => $validador->campus_id]);
    $admin = User::factory()->admin()->create(['campus_id' => $validador->campus_id]);
    $adminPendiente = User::factory()->admin()->create(['campus_id' => $validador->campus_id]);
    $adminPendiente->forceFill(['estado_cuenta' => 'PENDIENTE'])->save();
    Sanctum::actingAs($validador);

    foreach (['', '?estado=APROBADA', '?estado=RECHAZADA'] as $filtro) {
        $ids = collect($this->getJson('/api/v1/admin/cuentas'.$filtro)->assertOk()->json('data'))->pluck('id');

        expect($ids->all())->toBe([$pendiente->id]);
    }
});

test('el admin de campus sigue filtrando la bandeja por estado', function () {
    $admin = User::factory()->admin()->create();
    $aprobada = User::factory()->create(['campus_id' => $admin->campus_id]);
    Sanctum::actingAs($admin);

    $ids = collect($this->getJson('/api/v1/admin/cuentas?estado=APROBADA')->assertOk()->json('data'))->pluck('id');

    expect($ids)->toContain($aprobada->id);
});
