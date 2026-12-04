<?php

use App\Mail\EdicionPerfilRevisadaMail;
use App\Models\Campus;
use App\Models\SolicitudEdicionPerfil;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

/** Una solicitud pendiente de cambio de nombre, de un estudiante del campus indicado. */
function solicitudDeNombre(Campus $campus, string $nombre = 'Nombre corregido'): SolicitudEdicionPerfil
{
    $estudiante = User::factory()->create(['campus_id' => $campus->id]);

    return SolicitudEdicionPerfil::create([
        'user_id' => $estudiante->id,
        'campus_id' => $campus->id,
        'motivo' => 'Mi nombre está mal escrito.',
        'cambios' => ['name' => ['antes' => $estudiante->name, 'despues' => $nombre]],
    ]);
}

function campusDe(string $nombre): Campus
{
    return Campus::where('nombre', $nombre)->firstOrFail();
}

test('el validador lista las ediciones de perfil de su campus y no las de otro', function () {
    $propio = campusDe('San Isidro');
    $ajeno = campusDe('San Pedro y San Pablo');
    $mia = solicitudDeNombre($propio);
    $otra = solicitudDeNombre($ajeno);
    Sanctum::actingAs(User::factory()->validador()->create(['campus_id' => $propio->id]));

    $ids = collect($this->getJson('/api/v1/admin/ediciones-perfil')->assertOk()->json('data'))->pluck('id')->all();

    expect($ids)->toBe([$mia->id])->not->toContain($otra->id);
});

test('el validador aprueba una edición de su campus por el API y cambia el nombre', function () {
    Mail::fake();
    $propio = campusDe('San Isidro');
    $solicitud = solicitudDeNombre($propio, 'Ana María Pérez');
    $validador = User::factory()->validador()->create(['campus_id' => $propio->id]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitud->id}/aprobar")->assertOk();

    expect($solicitud->fresh()->estado)->toBe('APROBADA')
        ->and($solicitud->fresh()->revisado_por)->toBe($validador->id)
        ->and($solicitud->user->fresh()->name)->toBe('Ana María Pérez');
    $this->assertDatabaseHas('bitacora', ['actor_id' => $validador->id, 'tipo_evento' => 'EDICION_PERFIL_APROBADA', 'entidad_id' => $solicitud->id]);
    Mail::assertQueued(EdicionPerfilRevisadaMail::class);
});

test('el validador rechaza una edición de su campus por el API con motivo', function () {
    Mail::fake();
    $propio = campusDe('San Isidro');
    $solicitud = solicitudDeNombre($propio);
    $validador = User::factory()->validador()->create(['campus_id' => $propio->id]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitud->id}/rechazar", ['motivo' => 'El nombre no coincide con su carné.'])->assertOk();

    expect($solicitud->fresh()->estado)->toBe('RECHAZADA')->and($solicitud->fresh()->revisado_por)->toBe($validador->id);
    $this->assertDatabaseHas('bitacora', ['actor_id' => $validador->id, 'tipo_evento' => 'EDICION_PERFIL_RECHAZADA', 'entidad_id' => $solicitud->id]);
});

test('el validador recibe 404 al revisar una edición de otro campus', function () {
    $propio = campusDe('San Isidro');
    $ajena = solicitudDeNombre(campusDe('San Pedro y San Pablo'));
    Sanctum::actingAs(User::factory()->validador()->create(['campus_id' => $propio->id]));

    $this->postJson("/api/v1/admin/ediciones-perfil/{$ajena->id}/aprobar")->assertNotFound();
    $this->postJson("/api/v1/admin/ediciones-perfil/{$ajena->id}/rechazar", ['motivo' => 'No corresponde a su campus.'])->assertNotFound();

    expect($ajena->fresh()->estado)->toBe('PENDIENTE');
});

test('el validador trabaja las ediciones de perfil desde la web', function () {
    Mail::fake();
    $propio = campusDe('San Isidro');
    $mia = solicitudDeNombre($propio, 'Nombre web');
    $otra = solicitudDeNombre(campusDe('San Pedro y San Pablo'));
    $validador = User::factory()->validador()->create(['campus_id' => $propio->id]);

    $this->actingAs($validador)->get('/admin/ediciones-perfil')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/EdicionesPerfilView')
            ->has('solicitudes.data', 1)->where('solicitudes.data.0.id', $mia->id));

    $this->post("/admin/ediciones-perfil/{$otra->id}/aprobar")->assertNotFound();
    $this->post("/admin/ediciones-perfil/{$mia->id}/aprobar")->assertRedirect()->assertSessionHas('ok');
    expect($mia->fresh()->estado)->toBe('APROBADA');

    $segunda = solicitudDeNombre($propio);
    $this->post("/admin/ediciones-perfil/{$segunda->id}/rechazar", ['motivo' => 'El nombre no coincide con su carné.'])
        ->assertRedirect()->assertSessionHas('ok');
    expect($segunda->fresh()->estado)->toBe('RECHAZADA');
});

test('el admin de campus y el principal siguen revisando ediciones de su campus', function () {
    Mail::fake();
    $propio = campusDe('San Isidro');
    $porAdmin = solicitudDeNombre($propio);
    $porPrincipal = solicitudDeNombre($propio);

    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $propio->id]));
    $this->getJson('/api/v1/admin/ediciones-perfil')->assertOk()->assertJsonCount(2, 'data');
    $this->postJson("/api/v1/admin/ediciones-perfil/{$porAdmin->id}/aprobar")->assertOk();

    Sanctum::actingAs(User::factory()->adminPrincipal()->create(['campus_id' => $propio->id]));
    $this->postJson("/api/v1/admin/ediciones-perfil/{$porPrincipal->id}/aprobar")->assertOk();
});

test('un estudiante o un validador inactivo no revisan ediciones de perfil', function () {
    $propio = campusDe('San Isidro');
    $solicitud = solicitudDeNombre($propio);

    foreach ([User::factory()->estudiante()->create(['campus_id' => $propio->id]), User::factory()->validador()->suspendido()->create(['campus_id' => $propio->id])] as $usuario) {
        Sanctum::actingAs($usuario);
        $this->getJson('/api/v1/admin/ediciones-perfil')->assertForbidden();
        $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitud->id}/aprobar")->assertForbidden();
        $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitud->id}/rechazar", ['motivo' => 'Sin permiso para revisar.'])->assertForbidden();
    }
    $this->actingAs(User::factory()->estudiante()->create(['campus_id' => $propio->id]))->get('/admin/ediciones-perfil')->assertForbidden();

    expect($solicitud->fresh()->estado)->toBe('PENDIENTE');
});

test('el validador no revisa su propia solicitud', function () {
    $propio = campusDe('San Isidro');
    $validador = User::factory()->validador()->create(['campus_id' => $propio->id]);
    $solicitud = SolicitudEdicionPerfil::create([
        'user_id' => $validador->id, 'campus_id' => $propio->id, 'motivo' => 'Quiero corregir mi nombre.',
        'cambios' => ['name' => ['antes' => $validador->name, 'despues' => 'Otro nombre']],
    ]);
    Sanctum::actingAs($validador);

    $this->postJson("/api/v1/admin/ediciones-perfil/{$solicitud->id}/aprobar")->assertForbidden();
});
