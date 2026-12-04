<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\PerfilTutor;
use App\Models\SolicitudEdicionPerfil;
use App\Models\SolicitudFoto;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

/**
 * Un principal de San Isidro y un juego de datos en dos campus:
 * cada lista tiene un elemento propio y uno del otro campus.
 *
 * @return array<string, mixed>
 */
function escenarioPrincipal(): array
{
    $propio = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $ajeno = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => $propio->id]);

    $datos = ['principal' => $principal, 'propio' => $propio, 'ajeno' => $ajeno];
    foreach (['propio' => $propio, 'ajeno' => $ajeno] as $clave => $campus) {
        $estudiante = User::factory()->create(['campus_id' => $campus->id]);
        $datos["cuenta_$clave"] = User::factory()->pendiente()->create(['campus_id' => $campus->id]);
        $datos["perfil_$clave"] = PerfilTutor::factory()->create(['user_id' => User::factory()->create(['campus_id' => $campus->id])->id]);
        $datos["foto_$clave"] = SolicitudFoto::factory()->create(['user_id' => $estudiante->id]);
        $datos["edicion_$clave"] = SolicitudEdicionPerfil::create([
            'user_id' => $estudiante->id, 'campus_id' => $campus->id, 'motivo' => 'Cambio de nombre',
            'cambios' => ['name' => ['antes' => 'A', 'despues' => 'B']],
        ]);
        $tutoria = Tutoria::factory()->create(['estudiante_id' => $estudiante->id]);
        $datos["no_realizada_$clave"] = TutoriaNoRealizada::create(['tutoria_id' => $tutoria->id, 'tipo' => 'SIN_CONFIRMAR']);
        $datos["bitacora_$clave"] = Bitacora::create(['actor_id' => $estudiante->id, 'tipo_evento' => "EVENTO_$clave", 'detalle' => 'Detalle']);
        $datos["sugerencia_$clave"] = Sugerencia::factory()->create(['autor_id' => $estudiante->id]);
        $datos["validador_$clave"] = User::factory()->validador()->create(['campus_id' => $campus->id]);
    }

    return $datos;
}

dataset('listas_del_campus', [
    'cuentas' => ['admin/cuentas', 'cuenta'],
    'postulaciones' => ['admin/postulaciones', 'perfil'],
    'fotos' => ['admin/fotos', 'foto'],
    'ediciones de perfil' => ['admin/ediciones-perfil', 'edicion'],
    'no realizadas' => ['admin/no-realizadas', 'no_realizada'],
    'bitácora' => ['admin/bitacora', 'bitacora'],
    'sugerencias' => ['admin/sugerencias', 'sugerencia'],
    'validadores' => ['admin/validadores', 'validador'],
]);

test('el principal ve solo su campus en cada lista y no importa el campus_id que mande', function (string $ruta, string $clave) {
    $e = escenarioPrincipal();
    Sanctum::actingAs($e['principal']);

    foreach (['', '?campus_id='.$e['ajeno']->id, '?campus_id=todos'] as $consulta) {
        $respuesta = $this->getJson("/api/v1/{$ruta}{$consulta}");
        if ($consulta === '?campus_id=todos') {
            // 'todos' no es un número: el API puede rechazarlo, pero nunca debe abrir otros campus.
            if ($respuesta->status() !== 200) {
                continue;
            }
        }
        $respuesta->assertOk();
        $ids = collect($respuesta->json('data'))->pluck('id')->all();
        expect($ids)->toContain($e["{$clave}_propio"]->id)
            ->and($ids)->not->toContain($e["{$clave}_ajeno"]->id);
    }
})->with('listas_del_campus');

test('el resumen del API cuenta solo el campus del principal', function () {
    $e = escenarioPrincipal();
    Sanctum::actingAs($e['principal']);

    $contadores = $this->getJson('/api/v1/admin/resumen?campus_id='.$e['ajeno']->id)->assertOk()->json('data.contadores');

    expect($contadores['cuentas_pendientes'])->toBe(1)
        ->and($contadores['postulaciones_pendientes'])->toBe(1)
        ->and($contadores['fotos_pendientes'])->toBe(1)
        ->and($contadores['sugerencias_sin_responder'])->toBe(1);
});

test('el principal no puede atender nada de otro campus', function () {
    $e = escenarioPrincipal();
    Sanctum::actingAs($e['principal']);

    $this->postJson("/api/v1/admin/cuentas/{$e['cuenta_ajeno']->id}/aprobar")->assertNotFound();
    $this->postJson("/api/v1/admin/postulaciones/{$e['perfil_ajeno']->id}/aprobar")->assertNotFound();
    $this->postJson("/api/v1/admin/fotos/{$e['foto_ajeno']->id}/aprobar")->assertNotFound();
    $this->postJson("/api/v1/admin/ediciones-perfil/{$e['edicion_ajeno']->id}/aprobar")->assertNotFound();
    $this->postJson("/api/v1/admin/ediciones-perfil/{$e['edicion_ajeno']->id}/rechazar", ['motivo' => 'No corresponde'])->assertNotFound();
    $this->postJson("/api/v1/admin/sugerencias/{$e['sugerencia_ajeno']->id}/tomar")->assertNotFound();
    $this->deleteJson("/api/v1/admin/validadores/{$e['validador_ajeno']->id}")->assertNotFound();
    $this->post("/admin/no-realizadas/{$e['no_realizada_ajeno']->id}/revisar")->assertNotFound();

    // Lo del campus propio sí se puede atender.
    $this->postJson("/api/v1/admin/cuentas/{$e['cuenta_propio']->id}/aprobar")->assertOk();
});

test('el principal no puede citar a alguien de otro campus', function () {
    $e = escenarioPrincipal();
    Sanctum::actingAs($e['principal']);

    $this->postJson('/api/v1/admin/citaciones', [
        'user_id' => $e['cuenta_ajeno']->id, 'mensaje' => 'Preséntese en Bienestar Estudiantil mañana.',
    ])->assertNotFound();
});

test('lo global del principal sigue abierto a todos los campus', function () {
    $e = escenarioPrincipal();
    $adminAjeno = User::factory()->admin()->create(['campus_id' => $e['ajeno']->id]);
    Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => $e['ajeno']->id])->id]);
    Sanctum::actingAs($e['principal']);

    $ids = collect($this->getJson('/api/v1/admin/admins')->assertOk()->json('data'))->pluck('id')->all();
    expect($ids)->toContain($adminAjeno->id);

    $this->getJson('/api/v1/admin/campus')->assertOk();
    $this->postJson('/api/v1/admin/admins', [
        'name' => 'Admin Nuevo', 'email' => 'admin.nuevo@unicah.edu', 'rol' => 'ADMIN', 'password' => 'Clave-segura-123', 'password_confirmation' => 'Clave-segura-123',
        'campus_id' => $e['ajeno']->id,
    ])->assertCreated();
    expect(User::where('email', 'admin.nuevo@unicah.edu')->value('campus_id'))->toBe($e['ajeno']->id);

    $this->deleteJson("/api/v1/admin/admins/{$adminAjeno->id}")->assertOk();
    $this->postJson("/api/v1/admin/admins/{$adminAjeno->id}/activar")->assertOk();
});

test('Programa sigue mostrando todos los campus', function () {
    $e = escenarioPrincipal();
    Tutoria::factory()->create(['estudiante_id' => User::factory()->create(['campus_id' => $e['ajeno']->id])->id]);

    $this->actingAs($e['principal'])->get('/admin/programa')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ProgramaView')
            ->where('programa.estados', fn ($estados) => collect($estados)->sum('total') >= 3));
});

dataset('paginas_del_campus', [
    'cuentas' => '/admin/cuentas',
    'no realizadas' => '/admin/no-realizadas',
    'buzón' => '/admin/buzon',
]);

test('las páginas web del principal no traen selector de campus ni abren otros campus', function (string $url) {
    $e = escenarioPrincipal();

    $this->actingAs($e['principal'])->get($url.'?campus_id='.$e['ajeno']->id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->missing('campusId')->missing('campus'));
})->with('paginas_del_campus');

test('Ediciones de perfil no trae selector de campus, solo los nombres para mostrar un cambio de campus', function () {
    $e = escenarioPrincipal();

    $this->actingAs($e['principal'])->get('/admin/ediciones-perfil?campus_id='.$e['ajeno']->id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->missing('campusId')->has('campus'));
});

test('en la web el principal tampoco ve datos de otro campus', function () {
    $e = escenarioPrincipal();
    $this->actingAs($e['principal']);

    $this->get('/admin/cuentas?campus_id='.$e['ajeno']->id)
        ->assertInertia(fn (Assert $page) => $page->has('cuentas.data', 1)->where('cuentas.data.0.id', $e['cuenta_propio']->id));
    $this->get('/admin/ediciones-perfil?campus_id='.$e['ajeno']->id)
        ->assertInertia(fn (Assert $page) => $page->has('solicitudes.data', 1)->where('solicitudes.data.0.id', $e['edicion_propio']->id));
    $this->get('/admin/no-realizadas?campus_id=todos')
        ->assertInertia(fn (Assert $page) => $page->where('resumen.total', 1));
    $this->get('/admin/buzon?campus_id='.$e['ajeno']->id)
        ->assertInertia(fn (Assert $page) => $page->has('sugerencias.data', 1)->where('sugerencias.data.0.id', $e['sugerencia_propio']->id));
});

test('un admin de campus sigue sin poder mandar campus_id', function () {
    $e = escenarioPrincipal();
    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $e['propio']->id]));

    $this->getJson('/api/v1/admin/no-realizadas?campus_id='.$e['ajeno']->id)->assertUnprocessable();
});
