<?php

use App\Models\Carrera;
use App\Models\Facultad;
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
        'facultad_id' => Facultad::factory()->create()->id,
        ...$extra,
    ];
}

test('el principal abre Agregar clases con las carreras y las facultades para los selectores', function () {
    Carrera::factory()->count(2)->create();
    Facultad::factory()->count(3)->create();

    $this->actingAs(User::factory()->adminPrincipal()->create())->get('/admin/catalogo')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/CatalogoView')
            ->has('carreras', Carrera::count())
            ->has('facultades', 3)
            ->has('facultades.0', fn (Assert $f) => $f->hasAll(['id', 'codigo', 'nombre'])));
});

test('solo el principal entra a Agregar clases', function () {
    $clase = Materia::factory()->create();
    $facultad = Facultad::factory()->create();
    $rutas = [
        ['get', '/admin/catalogo'], ['get', '/admin/catalogo/clases'], ['get', '/admin/catalogo/facultades'],
        ['post', '/admin/catalogo/clases'], ['put', "/admin/catalogo/clases/{$clase->id}"], ['delete', "/admin/catalogo/clases/{$clase->id}"],
        ['post', '/admin/catalogo/facultades'], ['put', "/admin/catalogo/facultades/{$facultad->id}"], ['delete', "/admin/catalogo/facultades/{$facultad->id}"],
    ];

    foreach ([User::factory()->admin()->create(), User::factory()->validador()->create(), User::factory()->estudiante()->create()] as $usuario) {
        foreach ($rutas as [$metodo, $ruta]) {
            $this->actingAs($usuario)->{$metodo}($ruta, claseWeb())->assertForbidden();
        }
    }
    $this->assertDatabaseHas('materias', ['id' => $clase->id]);
    $this->assertDatabaseHas('facultades', ['id' => $facultad->id]);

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
    expect($clase->nombre)->toBe('Español')->and($clase->facultad_id)->toBe($datos['facultad_id']);

    $this->put("/admin/catalogo/clases/{$clase->id}", [...$datos, 'nombre' => 'Español I'])->assertRedirect()->assertSessionHasNoErrors();
    expect($clase->fresh()->nombre)->toBe('Español I');

    $this->delete("/admin/catalogo/clases/{$clase->id}")->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('ok');
    $this->assertDatabaseMissing('materias', ['id' => $clase->id]);
});

test('el principal crea, edita y borra una facultad desde la web', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());

    $this->post('/admin/catalogo/facultades', ['codigo' => 'fcs-482', 'nombre' => 'Ciencias Sociales'])
        ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('ok');
    $facultad = Facultad::where('codigo', 'FCS-482')->sole();

    $this->put("/admin/catalogo/facultades/{$facultad->id}", ['codigo' => 'FCS-483', 'nombre' => 'Sociales'])->assertRedirect()->assertSessionHasNoErrors();
    expect($facultad->fresh()->codigo)->toBe('FCS-483');

    $this->delete("/admin/catalogo/facultades/{$facultad->id}")->assertRedirect()->assertSessionHas('ok');
    $this->assertDatabaseMissing('facultades', ['id' => $facultad->id]);
});

test('un código repetido vuelve con el error en el campo código', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());
    Materia::factory()->create(['codigo' => 'ESG1-ES101']);
    Facultad::factory()->create(['codigo' => 'FCS-482']);

    $this->from('/admin/catalogo')->post('/admin/catalogo/clases', claseWeb())
        ->assertRedirect('/admin/catalogo')->assertSessionHasErrors(['codigo' => 'Ya existe una clase con ese código.']);
    $this->from('/admin/catalogo')->post('/admin/catalogo/facultades', ['codigo' => 'fcs-482', 'nombre' => 'Otra'])
        ->assertSessionHasErrors(['codigo' => 'Ya existe una facultad con ese código.']);
});

test('borrar una clase o una facultad en uso vuelve con el aviso del 409', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());
    $clase = Materia::factory()->create();
    Tutoria::factory()->create(['materia_id' => $clase->id]);
    $facultad = Facultad::factory()->create();
    Materia::factory()->create(['facultad_id' => $facultad->id]);

    $this->from('/admin/catalogo')->delete("/admin/catalogo/clases/{$clase->id}")
        ->assertRedirect('/admin/catalogo')->assertSessionHasErrors(['general' => 'No se puede eliminar: la clase tiene tutorías o tutores.']);
    $this->delete("/admin/catalogo/facultades/{$facultad->id}")
        ->assertSessionHasErrors(['general' => 'No se puede eliminar: la facultad tiene clases.']);
    $this->assertDatabaseHas('materias', ['id' => $clase->id]);
    $this->assertDatabaseHas('facultades', ['id' => $facultad->id]);
});

test('editar o borrar algo que ya no existe da 404', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());

    $this->put('/admin/catalogo/clases/999999', claseWeb())->assertNotFound();
    $this->delete('/admin/catalogo/facultades/999999')->assertNotFound();
});

test('la búsqueda de Consultar, Editar y Eliminar devuelve JSON de 5 en 5', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());
    $facultad = Facultad::factory()->create(['nombre' => 'Humanidades', 'codigo' => 'HUM-1']);
    Materia::factory()->count(6)->create(['facultad_id' => $facultad->id]);
    Materia::factory()->create(['codigo' => 'MAT-101', 'nombre' => 'Matemáticas', 'facultad_id' => $facultad->id]);
    Facultad::factory()->count(6)->create();

    $this->getJson('/admin/catalogo/clases')->assertOk()
        ->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 7)->assertJsonPath('meta.last_page', 2)
        ->assertJsonStructure(['data' => [['id', 'codigo', 'nombre', 'carrera', 'facultad', 'en_uso']]]);
    $this->getJson('/admin/catalogo/clases?buscar=mat-101')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'Matemáticas');
    $this->getJson('/admin/catalogo/clases?page=2')->assertOk()->assertJsonCount(2, 'data');

    $this->getJson('/admin/catalogo/facultades')->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('meta.total', 7);
    $this->getJson('/admin/catalogo/facultades?buscar=humanid')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.materias_count', 7);
});
