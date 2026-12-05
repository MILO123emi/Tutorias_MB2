<?php

use App\Models\Campus;
use App\Models\PerfilTutor;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

function crearBecadoContador(int $campusId, bool $tutor = false, array $atributos = []): User
{
    $usuario = User::factory()->create($atributos + ['campus_id' => $campusId]);

    if ($tutor) {
        PerfilTutor::factory()->aprobado()->for($usuario)->create();
    }

    return $usuario;
}

test('el resumen API cuenta estudiantes y tutores aprobados y activos', function () {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    crearBecadoContador($campus->id);
    $postulante = crearBecadoContador($campus->id);
    PerfilTutor::factory()->create(['user_id' => $postulante->id, 'estado' => 'RECHAZADO']);
    crearBecadoContador($campus->id, tutor: true);

    User::factory()->pendiente()->create(['campus_id' => $campus->id]);
    User::factory()->rechazada()->create(['campus_id' => $campus->id]);
    User::factory()->suspendido()->create(['campus_id' => $campus->id]);
    User::factory()->admin()->create(['campus_id' => $campus->id]);
    User::factory()->validador()->create(['campus_id' => $campus->id]);

    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $campus->id]));

    $this->getJson('/api/v1/admin/resumen')->assertOk()
        ->assertJsonPath('data.contadores.estudiantes_registrados', 2)
        ->assertJsonPath('data.contadores.tutores_registrados', 1);
});

test('el resumen API respeta el campus, también para el principal', function () {
    $sanIsidro = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $sanPedro = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    crearBecadoContador($sanIsidro->id);
    crearBecadoContador($sanIsidro->id, tutor: true);
    crearBecadoContador($sanPedro->id);
    crearBecadoContador($sanPedro->id, tutor: true);

    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $sanIsidro->id]));
    $this->getJson('/api/v1/admin/resumen')->assertOk()
        ->assertJsonPath('data.contadores.estudiantes_registrados', 1)
        ->assertJsonPath('data.contadores.tutores_registrados', 1);

    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $sanPedro->id]));
    $this->getJson('/api/v1/admin/resumen')->assertOk()
        ->assertJsonPath('data.contadores.estudiantes_registrados', 1)
        ->assertJsonPath('data.contadores.tutores_registrados', 1);

    // El principal ve su campus; el total del programa está en la pantalla Programa.
    Sanctum::actingAs(User::factory()->adminPrincipal()->create(['campus_id' => $sanIsidro->id]));
    $this->getJson('/api/v1/admin/resumen?campus_id='.$sanPedro->id)->assertOk()
        ->assertJsonPath('data.contadores.estudiantes_registrados', 1)
        ->assertJsonPath('data.contadores.tutores_registrados', 1);
});

test('Resumen web usa el campus propio y Programa suma todos los campus', function () {
    $sanIsidro = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $sanPedro = Campus::where('nombre', 'San Pedro y San Pablo')->firstOrFail();
    crearBecadoContador($sanIsidro->id);
    crearBecadoContador($sanIsidro->id, tutor: true);
    crearBecadoContador($sanPedro->id);
    crearBecadoContador($sanPedro->id, tutor: true);
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => $sanIsidro->id]);

    $this->actingAs($principal)->get('/admin')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ResumenView')
            ->where('contadores.estudiantes_registrados', 1)
            ->where('contadores.tutores_registrados', 1));

    $this->get('/admin/programa')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ProgramaView')
            ->where('comparacion.totales.estudiantes', 2)
            ->where('comparacion.totales.tutores', 2)
            ->where('comparacion.becados_por_campus', function ($filas) use ($sanPedro) {
                $porCampus = collect($filas);

                return $porCampus->sum('estudiantes') === 2
                    && $porCampus->sum('tutores') === 2
                    && $porCampus->contains(fn ($fila) => $fila['id'] === $sanPedro->id
                        && $fila['estudiantes'] === 1 && $fila['tutores'] === 1);
            }));
});

test('el API de Programa comparte los totales globales solo con el principal', function () {
    $sedes = Campus::orderBy('id')->take(2)->get();
    crearBecadoContador($sedes[0]->id);
    crearBecadoContador($sedes[1]->id, tutor: true);
    Sanctum::actingAs(User::factory()->adminPrincipal()->create(['campus_id' => $sedes[0]->id]));

    $this->getJson('/api/v1/admin/programa')->assertOk()
        ->assertJsonPath('data.totales.estudiantes', 1)
        ->assertJsonPath('data.totales.tutores', 1)
        ->assertJsonCount(Campus::count(), 'data.becados_por_campus');

    foreach ([User::factory()->admin()->create(), User::factory()->validador()->create(), User::factory()->create()] as $actor) {
        Sanctum::actingAs($actor);
        $this->getJson('/api/v1/admin/programa')->assertForbidden();
    }
});
