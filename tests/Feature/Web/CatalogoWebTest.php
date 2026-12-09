<?php

use App\Models\Carrera;
use App\Models\Materia;
use App\Models\Tutoria;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function claseWeb(array $extra = []): array
{
    return [
        'codigo' => 'esg1-es101',
        'nombre' => 'Español',
        'carrera_id' => Carrera::factory()->create()->id,
        ...$extra,
    ];
}

test('el principal abre Agregar clases con las carreras para los selectores', function () {
    Carrera::factory()->count(3)->create();

    $this->actingAs(User::factory()->adminPrincipal()->create())->get('/admin/catalogo')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/CatalogoView')
            ->has('carreras', Carrera::count())
            ->missing('facultades')
            ->has('carreras.0', fn (Assert $c) => $c->hasAll(['id', 'codigo', 'nombre', 'facultad'])));
});

test('solo el principal entra a Agregar clases', function () {
    $clase = Materia::factory()->create();
    $carrera = Carrera::factory()->create();
    $rutas = [
        ['get', '/admin/catalogo'], ['get', '/admin/catalogo/clases'], ['get', '/admin/catalogo/carreras'],
        ['post', '/admin/catalogo/clases'], ['put', "/admin/catalogo/clases/{$clase->id}"], ['delete', "/admin/catalogo/clases/{$clase->id}"],
        ['post', '/admin/catalogo/carreras'], ['put', "/admin/catalogo/carreras/{$carrera->id}"], ['delete', "/admin/catalogo/carreras/{$carrera->id}"],
    ];

    foreach ([User::factory()->admin()->create(), User::factory()->validador()->create(), User::factory()->estudiante()->create()] as $usuario) {
        foreach ($rutas as [$metodo, $ruta]) {
            $this->actingAs($usuario)->{$metodo}($ruta, claseWeb())->assertForbidden();
        }
    }
    $this->assertDatabaseHas('materias', ['id' => $clase->id]);
    $this->assertDatabaseHas('carreras', ['id' => $carrera->id]);

    auth()->logout();
    $this->get('/admin/catalogo')->assertRedirect();
    $this->actingAs(User::factory()->adminPrincipal()->create(['activo' => false]))->get('/admin/catalogo')->assertRedirect();
});

test('el principal crea, edita y borra una clase desde la web', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());
    $datos = claseWeb();

    $this->from('/admin/catalogo')->post('/admin/catalogo/clases', $datos)
        ->assertRedirect('/admin/catalogo')->assertSessionHasNoErrors()->assertSessionHas('ok');
    $clase = Materia::where('codigo', 'ESG1-ES101')->sole();
    expect($clase->nombre)->toBe('Español')->and($clase->carrera_id)->toBe($datos['carrera_id']);

    $this->put("/admin/catalogo/clases/{$clase->id}", [...$datos, 'nombre' => 'Español I'])->assertRedirect()->assertSessionHasNoErrors();
    expect($clase->fresh()->nombre)->toBe('Español I');

    $this->delete("/admin/catalogo/clases/{$clase->id}")->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('ok');
    $this->assertDatabaseMissing('materias', ['id' => $clase->id]);
});

test('el principal crea, edita y borra una carrera desde la web', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());

    $this->post('/admin/catalogo/carreras', ['codigo' => 'ing-sis', 'nombre' => 'Ingeniería en Sistemas'])
        ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('ok');
    $carrera = Carrera::where('codigo', 'ING-SIS')->sole();

    $this->put("/admin/catalogo/carreras/{$carrera->id}", ['codigo' => 'ING-SIST', 'nombre' => 'Sistemas'])->assertRedirect()->assertSessionHasNoErrors();
    expect($carrera->fresh()->codigo)->toBe('ING-SIST');

    $this->delete("/admin/catalogo/carreras/{$carrera->id}")->assertRedirect()->assertSessionHas('ok');
    $this->assertDatabaseMissing('carreras', ['id' => $carrera->id]);
});

test('un código repetido vuelve con el error en el campo código', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());
    Materia::factory()->create(['codigo' => 'ESG1-ES101']);
    Carrera::factory()->create(['codigo' => 'FCS-482']);

    $this->from('/admin/catalogo')->post('/admin/catalogo/clases', claseWeb())
        ->assertRedirect('/admin/catalogo')->assertSessionHasErrors(['codigo' => 'Ya existe una clase con ese código.']);
    $this->from('/admin/catalogo')->post('/admin/catalogo/carreras', ['codigo' => 'fcs-482', 'nombre' => 'Otra'])
        ->assertSessionHasErrors(['codigo' => 'Ya existe una carrera con ese código.']);
});

test('borrar una clase o una carrera en uso vuelve con el aviso del 409', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());
    $clase = Materia::factory()->create();
    Tutoria::factory()->create(['materia_id' => $clase->id]);
    $carrera = Carrera::factory()->create();
    Materia::factory()->create(['carrera_id' => $carrera->id]);

    $this->from('/admin/catalogo')->delete("/admin/catalogo/clases/{$clase->id}")
        ->assertRedirect('/admin/catalogo')->assertSessionHasErrors(['general' => 'No se puede eliminar: la clase tiene tutorías o tutores.']);
    $this->delete("/admin/catalogo/carreras/{$carrera->id}")
        ->assertSessionHasErrors(['general' => 'No se puede eliminar: la carrera tiene clases o estudiantes.']);
    $this->assertDatabaseHas('materias', ['id' => $clase->id]);
    $this->assertDatabaseHas('carreras', ['id' => $carrera->id]);
});

test('editar o borrar algo que ya no existe da 404', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());

    $this->put('/admin/catalogo/clases/999999', claseWeb())->assertNotFound();
    $this->delete('/admin/catalogo/carreras/999999')->assertNotFound();
});

test('la búsqueda de Consultar, Editar y Eliminar devuelve JSON de 5 en 5', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());
    $carrera = Carrera::factory()->create(['nombre' => 'Humanidades', 'codigo' => 'HUM-1']);
    Materia::factory()->count(6)->create(['carrera_id' => $carrera->id]);
    Materia::factory()->create(['codigo' => 'MAT-101', 'nombre' => 'Matemáticas', 'carrera_id' => $carrera->id]);
    Carrera::factory()->count(6)->create();

    $this->getJson('/admin/catalogo/clases')->assertOk()
        ->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 7)->assertJsonPath('meta.last_page', 2)
        ->assertJsonStructure(['data' => [['id', 'codigo', 'nombre', 'carrera', 'en_uso']]]);
    $this->getJson('/admin/catalogo/clases?buscar=mat-101')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'Matemáticas');
    $this->getJson('/admin/catalogo/clases?page=2')->assertOk()->assertJsonCount(2, 'data');

    $this->getJson('/admin/catalogo/carreras')->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 7);
    $this->getJson('/admin/catalogo/carreras?buscar=humanid')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.materias_count', 7);
});
