<?php

use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\Facultad;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function datosClase(array $extra = []): array
{
    return [
        'codigo' => 'ESG1-ES101',
        'nombre' => 'Español',
        'carrera_id' => Carrera::factory()->create()->id,
        'facultad_id' => Facultad::factory()->create()->id,
        ...$extra,
    ];
}

function comoPrincipal(): User
{
    $principal = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);

    return $principal;
}

// ---------- Facultades ----------

test('el principal crea una facultad con el código en mayúsculas y sin espacios', function () {
    $principal = comoPrincipal();

    $this->postJson('/api/v1/admin/facultades', ['codigo' => '  fcs-482 ', 'nombre' => '  Ciencias Sociales '])
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'FCS-482')
        ->assertJsonPath('data.nombre', 'Ciencias Sociales')
        ->assertJsonPath('data.materias_count', 0);

    $this->assertDatabaseHas('facultades', ['codigo' => 'FCS-482', 'nombre' => 'Ciencias Sociales']);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_CREADO', 'actor_id' => $principal->id])->exists())->toBeTrue();
});

test('el principal edita una facultad y la bitácora lo anota', function () {
    $principal = comoPrincipal();
    $facultad = Facultad::factory()->create(['codigo' => 'AAA-1', 'nombre' => 'Vieja']);

    $this->putJson("/api/v1/admin/facultades/{$facultad->id}", ['codigo' => 'bbb-2', 'nombre' => 'Nueva'])
        ->assertOk()->assertJsonPath('data.codigo', 'BBB-2')->assertJsonPath('data.nombre', 'Nueva');

    expect($facultad->fresh()->codigo)->toBe('BBB-2');
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_EDITADO', 'actor_id' => $principal->id])->exists())->toBeTrue();
});

test('editar una facultad con su propio código no choca consigo misma', function () {
    comoPrincipal();
    $facultad = Facultad::factory()->create(['codigo' => 'AAA-1', 'nombre' => 'Vieja']);

    $this->putJson("/api/v1/admin/facultades/{$facultad->id}", ['codigo' => 'aaa-1', 'nombre' => 'Renombrada'])->assertOk();
});

test('el código de una facultad repetido da 422 al crear y al editar', function () {
    comoPrincipal();
    Facultad::factory()->create(['codigo' => 'FCS-482']);
    $otra = Facultad::factory()->create(['codigo' => 'OTRA-1']);

    $this->postJson('/api/v1/admin/facultades', ['codigo' => 'fcs-482', 'nombre' => 'Otro nombre'])
        ->assertUnprocessable()->assertJsonPath('errors.codigo.0', 'Ya existe una facultad con ese código.');
    $this->putJson("/api/v1/admin/facultades/{$otra->id}", ['codigo' => 'FCS-482', 'nombre' => 'Otra'])
        ->assertUnprocessable()->assertJsonValidationErrors('codigo');
});

test('una facultad pide código y nombre y respeta el largo máximo', function () {
    comoPrincipal();

    $this->postJson('/api/v1/admin/facultades', [])->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'nombre']);
    $this->postJson('/api/v1/admin/facultades', ['codigo' => str_repeat('A', 21), 'nombre' => str_repeat('N', 121)])
        ->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'nombre']);
});

test('las facultades se listan de 5 en 5, se buscan por nombre o código y todas=1 no pagina', function () {
    comoPrincipal();
    Facultad::factory()->count(7)->create();
    Facultad::factory()->create(['codigo' => 'ZZZ-9', 'nombre' => 'Humanidades']);

    $this->getJson('/api/v1/admin/facultades')->assertOk()
        ->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 8)->assertJsonPath('meta.per_page', 5)
        ->assertJsonStructure(['data', 'links', 'meta']);
    $this->getJson('/api/v1/admin/facultades?page=2')->assertOk()->assertJsonCount(3, 'data');
    $this->getJson('/api/v1/admin/facultades?buscar=humanid')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'ZZZ-9');
    $this->getJson('/api/v1/admin/facultades?buscar=zzz')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'Humanidades');

    $todas = $this->getJson('/api/v1/admin/facultades?todas=1')->assertOk()->assertJsonCount(8, 'data');
    expect($todas->json())->not->toHaveKey('meta');
});

test('la lista de facultades cuenta sus clases', function () {
    comoPrincipal();
    $facultad = Facultad::factory()->create();
    Materia::factory()->count(3)->create(['facultad_id' => $facultad->id]);

    $this->getJson('/api/v1/admin/facultades')->assertOk()->assertJsonPath('data.0.materias_count', 3);
});

test('borrar una facultad con clases da 409 y sin clases da 204', function () {
    $principal = comoPrincipal();
    $conClases = Facultad::factory()->create();
    Materia::factory()->create(['facultad_id' => $conClases->id]);
    $libre = Facultad::factory()->create();

    $this->deleteJson("/api/v1/admin/facultades/{$conClases->id}")
        ->assertStatus(409)->assertJsonPath('message', 'No se puede eliminar: la facultad tiene clases.');
    $this->assertDatabaseHas('facultades', ['id' => $conClases->id]);

    $this->deleteJson("/api/v1/admin/facultades/{$libre->id}")->assertNoContent();
    $this->assertDatabaseMissing('facultades', ['id' => $libre->id]);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_ELIMINADO', 'actor_id' => $principal->id])->exists())->toBeTrue();
});

test('una facultad que no existe da 404 al editar y al borrar', function () {
    comoPrincipal();

    $this->putJson('/api/v1/admin/facultades/999999', ['codigo' => 'X-1', 'nombre' => 'X'])->assertNotFound();
    $this->deleteJson('/api/v1/admin/facultades/999999')->assertNotFound();
});

// ---------- Clases ----------

test('el principal crea una clase con carrera y facultad', function () {
    $principal = comoPrincipal();
    $datos = datosClase(['codigo' => ' esg1-es101 ', 'nombre' => ' Español ']);

    $this->postJson('/api/v1/admin/materias', $datos)
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'ESG1-ES101')
        ->assertJsonPath('data.nombre', 'Español')
        ->assertJsonPath('data.carrera.id', $datos['carrera_id'])
        ->assertJsonPath('data.facultad.id', $datos['facultad_id'])
        ->assertJsonPath('data.en_uso', false);

    $this->assertDatabaseHas('materias', ['codigo' => 'ESG1-ES101', 'carrera_id' => $datos['carrera_id'], 'facultad_id' => $datos['facultad_id']]);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_CREADO', 'actor_id' => $principal->id, 'entidad' => 'materias'])->exists())->toBeTrue();
});

test('una clase exige código, nombre, carrera y facultad que existan', function () {
    comoPrincipal();

    $this->postJson('/api/v1/admin/materias', [])->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo', 'nombre', 'carrera_id', 'facultad_id']);
    $this->postJson('/api/v1/admin/materias', datosClase(['carrera_id' => 999999, 'facultad_id' => 999999]))
        ->assertUnprocessable()->assertJsonValidationErrors(['carrera_id', 'facultad_id']);
    $this->postJson('/api/v1/admin/materias', datosClase(['codigo' => str_repeat('A', 21), 'nombre' => str_repeat('N', 121)]))
        ->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'nombre']);
});

test('el código de una clase repetido da 422 al crear y al editar', function () {
    comoPrincipal();
    Materia::factory()->create(['codigo' => 'ESG1-ES101']);
    $otra = Materia::factory()->create(['codigo' => 'OTRA-1']);

    $this->postJson('/api/v1/admin/materias', datosClase(['codigo' => 'esg1-es101']))
        ->assertUnprocessable()->assertJsonPath('errors.codigo.0', 'Ya existe una clase con ese código.');
    $this->putJson("/api/v1/admin/materias/{$otra->id}", datosClase(['codigo' => 'ESG1-ES101']))
        ->assertUnprocessable()->assertJsonValidationErrors('codigo');
});

test('no se repite el nombre de una clase dentro de la misma carrera', function () {
    comoPrincipal();
    $existente = Materia::factory()->create(['nombre' => 'Español']);

    $this->postJson('/api/v1/admin/materias', datosClase(['nombre' => 'Español', 'carrera_id' => $existente->carrera_id]))
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
    // En otra carrera sí se puede.
    $this->postJson('/api/v1/admin/materias', datosClase(['nombre' => 'Español']))->assertCreated();
});

test('el principal edita una clase y puede conservar su código', function () {
    $principal = comoPrincipal();
    $clase = Materia::factory()->create(['codigo' => 'ESG1-ES101', 'nombre' => 'Español']);
    $facultad = Facultad::factory()->create();

    $this->putJson("/api/v1/admin/materias/{$clase->id}", [
        'codigo' => 'esg1-es101', 'nombre' => 'Español I', 'carrera_id' => $clase->carrera_id, 'facultad_id' => $facultad->id,
    ])->assertOk()->assertJsonPath('data.nombre', 'Español I')->assertJsonPath('data.facultad.id', $facultad->id);

    expect($clase->fresh()->facultad_id)->toBe($facultad->id);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_EDITADO', 'actor_id' => $principal->id, 'entidad' => 'materias'])->exists())->toBeTrue();
});

test('una clase vieja sin código se puede editar si se le pone uno', function () {
    comoPrincipal();
    $vieja = Materia::factory()->create(['codigo' => null, 'facultad_id' => null]);

    $this->getJson('/api/v1/admin/materias')->assertOk()->assertJsonPath('data.0.codigo', null)->assertJsonPath('data.0.facultad', null);
    $this->putJson("/api/v1/admin/materias/{$vieja->id}", datosClase(['carrera_id' => $vieja->carrera_id, 'nombre' => $vieja->nombre]))->assertOk();
});

test('las clases se listan de 5 en 5 y se filtran por búsqueda, facultad y carrera', function () {
    comoPrincipal();
    $facultad = Facultad::factory()->create();
    $carrera = Carrera::factory()->create();
    Materia::factory()->count(6)->create(['facultad_id' => $facultad->id, 'carrera_id' => $carrera->id]);
    Materia::factory()->create(['codigo' => 'MAT-101', 'nombre' => 'Matemáticas']);

    $this->getJson('/api/v1/admin/materias')->assertOk()
        ->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 7)->assertJsonPath('meta.per_page', 5);
    $this->getJson('/api/v1/admin/materias?page=2')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/admin/materias?buscar=matem')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'MAT-101');
    $this->getJson('/api/v1/admin/materias?buscar=mat-1')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/admin/materias?facultad_id={$facultad->id}")->assertOk()->assertJsonPath('meta.total', 6);
    $this->getJson("/api/v1/admin/materias?carrera_id={$carrera->id}")->assertOk()->assertJsonPath('meta.total', 6);
});

test('borrar una clase con tutorías da 409 y una sin uso da 204', function () {
    $principal = comoPrincipal();
    $conTutoria = Materia::factory()->create();
    Tutoria::factory()->create(['materia_id' => $conTutoria->id]);
    $libre = Materia::factory()->create();

    $this->getJson('/api/v1/admin/materias?buscar='.$conTutoria->nombre)->assertJsonPath('data.0.en_uso', true);
    $this->deleteJson("/api/v1/admin/materias/{$conTutoria->id}")
        ->assertStatus(409)->assertJsonPath('message', 'No se puede eliminar: la clase tiene tutorías o tutores.');
    $this->assertDatabaseHas('materias', ['id' => $conTutoria->id]);

    $this->deleteJson("/api/v1/admin/materias/{$libre->id}")->assertNoContent();
    $this->assertDatabaseMissing('materias', ['id' => $libre->id]);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_ELIMINADO', 'actor_id' => $principal->id, 'entidad' => 'materias'])->exists())->toBeTrue();
});

test('borrar una clase que enseña un tutor da 409', function () {
    comoPrincipal();
    $clase = Materia::factory()->create();
    $tutor = User::factory()->create();
    $tutor->materias()->attach($clase->id);

    $this->deleteJson("/api/v1/admin/materias/{$clase->id}")->assertStatus(409)
        ->assertJsonPath('message', 'No se puede eliminar: la clase tiene tutorías o tutores.');
    $this->assertDatabaseHas('materias', ['id' => $clase->id]);
});

test('una clase que no existe da 404 al editar y al borrar', function () {
    comoPrincipal();

    $this->putJson('/api/v1/admin/materias/999999', datosClase())->assertNotFound();
    $this->deleteJson('/api/v1/admin/materias/999999')->assertNotFound();
});

// ---------- Permisos ----------

test('solo el admin principal usa el catálogo', function (string $metodo, string $ruta) {
    $clase = Materia::factory()->create();
    $facultad = Facultad::factory()->create();
    $ruta = str_replace(['{clase}', '{facultad}'], [$clase->id, $facultad->id], $ruta);

    foreach ([
        'admin de campus' => User::factory()->admin()->create(),
        'validador' => User::factory()->validador()->create(),
        'estudiante' => User::factory()->estudiante()->create(),
        'tutor' => tap(User::factory()->estudiante()->create(), fn (User $u) => PerfilTutor::factory()->aprobado()->create(['user_id' => $u->id])),
    ] as $quien => $usuario) {
        Sanctum::actingAs($usuario);
        $this->json($metodo, $ruta, datosClase())->assertForbidden("{$quien} debía recibir 403 en {$metodo} {$ruta}");
    }
})->with([
    ['GET', '/api/v1/admin/facultades'],
    ['POST', '/api/v1/admin/facultades'],
    ['PUT', '/api/v1/admin/facultades/{facultad}'],
    ['DELETE', '/api/v1/admin/facultades/{facultad}'],
    ['GET', '/api/v1/admin/materias'],
    ['POST', '/api/v1/admin/materias'],
    ['PUT', '/api/v1/admin/materias/{clase}'],
    ['DELETE', '/api/v1/admin/materias/{clase}'],
]);

test('sin sesión el catálogo da 401 y una cuenta inactiva o pendiente no entra', function () {
    $this->getJson('/api/v1/admin/facultades')->assertUnauthorized();
    $this->getJson('/api/v1/admin/materias')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->adminPrincipal()->create(['activo' => false]));
    $this->getJson('/api/v1/admin/facultades')->assertForbidden();
    Sanctum::actingAs(User::factory()->adminPrincipal()->create(['estado_cuenta' => 'PENDIENTE']));
    $this->getJson('/api/v1/admin/materias')->assertForbidden();
});

// ---------- Catálogo que ya usa la app ----------

test('GET materias trae el código y una clase vieja sin código sigue saliendo', function () {
    $conCodigo = Materia::factory()->create(['codigo' => 'ESG1-ES101']);
    $vieja = Materia::factory()->create(['codigo' => null]);
    Sanctum::actingAs(User::factory()->estudiante()->create());

    $respuesta = $this->getJson('/api/v1/materias')->assertOk();
    $porId = collect($respuesta->json('data'))->keyBy('id');
    expect($porId[$conCodigo->id]['codigo'])->toBe('ESG1-ES101')
        ->and($porId[$vieja->id])->toHaveKey('codigo')->and($porId[$vieja->id]['codigo'])->toBeNull();
});

test('una clase sin código sigue saliendo en el perfil del tutor', function () {
    $vieja = Materia::factory()->create(['codigo' => null]);
    $tutor = User::factory()->create();
    $tutor->materias()->attach($vieja->id);
    Sanctum::actingAs($tutor);

    $this->getJson('/api/v1/materias')->assertOk()->assertJsonFragment(['id' => $vieja->id, 'nombre' => $vieja->nombre]);
    expect($tutor->materias()->pluck('materias.id')->all())->toContain($vieja->id);
});
