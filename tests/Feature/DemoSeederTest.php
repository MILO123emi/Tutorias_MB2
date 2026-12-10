<?php

use App\Models\Campus;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\SolicitudEdicionPerfil;
use App\Models\Sugerencia;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
});

/** Corre un seeder con variables de entorno fijas, para no depender del .env de la máquina. */
function sembrarCon($test, string $seeder, array $variables): void
{
    $entorno = $_ENV;
    $servidor = $_SERVER;
    foreach ($variables as $clave => $valor) {
        $_ENV[$clave] = $_SERVER[$clave] = $valor;
    }

    try {
        $test->seed($seeder);
    } finally {
        $_ENV = $entorno;
        $_SERVER = $servidor;
    }
}

function sembrarDemo($test, string $clave = 'clave-local-de-prueba'): void
{
    sembrarCon($test, DemoSeeder::class, [
        'DEMO_PASSWORD' => $clave,
        'ADMIN_PRINCIPAL_EMAIL' => 'principal@unicah.edu',
        'ADMIN_PRINCIPAL_PASSWORD' => 'clave-principal-de-prueba',
        'ADMIN_PRINCIPAL_CAMPUS' => 'San Isidro',
    ]);
}

function tutoresDemo()
{
    return User::where('email', 'like', '%@demo.unicah.edu')
        ->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'));
}

test('cargar la demo dos veces conserva los conteos aunque cambie la semana', function () {
    $tablas = ['users', 'carreras', 'materias', 'perfil_tutor', 'tutor_materias', 'disponibilidad', 'tutorias', 'evaluaciones', 'tutorias_no_realizadas', 'citaciones', 'solicitudes_foto', 'solicitudes_edicion_perfil', 'validaciones_cuenta', 'sugerencias', 'bitacora'];
    $conteos = fn () => array_map(fn ($tabla) => DB::table($tabla)->count(), $tablas);
    sembrarDemo($this);
    $primera = $conteos();
    expect($primera)->not->toBe(array_fill(0, count($tablas), 0));
    $this->travel(8)->days();
    sembrarDemo($this);
    expect($conteos())->toBe($primera);
    Storage::disk('public')->assertExists('fotos/demo-cuenta.png');
});

test('la demo carga sobre una base con cuentas demo de otra versión sin repetir números de cuenta', function () {
    // Una cuenta que ya no existe en la demo actual ocupa un número que el seeder daría a otra.
    User::factory()->create(['email' => 'rectora.isidro@demo.unicah.edu', 'numero_cuenta' => '9900000000002']);

    sembrarDemo($this);

    expect(User::where('email', 'rectora.isidro@demo.unicah.edu')->value('numero_cuenta'))->toBe('9900000000002')
        ->and(User::whereNotNull('numero_cuenta')->count())
        ->toBe(User::whereNotNull('numero_cuenta')->distinct()->count('numero_cuenta'));
});

test('la demo trae 10 clases con código y carrera, y las carreras que usa con código, sin el catálogo real de materias', function () {
    sembrarDemo($this);

    expect(Materia::count())->toBe(10)
        ->and(Materia::whereNull('codigo')->orWhereNull('carrera_id')->count())->toBe(0);
    foreach (Materia::with('carrera')->get() as $clase) {
        expect($clase->codigo)->toMatch('/^[A-Z0-9]+-[A-Z0-9]+$/')->and($clase->carrera)->not->toBeNull()->and($clase->carrera->codigo)->not->toBeNull();
    }
    $this->assertDatabaseHas('materias', ['codigo' => 'ESG1-ES101', 'nombre' => 'Español']);
    $this->assertDatabaseHas('carreras', ['codigo' => 'ING-SIS', 'nombre' => 'Ingeniería en Ciencias de la Computación']);
    expect(Schema::hasTable('facultades'))->toBeTrue();
});

test('la demo no duplica clases si el catálogo real ya estaba cargado', function () {
    sembrarCon($this, DatabaseSeeder::class, [
        'ADMIN_PRINCIPAL_EMAIL' => 'principal@unicah.edu', 'ADMIN_PRINCIPAL_PASSWORD' => 'clave-principal-de-prueba', 'ADMIN_PRINCIPAL_CAMPUS' => 'San Isidro',
    ]);
    $antes = Materia::count();
    sembrarDemo($this);

    // Las clases de ejemplo que ya existían solo reciben su código; las demás se crean.
    expect(Materia::count())->toBeGreaterThanOrEqual($antes)->and(Materia::whereNotNull('codigo')->count())->toBe(10);
    expect(Materia::where('codigo', 'ESG1-ES101')->count())->toBe(1);
});

test('la demo trae 10 tutores en 4 campus, cada uno con 1 a 3 clases de su carrera y horario', function () {
    sembrarDemo($this);

    $tutores = tutoresDemo()->with('materias')->get();
    expect($tutores)->toHaveCount(10)->and($tutores->pluck('campus_id')->unique())->toHaveCount(4);
    foreach ($tutores as $tutor) {
        expect($tutor->materias->count())->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(3);
        expect($tutor->materias->pluck('carrera_id')->unique()->all())->toBe([$tutor->carrera_id]);
        expect($tutor->disponibilidad()->count())->toBeGreaterThan(0);
        expect(PerfilTutor::where('user_id', $tutor->id)->value('aprobado_por'))->not->toBeNull();
    }
    expect($tutores->pluck('campus_id')->countBy()->sort()->values()->all())->toBe([2, 2, 3, 3]);
});

test('la demo trae un admin de campus activo en cada campus con tutores y el principal aparte', function () {
    sembrarDemo($this);

    $campusConTutores = tutoresDemo()->pluck('campus_id')->unique();
    foreach ($campusConTutores as $campusId) {
        expect(User::where(['rol' => 'ADMIN', 'campus_id' => $campusId, 'activo' => true, 'es_admin_principal' => false])
            ->where('email', 'like', '%@demo.unicah.edu')->count())->toBe(1);
    }
    expect(User::where('es_admin_principal', true)->count())->toBe(1);
});

test('la demo trae 10 estudiantes aprobados repartidos en los mismos campus', function () {
    sembrarDemo($this);

    $estudiantes = User::where('email', 'like', '%@demo.unicah.edu')->where('rol', 'ESTUDIANTE')
        ->where('estado_cuenta', 'APROBADA')->where('activo', true)
        ->whereDoesntHave('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))->get();
    expect($estudiantes)->toHaveCount(10)
        ->and($estudiantes->pluck('campus_id')->unique()->sort()->values()->all())->toBe(tutoresDemo()->pluck('campus_id')->unique()->sort()->values()->all());
    foreach (User::where('email', 'like', '%@demo.unicah.edu')->get() as $cuenta) {
        expect($cuenta->numero_cuenta)->toMatch('/^\d{13}$/');
        expect(Hash::check('clave-local-de-prueba', $cuenta->password))->toBeTrue();
    }
});

test('la demo conserva lo mínimo para probar validación, solicitudes y buzón', function () {
    sembrarDemo($this);

    expect(User::where('rol', 'VALIDADOR')->where('activo', true)->pluck('campus_id')->unique())->toHaveCount(2);
    expect(User::where('estado_cuenta', 'PENDIENTE')->whereNotNull('foto_url')->count())->toBe(2);
    expect(User::where('estado_cuenta', 'RECHAZADA')->count())->toBe(1);
    $this->assertDatabaseHas('users', ['email' => 'validador.inactivo.isidro@demo.unicah.edu', 'rol' => 'VALIDADOR', 'activo' => false]);
    $this->assertDatabaseHas('users', ['email' => 'admin.inactivo.isidro@demo.unicah.edu', 'rol' => 'ADMIN', 'activo' => false]);
    $rechazada = User::where('email', 'rechazada.isidro@demo.unicah.edu')->sole();
    $this->assertDatabaseHas('validaciones_cuenta', ['user_id' => $rechazada->id, 'resultado' => 'RECHAZADA', 'categoria_motivo' => 'FOTO']);
    $this->assertDatabaseCount('solicitudes_foto', 1);
    $this->assertDatabaseHas('solicitudes_foto', ['estado' => 'PENDIENTE']);
    $edicion = SolicitudEdicionPerfil::sole();
    expect($edicion->estado)->toBe('PENDIENTE')->and($edicion->cambios)->toHaveKey('numero_cuenta');
    expect(PerfilTutor::where('estado', 'PENDIENTE')->count())->toBe(2);

    expect(Sugerencia::where('tipo', 'SUGERENCIA')->count())->toBe(1)->and(Sugerencia::where('tipo', 'QUEJA')->count())->toBe(1);
    $queja = Sugerencia::where('tipo', 'QUEJA')->sole();
    expect($queja->tutoria_id)->not->toBeNull()->and($queja->campus_id)->toBe($queja->autor->campus_id)->and($queja->estado)->toBe('ABIERTA');
});

test('sin clave de demostración no hay cuentas ni archivos demo', function () {
    $conteo = User::count();
    sembrarDemo($this, '');
    $this->assertDatabaseCount('users', $conteo);
    expect(Carrera::whereNotNull('codigo')->count())->toBe(0);
    Storage::disk('public')->assertMissing('fotos/demo-cuenta.png');
});

test('el admin demo ve un resumen con datos y solo las cuentas de su sede', function () {
    sembrarDemo($this);
    Sanctum::actingAs(User::where('email', 'admin.isidro@demo.unicah.edu')->sole());
    $this->getJson('/api/v1/admin/resumen')->assertOk()
        ->assertJsonPath('data.contadores.postulaciones_pendientes', 1)
        ->assertJsonPath('data.contadores.fotos_pendientes', 1);
    $this->getJson('/api/v1/admin/cuentas')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'pendiente1.isidro@demo.unicah.edu')
        ->assertJsonMissing(['email' => 'pendiente1.pedro@demo.unicah.edu']);
});

test('el validador demo recibe solo estudiantes pendientes de su campus', function () {
    sembrarDemo($this);
    Sanctum::actingAs(User::where('email', 'validador.pedro@demo.unicah.edu')->sole());
    $this->getJson('/api/v1/admin/cuentas?estado=APROBADA')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.estado_cuenta', 'PENDIENTE')
        ->assertJsonPath('data.0.campus.nombre', 'San Pedro y San Pablo');
});

test('las tutorías demo usan estados válidos, notas de uno a cinco y una sola no realizada', function () {
    sembrarDemo($this);
    $estudiante = User::where('email', 'estudiante2.isidro@demo.unicah.edu')->sole();
    $tutorias = $estudiante->tutoriasComoEstudiante();
    expect($tutorias->pluck('estado')->countBy()->sortKeys()->all())
        ->toBe(['CANCELADA_ESTUDIANTE' => 1, 'COMPLETADA' => 3, 'CONFIRMADA' => 5, 'NO_ASISTIO_TUTOR' => 1]);
    expect((clone $tutorias)->where('estado', 'CONFIRMADA')->whereDate('fecha', '>', today())->count())->toBe(4);
    expect((clone $tutorias)->where('estado', 'COMPLETADA')->whereDate('fecha', '<', today())->count())->toBe(3);
    $notas = DB::table('evaluaciones')->where('estudiante_id', $estudiante->id)->pluck('puntuacion');
    expect($notas)->toHaveCount(2);
    foreach ($notas as $nota) {
        expect($nota)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5);
    }
    $this->assertDatabaseCount('tutorias_no_realizadas', 1);
    $this->assertDatabaseHas('tutorias_no_realizadas', ['tipo' => 'NO_ASISTIO_TUTOR', 'revisado_at' => null]);
    $this->assertDatabaseCount('citaciones', 1);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'INASISTENCIA_REPORTADA', 'requiere_atencion' => true]);
    $this->assertDatabaseHas('evaluaciones', ['comentario' => 'Repasamos los ejercicios previstos.']);
});

test('la demo prepara tutorías de hoy para confirmar asistencia y reportar inasistencia', function () {
    sembrarDemo($this);
    $estudiante = User::where('email', 'estudiante1.isidro@demo.unicah.edu')->sole();
    $this->assertDatabaseHas('tutorias', ['estudiante_id' => $estudiante->id, 'estado' => 'CONFIRMADA', 'fecha' => today()->toDateString()]);
    $this->assertDatabaseHas('tutorias', ['tutor_id' => User::where('email', 'carlos.reyes@demo.unicah.edu')->value('id'), 'estado' => 'CONFIRMADA', 'fecha' => today()->toDateString()]);
});

test('la demo usa cuentas VALIDADOR separadas del rol ADMIN', function () {
    sembrarDemo($this);
    $validador = User::where('email', 'validador.isidro@demo.unicah.edu')->sole();
    expect($validador->rol)->toBe('VALIDADOR')->and($validador->esValidador())->toBeTrue();
});

test('la demo permite comparar campus y tiene comentarios para Evaluaciones', function () {
    sembrarDemo($this);
    $principal = User::where('es_admin_principal', true)->firstOrFail();

    expect($principal->campus_id)->toBe(Campus::where('nombre', 'San Isidro')->value('id'));
    expect(Campus::whereHas('users.tutoriasComoEstudiante', fn ($q) => $q->where('estado', 'COMPLETADA'))->count())->toBe(4);
    $this->assertDatabaseHas('evaluaciones', ['comentario' => 'Explicó con ejemplos sencillos.']);
});

test('la demo trae tutorías completadas en varias clases para tres tutores de campus distintos y un tutor sin ninguna', function () {
    sembrarDemo($this);
    $completadas = fn (string $correo) => DB::table('tutorias')->where('estado', 'COMPLETADA')
        ->where('tutor_id', User::where('email', $correo.'@demo.unicah.edu')->value('id'));

    $conClases = ['carlos.reyes' => 5, 'tutor1.pedro' => 4, 'tutor1.rosa' => 2];
    foreach ($conClases as $alias => $total) {
        expect((clone $completadas($alias))->count())->toBe($total)
            ->and((clone $completadas($alias))->distinct()->count('materia_id'))->toBeGreaterThanOrEqual(2);
    }
    expect(User::whereIn('email', array_map(fn ($a) => $a.'@demo.unicah.edu', array_keys($conClases)))->distinct()->count('campus_id'))->toBe(3)
        ->and($completadas('tutor2.sagrado')->count())->toBe(0);
    // Las confirmadas, canceladas y no realizadas de un tutor no suman horas.
    expect(DB::table('tutorias')->where('tutor_id', User::where('email', 'carlos.reyes@demo.unicah.edu')->value('id'))->count())
        ->toBeGreaterThan($completadas('carlos.reyes')->count());
});

test('la demo conserva los códigos reales de carreras y clases existentes', function () {
    sembrarDemo($this);
    $carrera = Carrera::where('nombre', 'Psicología')->firstOrFail();
    $materia = Materia::where('nombre', 'Español')->where('carrera_id', $carrera->id)->firstOrFail();
    $carrera->update(['codigo' => 'PSI-REAL']);
    $materia->update(['codigo' => 'ESP-REAL']);
    $cantidad = Materia::count();

    sembrarDemo($this);

    expect($carrera->fresh()->codigo)->toBe('PSI-REAL');
    expect($materia->fresh()->codigo)->toBe('ESP-REAL');
    expect(Materia::count())->toBe($cantidad);
    expect(User::where('email', 'ana.martinez@demo.unicah.edu')->firstOrFail()->materias()->whereKey($materia->id)->exists())->toBeTrue();
});
