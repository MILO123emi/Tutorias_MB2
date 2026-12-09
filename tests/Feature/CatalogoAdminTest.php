<?php

use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\SolicitudEdicionPerfil;
use App\Models\Tutoria;
use App\Models\User;
use App\Services\CatalogoService;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;

function datosClase(array $extra = []): array
{
    return [
        'codigo' => 'ESG1-ES101',
        'nombre' => 'Español',
        'carrera_id' => Carrera::factory()->create()->id,
        ...$extra,
    ];
}

function comoPrincipal(): User
{
    $principal = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);

    return $principal;
}

// ---------- Carreras ----------

test('el principal crea una carrera con el código en mayúsculas y sin espacios', function () {
    $principal = comoPrincipal();

    $this->postJson('/api/v1/admin/carreras', ['codigo' => '  ing sis ', 'nombre' => '  Ingeniería en Sistemas '])
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'INGSIS')
        ->assertJsonPath('data.nombre', 'Ingeniería en Sistemas')
        ->assertJsonPath('data.materias_count', 0)
        ->assertJsonPath('data.en_uso', false);

    $this->assertDatabaseHas('carreras', ['codigo' => 'INGSIS', 'nombre' => 'Ingeniería en Sistemas']);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_CREADO', 'actor_id' => $principal->id, 'entidad' => 'carreras'])->exists())->toBeTrue();
});

test('el principal edita una carrera y la bitácora lo anota', function () {
    $principal = comoPrincipal();
    $carrera = Carrera::factory()->create(['codigo' => 'AAA-1', 'nombre' => 'Vieja']);

    $this->putJson("/api/v1/admin/carreras/{$carrera->id}", ['codigo' => 'bbb-2', 'nombre' => 'Nueva'])
        ->assertOk()->assertJsonPath('data.codigo', 'BBB-2')->assertJsonPath('data.nombre', 'Nueva');

    expect($carrera->fresh()->codigo)->toBe('BBB-2');
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_EDITADO', 'actor_id' => $principal->id, 'entidad' => 'carreras'])->exists())->toBeTrue();
});

test('editar una carrera con su propio código y nombre no choca consigo misma', function () {
    comoPrincipal();
    $carrera = Carrera::factory()->create(['codigo' => 'AAA-1', 'nombre' => 'Vieja']);

    $this->putJson("/api/v1/admin/carreras/{$carrera->id}", ['codigo' => 'aaa-1', 'nombre' => 'Vieja'])->assertOk();
});

test('el código y el nombre de una carrera repetidos dan 422 al crear y al editar', function () {
    comoPrincipal();
    Carrera::factory()->create(['codigo' => 'ING-SIS', 'nombre' => 'Ingeniería en Sistemas']);
    $otra = Carrera::factory()->create(['codigo' => 'OTRA-1']);

    $this->postJson('/api/v1/admin/carreras', ['codigo' => 'ing-sis', 'nombre' => 'Otro nombre'])
        ->assertUnprocessable()->assertJsonPath('errors.codigo.0', 'Ya existe una carrera con ese código.');
    $this->postJson('/api/v1/admin/carreras', ['codigo' => 'NUEVO-1', 'nombre' => 'Ingeniería en Sistemas'])
        ->assertUnprocessable()->assertJsonPath('errors.nombre.0', 'Ya existe una carrera con ese nombre.');
    $this->putJson("/api/v1/admin/carreras/{$otra->id}", ['codigo' => 'ING-SIS', 'nombre' => 'Otra'])
        ->assertUnprocessable()->assertJsonValidationErrors('codigo');
    $this->putJson("/api/v1/admin/carreras/{$otra->id}", ['codigo' => 'OTRA-1', 'nombre' => 'Ingeniería en Sistemas'])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
});

test('una carrera pide código y nombre y respeta el largo máximo', function () {
    comoPrincipal();

    $this->postJson('/api/v1/admin/carreras', [])->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'nombre']);
    $this->postJson('/api/v1/admin/carreras', ['codigo' => str_repeat('A', 21), 'nombre' => str_repeat('N', 121)])
        ->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'nombre']);
});

test('una carrera sin código, de las que ya existían, exige código al editarse', function () {
    comoPrincipal();
    $vieja = Carrera::factory()->create(['codigo' => null]);

    $this->getJson('/api/v1/admin/carreras')->assertOk()->assertJsonPath('data.0.codigo', null);
    $this->putJson("/api/v1/admin/carreras/{$vieja->id}", ['nombre' => $vieja->nombre])
        ->assertUnprocessable()->assertJsonValidationErrors('codigo');
    $this->putJson("/api/v1/admin/carreras/{$vieja->id}", ['codigo' => 'nueva-1', 'nombre' => $vieja->nombre])
        ->assertOk()->assertJsonPath('data.codigo', 'NUEVA-1');
});

test('las carreras se listan de 5 en 5, se buscan por nombre o código y todas=1 no pagina', function () {
    comoPrincipal();
    Carrera::factory()->count(7)->create();
    Carrera::factory()->create(['codigo' => 'ZZZ-9', 'nombre' => 'Humanidades']);

    $this->getJson('/api/v1/admin/carreras')->assertOk()
        ->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 8)->assertJsonPath('meta.per_page', 5)
        ->assertJsonStructure(['data', 'links', 'meta'])
        ->assertJsonStructure(['data' => [['id', 'codigo', 'nombre', 'materias_count', 'en_uso']]]);
    $this->getJson('/api/v1/admin/carreras?page=2')->assertOk()->assertJsonCount(3, 'data');
    $this->getJson('/api/v1/admin/carreras?buscar=humanid')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'ZZZ-9');
    $this->getJson('/api/v1/admin/carreras?buscar=zzz')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'Humanidades');

    $todas = $this->getJson('/api/v1/admin/carreras?todas=1')->assertOk()->assertJsonCount(8, 'data');
    expect($todas->json())->not->toHaveKey('meta');
});

test('la lista de carreras cuenta sus clases y marca si están en uso', function () {
    comoPrincipal();
    $conClases = Carrera::factory()->create(['nombre' => 'A con clases']);
    Materia::factory()->count(3)->create(['carrera_id' => $conClases->id]);
    $conEstudiantes = Carrera::factory()->create(['nombre' => 'B con estudiantes']);
    User::factory()->create(['carrera_id' => $conEstudiantes->id]);
    Carrera::factory()->create(['nombre' => 'C libre']);

    $datos = collect($this->getJson('/api/v1/admin/carreras?todas=1')->assertOk()->json('data'))->keyBy('nombre');
    expect($datos['A con clases']['materias_count'])->toBe(3)->and($datos['A con clases']['en_uso'])->toBeTrue()
        ->and($datos['B con estudiantes']['materias_count'])->toBe(0)->and($datos['B con estudiantes']['en_uso'])->toBeTrue()
        ->and($datos['C libre']['en_uso'])->toBeFalse();
});

test('borrar una carrera con clases o estudiantes da 409 y sin ellos da 204', function () {
    $principal = comoPrincipal();
    $conClases = Carrera::factory()->create();
    Materia::factory()->create(['carrera_id' => $conClases->id]);
    $conEstudiantes = Carrera::factory()->create();
    User::factory()->create(['carrera_id' => $conEstudiantes->id]);
    $libre = Carrera::factory()->create();

    foreach ([$conClases, $conEstudiantes] as $carrera) {
        $this->deleteJson("/api/v1/admin/carreras/{$carrera->id}")
            ->assertStatus(409)->assertJsonPath('message', 'No se puede eliminar: la carrera tiene clases o estudiantes.');
        $this->assertDatabaseHas('carreras', ['id' => $carrera->id]);
    }

    $this->deleteJson("/api/v1/admin/carreras/{$libre->id}")->assertNoContent();
    $this->assertDatabaseMissing('carreras', ['id' => $libre->id]);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_ELIMINADO', 'actor_id' => $principal->id, 'entidad' => 'carreras'])->exists())->toBeTrue();
});

test('una carrera que no existe da 404 al editar y al borrar', function () {
    comoPrincipal();

    $this->putJson('/api/v1/admin/carreras/999999', ['codigo' => 'X-1', 'nombre' => 'X'])->assertNotFound();
    $this->deleteJson('/api/v1/admin/carreras/999999')->assertNotFound();
});

test('las rutas de facultades ya no existen', function () {
    comoPrincipal();

    $this->getJson('/api/v1/admin/facultades')->assertNotFound();
    $this->postJson('/api/v1/admin/facultades', ['codigo' => 'X-1', 'nombre' => 'X'])->assertNotFound();
    $this->putJson('/api/v1/admin/facultades/1', ['codigo' => 'X-1', 'nombre' => 'X'])->assertNotFound();
    $this->deleteJson('/api/v1/admin/facultades/1')->assertNotFound();
    expect(Schema::hasTable('facultades'))->toBeTrue()->and(Schema::hasColumn('materias', 'facultad_id'))->toBeTrue();
});

// ---------- Clases ----------

test('el principal crea una clase con código, nombre y carrera', function () {
    $principal = comoPrincipal();
    $datos = datosClase(['codigo' => ' esg1-es101 ', 'nombre' => ' Español ']);

    $this->postJson('/api/v1/admin/materias', $datos)
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'ESG1-ES101')
        ->assertJsonPath('data.nombre', 'Español')
        ->assertJsonPath('data.carrera.id', $datos['carrera_id'])
        ->assertJsonMissingPath('data.facultad')
        ->assertJsonPath('data.en_uso', false);

    $this->assertDatabaseHas('materias', ['codigo' => 'ESG1-ES101', 'carrera_id' => $datos['carrera_id']]);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_CREADO', 'actor_id' => $principal->id, 'entidad' => 'materias'])->exists())->toBeTrue();
});

test('una clase exige código y nombre, la carrera es opcional pero debe existir, y ya no pide facultad', function () {
    comoPrincipal();

    $this->postJson('/api/v1/admin/materias', [])->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo', 'nombre'])->assertJsonMissingValidationErrors(['facultad_id', 'carrera_id']);
    $this->postJson('/api/v1/admin/materias', datosClase(['carrera_id' => 999999]))
        ->assertUnprocessable()->assertJsonValidationErrors(['carrera_id']);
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
    $otraCarrera = Carrera::factory()->create();

    $this->putJson("/api/v1/admin/materias/{$clase->id}", [
        'codigo' => 'esg1-es101', 'nombre' => 'Español I', 'carrera_id' => $otraCarrera->id,
    ])->assertOk()->assertJsonPath('data.nombre', 'Español I')->assertJsonPath('data.carrera.id', $otraCarrera->id);

    expect($clase->fresh()->carrera_id)->toBe($otraCarrera->id);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_EDITADO', 'actor_id' => $principal->id, 'entidad' => 'materias'])->exists())->toBeTrue();
});

test('una clase vieja sin código se puede editar si se le pone uno', function () {
    comoPrincipal();
    $vieja = Materia::factory()->create(['codigo' => null]);

    $this->getJson('/api/v1/admin/materias')->assertOk()->assertJsonPath('data.0.codigo', null);
    $this->putJson("/api/v1/admin/materias/{$vieja->id}", datosClase(['carrera_id' => $vieja->carrera_id, 'nombre' => $vieja->nombre]))->assertOk();
});

test('las clases se listan de 5 en 5 y se filtran por búsqueda y carrera', function () {
    comoPrincipal();
    $carrera = Carrera::factory()->create();
    Materia::factory()->count(6)->create(['carrera_id' => $carrera->id]);
    Materia::factory()->create(['codigo' => 'MAT-101', 'nombre' => 'Matemáticas']);

    $this->getJson('/api/v1/admin/materias')->assertOk()
        ->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 7)->assertJsonPath('meta.per_page', 5);
    $this->getJson('/api/v1/admin/materias?page=2')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/admin/materias?buscar=matem')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'MAT-101');
    $this->getJson('/api/v1/admin/materias?buscar=mat-1')->assertOk()->assertJsonCount(1, 'data');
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
    $carrera = Carrera::factory()->create();
    $ruta = str_replace(['{clase}', '{carrera}'], [$clase->id, $carrera->id], $ruta);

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
    ['GET', '/api/v1/admin/carreras'],
    ['POST', '/api/v1/admin/carreras'],
    ['PUT', '/api/v1/admin/carreras/{carrera}'],
    ['DELETE', '/api/v1/admin/carreras/{carrera}'],
    ['GET', '/api/v1/admin/materias'],
    ['POST', '/api/v1/admin/materias'],
    ['PUT', '/api/v1/admin/materias/{clase}'],
    ['DELETE', '/api/v1/admin/materias/{clase}'],
]);

test('sin sesión el catálogo da 401 y una cuenta inactiva o pendiente no entra', function () {
    $this->getJson('/api/v1/admin/carreras')->assertUnauthorized();
    $this->getJson('/api/v1/admin/materias')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->adminPrincipal()->create(['activo' => false]));
    $this->getJson('/api/v1/admin/carreras')->assertForbidden();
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

test('GET carreras y el registro traen el código de cada carrera, aunque sea nulo', function () {
    $conCodigo = Carrera::factory()->create(['codigo' => 'ING-SIS']);
    $sinCodigo = Carrera::factory()->create(['codigo' => null]);

    foreach (['/api/v1/auth/registro/carreras', '/api/v1/carreras'] as $ruta) {
        if ($ruta === '/api/v1/carreras') {
            Sanctum::actingAs(User::factory()->estudiante()->create());
        }
        $porId = collect($this->getJson($ruta)->assertOk()->json('data'))->keyBy('id');
        expect($porId[$conCodigo->id]['codigo'])->toBe('ING-SIS')
            ->and($porId[$sinCodigo->id])->toHaveKey('codigo')->and($porId[$sinCodigo->id]['codigo'])->toBeNull()
            ->and($porId[$conCodigo->id])->toHaveKeys(['id', 'nombre']);
    }
});

test('una carrera solicitada en una edición pendiente no se elimina', function () {
    comoPrincipal();
    $carrera = Carrera::factory()->create();
    $estudiante = User::factory()->create();
    $solicitud = SolicitudEdicionPerfil::create([
        'user_id' => $estudiante->id, 'campus_id' => $estudiante->campus_id,
        'motivo' => 'Cambio de carrera por traslado.',
        'cambios' => ['carrera_id' => ['antes' => null, 'despues' => $carrera->id]],
    ]);

    $this->deleteJson("/api/v1/admin/carreras/{$carrera->id}")->assertConflict();
    $this->assertDatabaseHas('carreras', ['id' => $carrera->id]);
    expect($solicitud->fresh()->estado)->toBe('PENDIENTE');
});

test('el servicio de catálogo rechaza mutaciones de un admin de campus', function (string $accion) {
    $actor = User::factory()->admin()->create();
    $carrera = Carrera::factory()->create();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id]);
    $servicio = app(CatalogoService::class);
    $datos = ['codigo' => 'PRUEBA', 'nombre' => 'Prueba'];

    try {
        match ($accion) {
            'crearCarrera' => $servicio->crearCarrera($actor, $datos),
            'editarCarrera' => $servicio->editarCarrera($actor, $carrera, $datos),
            'eliminarCarrera' => $servicio->eliminarCarrera($actor, $carrera),
            'crearMateria' => $servicio->crearMateria($actor, $datos + ['carrera_id' => $carrera->id]),
            'editarMateria' => $servicio->editarMateria($actor, $materia, $datos + ['carrera_id' => $carrera->id]),
            'eliminarMateria' => $servicio->eliminarMateria($actor, $materia),
        };
        $this->fail('La operación debió rechazarse.');
    } catch (HttpException $error) {
        expect($error->getStatusCode())->toBe(403);
    }
    expect($carrera->fresh())->not->toBeNull();
    expect($materia->fresh())->not->toBeNull();
    $this->assertDatabaseMissing('carreras', ['codigo' => 'PRUEBA']);
    $this->assertDatabaseMissing('materias', ['codigo' => 'PRUEBA']);
})->with(['crearCarrera', 'editarCarrera', 'eliminarCarrera', 'crearMateria', 'editarMateria', 'eliminarMateria']);
