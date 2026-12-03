<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\PerfilTutor;
use App\Models\SolicitudFoto;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('admin de campus no ve postulaciones, fotos, no realizadas ni bitácora de otra sede', function () {
    $local = User::factory()->admin()->create();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $postulante = User::factory()->create(['campus_id' => $otroCampus->id]);
    $perfil = PerfilTutor::factory()->create(['user_id' => $postulante->id]);
    $dueño = User::factory()->create(['campus_id' => $otroCampus->id]);
    $foto = SolicitudFoto::factory()->create(['user_id' => $dueño->id]);
    $tutoria = Tutoria::factory()->create(['estudiante_id' => $dueño->id]);
    $noRealizada = TutoriaNoRealizada::create(['tutoria_id' => $tutoria->id, 'tipo' => 'SIN_CONFIRMAR']);
    Bitacora::create(['actor_id' => $dueño->id, 'tipo_evento' => 'EVENTO_OTRO_CAMPUS', 'detalle' => 'Privado']);
    Sanctum::actingAs($local);

    $this->getJson('/api/v1/admin/postulaciones')->assertOk()->assertJsonMissing(['id' => $perfil->id]);
    $this->getJson('/api/v1/admin/fotos')->assertOk()->assertJsonMissing(['id' => $foto->id]);
    $this->getJson('/api/v1/admin/no-realizadas')->assertOk()->assertJsonMissing(['id' => $noRealizada->id]);
    $this->getJson('/api/v1/admin/bitacora')->assertOk()->assertJsonMissing(['tipo_evento' => 'EVENTO_OTRO_CAMPUS']);
});

test('admin principal ve todas las sedes y puede filtrar la bandeja de cuentas por campus', function () {
    $principal = User::factory()->adminPrincipal()->create();
    $sanIsidro = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $sanPedro = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $cuentaA = User::factory()->pendiente()->create(['campus_id' => $sanIsidro->id]);
    $cuentaB = User::factory()->pendiente()->create(['campus_id' => $sanPedro->id]);
    Sanctum::actingAs($principal);

    $this->getJson('/api/v1/admin/cuentas')->assertOk()->assertJsonFragment(['id' => $cuentaA->id])->assertJsonFragment(['id' => $cuentaB->id]);
    $filtradas = $this->getJson("/api/v1/admin/cuentas?campus_id={$sanPedro->id}")->assertOk()->json('data');
    $ids = collect($filtradas)->pluck('id')->all();
    expect($ids)->toBe([$cuentaB->id]);
    expect($ids)->not->toContain($cuentaA->id);
});

test('admin de campus no puede marcar como revisada una no realizada de otra sede', function () {
    $local = User::factory()->admin()->create();
    $otroCampus = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $dueño = User::factory()->create(['campus_id' => $otroCampus->id]);
    $tutoria = Tutoria::factory()->create(['estudiante_id' => $dueño->id]);
    $noRealizada = TutoriaNoRealizada::create(['tutoria_id' => $tutoria->id, 'tipo' => 'SIN_CONFIRMAR']);

    $this->actingAs($local)->post("/admin/no-realizadas/{$noRealizada->id}/revisar")->assertNotFound();

    expect($noRealizada->fresh()->revisado_at)->toBeNull();
});
