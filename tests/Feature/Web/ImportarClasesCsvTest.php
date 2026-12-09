<?php

use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function csvClases(string $contenido, string $nombre = 'clases.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nombre, $contenido);
}

function principalCsv(): User
{
    return User::factory()->adminPrincipal()->create();
}

test('la plantilla se descarga con BOM, encabezado y una fila de ejemplo', function () {
    Carrera::factory()->create(['codigo' => 'ING-SIS', 'nombre' => 'Sistemas']);

    $respuesta = $this->actingAs(principalCsv())->get('/admin/catalogo/clases/plantilla')->assertOk();
    $texto = $respuesta->streamedContent();

    expect($texto)->toStartWith("\xEF\xBB\xBFcodigo,nombre,carrera_codigo")
        ->and($texto)->toContain('MAT-101,"Matemática I",ING-SIS');
    expect($respuesta->headers->get('content-disposition'))->toContain('plantilla-clases.csv');
});

test('importa las filas válidas con coma y deja la bitácora', function () {
    $carrera = Carrera::factory()->create(['codigo' => 'ING-SIS']);
    $principal = principalCsv();

    $this->actingAs($principal)->post('/admin/catalogo/clases/importar', [
        'archivo' => csvClases("\xEF\xBB\xBFcodigo,nombre,carrera_codigo\nmat-101,Matemática I,ING-SIS\nFIS-101,Física I,ing-sis\n"),
    ])->assertRedirect()->assertSessionHas('importacion', fn ($r) => $r['importadas'] === 2 && $r['errores'] === [] && $r['total'] === 2);

    $this->assertDatabaseHas('materias', ['codigo' => 'MAT-101', 'nombre' => 'Matemática I', 'carrera_id' => $carrera->id]);
    $this->assertDatabaseHas('materias', ['codigo' => 'FIS-101', 'carrera_id' => $carrera->id]);
    expect(Bitacora::where(['tipo_evento' => 'CATALOGO_IMPORTADO', 'actor_id' => $principal->id, 'entidad' => 'materias'])->exists())->toBeTrue();
});

test('acepta punto y coma, ignora filas vacías y entiende Windows-1252', function () {
    Carrera::factory()->create(['codigo' => 'ADM']);
    $contenido = mb_convert_encoding("codigo;nombre;carrera_codigo\r\n\r\nCON-1;Contabilidad básica;ADM\r\n;;\r\n", 'Windows-1252', 'UTF-8');

    $this->actingAs(principalCsv())->post('/admin/catalogo/clases/importar', ['archivo' => csvClases($contenido)])
        ->assertSessionHas('importacion', fn ($r) => $r['importadas'] === 1 && $r['total'] === 1);

    $this->assertDatabaseHas('materias', ['codigo' => 'CON-1', 'nombre' => 'Contabilidad básica']);
});

test('las filas inválidas salen en el reporte con fila, código y motivo', function () {
    $carrera = Carrera::factory()->create(['codigo' => 'ING-SIS']);
    Materia::factory()->create(['codigo' => 'YA-1', 'nombre' => 'Existente', 'carrera_id' => $carrera->id]);
    $csv = implode("\n", [
        'codigo,nombre,carrera_codigo',
        'OK-1,Buena,ING-SIS',
        'YA-1,Otra distinta,ING-SIS',
        'NEW-2,Existente,ING-SIS',
        'NEW-3,Sin carrera,NOEXISTE',
        'NEW-4,Carrera vacía,',
        ',Sin código,ING-SIS',
        'OK-1,Repetida en el archivo,ING-SIS',
    ]);

    $this->actingAs(principalCsv())->post('/admin/catalogo/clases/importar', ['archivo' => csvClases($csv)])
        ->assertSessionHas('importacion', function ($r) {
            $filas = collect($r['errores'])->keyBy('fila');

            return $r['importadas'] === 2 && $r['total'] === 7 && $filas->keys()->all() === [3, 4, 5, 7, 8]
                && str_contains($filas[3]['motivo'], 'código') && $filas[3]['codigo'] === 'YA-1'
                && str_contains($filas[4]['motivo'], 'nombre')
                && str_contains($filas[5]['motivo'], 'no existe')
                && str_contains($filas[8]['motivo'], 'código');
        });

    expect(Materia::where('codigo', 'OK-1')->count())->toBe(1);
    expect(Materia::where('codigo', 'NEW-2')->exists())->toBeFalse();
});

test('rechaza archivos malos: sin archivo, tipo, tamaño, encabezado y vacío', function () {
    $this->actingAs(principalCsv());

    $this->post('/admin/catalogo/clases/importar', [])->assertSessionHasErrors('archivo');
    $this->post('/admin/catalogo/clases/importar', ['archivo' => UploadedFile::fake()->create('clases.pdf', 10, 'application/pdf')])->assertSessionHasErrors('archivo');
    $this->post('/admin/catalogo/clases/importar', ['archivo' => UploadedFile::fake()->create('grande.csv', 2048, 'text/csv')])->assertSessionHasErrors('archivo');
    $this->post('/admin/catalogo/clases/importar', ['archivo' => csvClases("nombre,otra\nA,B\n")])->assertSessionHasErrors('archivo');
    $this->post('/admin/catalogo/clases/importar', ['archivo' => csvClases('')])->assertSessionHasErrors('archivo');

    expect(Materia::count())->toBe(0);
});

test('solo el principal importa o descarga la plantilla', function () {
    Carrera::factory()->create(['codigo' => 'ING-SIS']);

    foreach ([User::factory()->admin()->create(), User::factory()->validador()->create(), User::factory()->estudiante()->create()] as $usuario) {
        $this->actingAs($usuario)->post('/admin/catalogo/clases/importar', ['archivo' => csvClases("codigo,nombre,carrera_codigo\nA-1,Clase,ING-SIS\n")])->assertForbidden();
        $this->actingAs($usuario)->get('/admin/catalogo/clases/plantilla')->assertForbidden();
    }
    expect(Materia::count())->toBe(0);
});
