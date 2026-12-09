<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\Carrera;
use App\Models\Evaluacion;
use App\Models\PerfilTutor;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use App\Services\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @return array<int, array<int, string|null>> */
function filasDelCsv($respuesta): array
{
    $contenido = $respuesta->getContent();
    expect(str_starts_with($contenido, "\xEF\xBB\xBF"))->toBeTrue();

    return array_map('str_getcsv', array_values(array_filter(explode("\n", substr($contenido, 3)))));
}

function tutorAprobadoEn(int $campusId, string $nombre = 'Tutor de prueba'): User
{
    $tutor = User::factory()->create(['campus_id' => $campusId, 'name' => $nombre]);
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);

    return $tutor;
}

test('el detalle del tutor trae por_mes de 6 meses y por_estado', function () {
    $admin = User::factory()->admin()->create();
    $tutor = tutorAprobadoEn($admin->campus_id);
    $alumno = User::factory()->create(['campus_id' => $admin->campus_id]);
    $hoy = CarbonImmutable::now(config('app.timezone'));
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $alumno->id, 'fecha' => $hoy->toDateString()]);
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $alumno->id, 'fecha' => $hoy->toDateString()]);
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $alumno->id, 'fecha' => $hoy->subMonths(2)->startOfMonth()->toDateString()]);
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $alumno->id, 'fecha' => $hoy->subMonths(8)->toDateString()]);
    Tutoria::factory()->estado('CANCELADA_TUTOR')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $alumno->id]);
    Sanctum::actingAs($admin);

    $respuesta = $this->getJson("/api/v1/admin/usuarios/{$tutor->id}/tutorias-completadas")->assertOk();
    $porMes = $respuesta->json('data.por_mes');
    expect($porMes)->toHaveCount(6)
        ->and($porMes[5])->toBe(['mes' => $hoy->format('Y-m'), 'total' => 2])
        ->and($porMes[3])->toBe(['mes' => $hoy->subMonths(2)->format('Y-m'), 'total' => 1])
        ->and($porMes[0]['total'])->toBe(0);
    $porEstado = collect($respuesta->json('data.por_estado'))->pluck('total', 'nombre')->all();
    expect($porEstado)->toBe(['CANCELADA_TUTOR' => 1, 'COMPLETADA' => 4]);
});

test('el resumen y el programa de la API traen tutorías por carrera con Sin carrera', function () {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => $campus->id]);
    $carrera = Carrera::factory()->create(['nombre' => 'Ingeniería en Sistemas']);
    $conCarrera = User::factory()->create(['campus_id' => $campus->id, 'carrera_id' => $carrera->id]);
    $sinCarrera = User::factory()->create(['campus_id' => $campus->id, 'carrera_id' => null]);
    Tutoria::factory()->count(2)->create(['estudiante_id' => $conCarrera->id]);
    Tutoria::factory()->create(['estudiante_id' => $sinCarrera->id]);
    Sanctum::actingAs($principal);

    $esperado = [['nombre' => 'Ingeniería en Sistemas', 'total' => 2], ['nombre' => 'Sin carrera', 'total' => 1]];
    $this->getJson('/api/v1/admin/resumen')->assertOk()->assertJsonPath('data.graficas.carreras', $esperado);
    $this->getJson('/api/v1/admin/programa')->assertOk()->assertJsonPath('data.graficas.carreras', $esperado);
});

test('las carreras del resumen respetan el campus del admin', function () {
    $admin = User::factory()->admin()->create();
    $ajeno = User::factory()->create(['campus_id' => Campus::where('nombre', 'San Pedro y San Pablo')->value('id')]);
    Tutoria::factory()->create(['estudiante_id' => $ajeno->id]);
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/resumen')->assertOk()->assertJsonPath('data.graficas.carreras', []);
});

test('el programa de la API es solo del admin principal', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/v1/admin/programa')->assertForbidden();
});

test('reporte resumen en CSV trae BOM, cabeceras y filas del campus', function () {
    $admin = User::factory()->admin()->create();
    $alumno = User::factory()->create(['campus_id' => $admin->campus_id]);
    Tutoria::factory()->estado('COMPLETADA')->create(['estudiante_id' => $alumno->id]);
    Sanctum::actingAs($admin);

    $respuesta = $this->get('/api/v1/admin/reportes/resumen?formato=csv')->assertOk();
    expect($respuesta->headers->get('Content-Type'))->toContain('text/csv')
        ->and($respuesta->headers->get('Content-Disposition'))->toContain('attachment')->toContain('.csv');
    $filas = filasDelCsv($respuesta);
    expect($filas[0])->toBe(['Sección', 'Concepto', 'Total'])
        ->and($filas)->toContain(['Tutorías por estado', 'Completada', '1'])
        ->and($filas)->toContain(['Contadores', 'Tutorías de hoy', '0']);
});

test('reporte programa en CSV: principal sí, admin de campus no', function () {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $alumno = User::factory()->create(['campus_id' => $campus->id]);
    Tutoria::factory()->create(['estudiante_id' => $alumno->id]);

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->get('/api/v1/admin/reportes/programa?formato=csv')->assertForbidden();

    Sanctum::actingAs(User::factory()->adminPrincipal()->create(['campus_id' => $campus->id]));
    $filas = filasDelCsv($this->get('/api/v1/admin/reportes/programa?formato=csv')->assertOk());
    expect($filas[0][0])->toBe('Campus')
        ->and(collect($filas)->firstWhere(0, 'San Isidro')[3])->toBe('1');
});

test('reporte no-realizadas solo trae casos del campus del admin y aplica filtros', function () {
    $admin = User::factory()->admin()->create();
    $propio = User::factory()->create(['campus_id' => $admin->campus_id, 'name' => 'Alumno propio']);
    $ajeno = User::factory()->create(['campus_id' => Campus::where('nombre', 'San Pedro y San Pablo')->value('id'), 'name' => 'Alumno ajeno']);
    foreach ([[$propio, 'NO_ASISTIO_TUTOR'], [$propio, 'CANCELADA_TUTOR'], [$ajeno, 'NO_ASISTIO_TUTOR']] as [$alumno, $tipo]) {
        $t = Tutoria::factory()->estado($tipo)->create(['estudiante_id' => $alumno->id]);
        TutoriaNoRealizada::create(['tutoria_id' => $t->id, 'tipo' => $tipo, 'reportado_por' => $alumno->id, 'motivo_para_admin' => 'Motivo']);
    }
    Sanctum::actingAs($admin);

    $todas = filasDelCsv($this->get('/api/v1/admin/reportes/no-realizadas?formato=csv')->assertOk());
    expect($todas)->toHaveCount(3)->and($todas[0])->toContain('Tipo', 'Motivo');
    expect(collect($todas)->flatten()->contains('Alumno ajeno'))->toBeFalse();

    $filtradas = filasDelCsv($this->get('/api/v1/admin/reportes/no-realizadas?formato=csv&tipo=CANCELADA_TUTOR')->assertOk());
    expect($filtradas)->toHaveCount(2)->and($filtradas[1][2])->toBe('Cancelada por el tutor');
});

test('reporte bitacora recorre todas las páginas y respeta el campus', function () {
    $admin = User::factory()->admin()->create();
    $ajeno = User::factory()->create(['campus_id' => Campus::where('nombre', 'San Pedro y San Pablo')->value('id')]);
    Bitacora::query()->delete();
    foreach (range(1, 25) as $i) {
        Bitacora::create(['actor_id' => $admin->id, 'tipo_evento' => 'PRUEBA', 'entidad' => 'users', 'entidad_id' => $i, 'detalle' => "Evento {$i}"]);
    }
    Bitacora::create(['actor_id' => $ajeno->id, 'tipo_evento' => 'PRUEBA', 'entidad' => 'users', 'entidad_id' => 99, 'detalle' => 'De otro campus']);
    Sanctum::actingAs($admin);

    $filas = filasDelCsv($this->get('/api/v1/admin/reportes/bitacora?formato=csv')->assertOk());
    expect($filas)->toHaveCount(26)->and($filas[0])->toContain('Evento', 'Actor', 'Detalle');
    expect(collect($filas)->flatten()->contains('De otro campus'))->toBeFalse();
});

test('reporte evaluaciones trae tutor, clase y puntuación del campus', function () {
    $admin = User::factory()->admin()->create();
    $tutor = tutorAprobadoEn($admin->campus_id, 'Tutora Ana');
    $alumno = User::factory()->create(['campus_id' => $admin->campus_id]);
    $tutoria = Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $alumno->id]);
    Evaluacion::factory()->create(['tutoria_id' => $tutoria->id, 'puntuacion' => 5, 'comentario' => '=Muy buena']);
    $otro = User::factory()->create(['campus_id' => Campus::where('nombre', 'San Pedro y San Pablo')->value('id')]);
    Evaluacion::factory()->create(['tutoria_id' => Tutoria::factory()->estado('COMPLETADA')->create(['estudiante_id' => $otro->id])->id]);
    Sanctum::actingAs($admin);

    $filas = filasDelCsv($this->get('/api/v1/admin/reportes/evaluaciones?formato=csv')->assertOk());
    expect($filas)->toHaveCount(2)
        ->and($filas[1][1])->toBe('Tutora Ana')->and($filas[1][4])->toBe('5')
        // Un texto que empieza con "=" no debe abrirse como fórmula en Excel.
        ->and($filas[1][5])->toBe("'=Muy buena");
});

test('reporte tutor exige usuario_id y respeta el campus', function () {
    $admin = User::factory()->admin()->create();
    $tutor = tutorAprobadoEn($admin->campus_id, 'Tutor Local');
    $alumno = User::factory()->create(['campus_id' => $admin->campus_id]);
    Tutoria::factory()->estado('COMPLETADA')->create(['tutor_id' => $tutor->id, 'estudiante_id' => $alumno->id]);
    $ajeno = tutorAprobadoEn(Campus::where('nombre', 'San Pedro y San Pablo')->value('id'));
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/reportes/tutor?formato=csv')->assertUnprocessable();
    $this->getJson("/api/v1/admin/reportes/tutor?formato=csv&usuario_id={$ajeno->id}")->assertNotFound();
    $filas = filasDelCsv($this->get("/api/v1/admin/reportes/tutor?formato=csv&usuario_id={$tutor->id}")->assertOk());
    expect($filas)->toContain(['Resumen', 'Tutorías completadas', '1'])
        ->and(collect($filas)->where(0, 'Completadas por mes'))->toHaveCount(6);
});

test('los reportes validan tipo, formato y permisos', function () {
    $this->getJson('/api/v1/admin/reportes/resumen?formato=csv')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/v1/admin/reportes/resumen?formato=csv')->assertForbidden();

    Sanctum::actingAs(User::factory()->validador()->create());
    $this->getJson('/api/v1/admin/reportes/resumen?formato=csv')->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson('/api/v1/admin/reportes/inventado?formato=csv')->assertNotFound();
    $this->getJson('/api/v1/admin/reportes/resumen')->assertUnprocessable();
    $this->getJson('/api/v1/admin/reportes/resumen?formato=xlsx')->assertUnprocessable();
});

test('el servicio rechaza un tipo desconocido y arma los filtros visibles', function () {
    $admin = User::factory()->admin()->create();
    $servicio = app(ReporteService::class);

    expect(fn () => $servicio->generar($admin, 'otro'))->toThrow(NotFoundHttpException::class);
    $reporte = $servicio->generar($admin, 'bitacora', ['tipo_evento' => 'PRUEBA', 'orden' => 'asc', 'buscar' => '', 'desde' => null]);
    expect($reporte['filtros'])->toBe(['Orden' => 'Más antiguos primero', 'Evento' => 'PRUEBA']);
});

test('la ruta web de reportes descarga el CSV al admin y se niega a los demás', function () {
    $this->get('/admin/reportes/resumen?formato=csv')->assertRedirect();

    $this->actingAs(User::factory()->create())->get('/admin/reportes/resumen?formato=csv')->assertForbidden();

    $admin = User::factory()->admin()->create();
    $respuesta = $this->actingAs($admin)->get('/admin/reportes/resumen?formato=csv')->assertOk();
    expect($respuesta->headers->get('Content-Disposition'))->toContain('attachment');
    $this->actingAs($admin)->get('/admin/reportes/programa?formato=csv')->assertForbidden();
    $this->actingAs($admin)->get('/admin/reportes/inventado?formato=csv')->assertNotFound();
});

test('los reportes en PDF se descargan', function (string $tipo) {
    Sanctum::actingAs(User::factory()->admin()->create());

    $respuesta = $this->get("/api/v1/admin/reportes/{$tipo}?formato=pdf")->assertOk();
    expect($respuesta->headers->get('Content-Type'))->toContain('application/pdf')
        ->and($respuesta->headers->get('Content-Disposition'))->toContain('.pdf')
        ->and(str_starts_with($respuesta->getContent(), '%PDF'))->toBeTrue();
})->with(['resumen', 'bitacora', 'no-realizadas', 'evaluaciones'])
    ->skip(! class_exists(Pdf::class), 'dompdf sin instalar');

test('la vista del PDF muestra marca, filtros y tabla', function () {
    $html = view('reportes.pdf', [
        'reporte' => ['titulo' => 'Bitácora', 'filtros' => ['Evento' => 'PRUEBA'], 'columnas' => ['Id', 'Detalle'], 'filas' => [[1, 'Algo & más']]],
        'generado' => '08/12/2026 10:00',
        'alcance' => 'Campus San Isidro',
    ])->render();

    expect($html)->toContain('Magnus Academy')->toContain('Evento: PRUEBA')->toContain('Algo &amp; más')->toContain('San Isidro');
});

test('el PDF de programa dice que abarca todos los campus', function () {
    $principal = User::factory()->adminPrincipal()->create(['campus_id' => Campus::first()->id]);

    expect(app(ReporteService::class)->generar($principal, 'programa')['alcance'])->toBe('Todos los campus')
        ->and(app(ReporteService::class)->generar($principal, 'resumen')['alcance'])->toBe('Campus '.$principal->campus->nombre);
});
