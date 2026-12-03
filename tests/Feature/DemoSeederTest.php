<?php

use App\Models\Campus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    // El admin principal sale del .env; aquí se fija para no depender de la máquina.
    $entorno = $_ENV;
    $servidor = $_SERVER;
    foreach (['ADMIN_PRINCIPAL_EMAIL' => 'principal@unicah.edu', 'ADMIN_PRINCIPAL_PASSWORD' => 'clave-principal-de-prueba', 'ADMIN_PRINCIPAL_CAMPUS' => 'San Isidro'] as $clave => $valor) {
        $_ENV[$clave] = $_SERVER[$clave] = $valor;
    }

    try {
        $this->seed(DatabaseSeeder::class);
    } finally {
        $_ENV = $entorno;
        $_SERVER = $servidor;
    }
});

function sembrarDemo($test, string $clave = 'clave-local-de-prueba'): void
{
    $entorno = $_ENV;
    $servidor = $_SERVER;
    $_ENV['DEMO_PASSWORD'] = $_SERVER['DEMO_PASSWORD'] = $clave;

    try {
        $test->seed(DemoSeeder::class);
    } finally {
        $_ENV = $entorno;
        $_SERVER = $servidor;
    }
}

test('cargar la demo dos veces conserva los conteos aunque cambie la semana', function () {
    $tablas = ['users', 'perfil_tutor', 'tutor_materias', 'disponibilidad', 'tutorias', 'evaluaciones', 'tutorias_no_realizadas', 'citaciones', 'solicitudes_foto', 'solicitudes_edicion_perfil', 'validaciones_cuenta', 'bitacora'];
    $conteos = fn () => array_map(fn ($tabla) => DB::table($tabla)->count(), $tablas);
    sembrarDemo($this);
    $primera = $conteos();
    expect($primera)->not->toBe(array_fill(0, count($tablas), 0));
    $this->travel(8)->days();
    sembrarDemo($this);
    expect($conteos())->toBe($primera);
    Storage::disk('public')->assertExists('fotos/demo-cuenta.png');
});

test('la demo carga las cuentas por campus, perfil y estado previstos', function () {
    sembrarDemo($this);
    foreach ([
        ['San Isidro', 3, 2, 6, 3, 1, 9],
        ['San Pedro y San Pablo', 1, 1, 3, 2, 0, 2],
    ] as [$nombre, $admins, $validadores, $estudiantes, $pendientes, $rechazadas, $tutores]) {
        $cuentas = User::where('campus_id', Campus::where('nombre', $nombre)->value('id'))
            ->where('email', 'like', '%@demo.unicah.edu');
        expect((clone $cuentas)->where('rol', 'ADMIN')->count())->toBe($admins)
            ->and((clone $cuentas)->where('rol', 'VALIDADOR')->count())->toBe($validadores)
            ->and((clone $cuentas)->where('rol', 'ESTUDIANTE')->where('estado_cuenta', 'APROBADA')
                ->whereDoesntHave('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))->count())->toBe($estudiantes)
            ->and((clone $cuentas)->where('estado_cuenta', 'PENDIENTE')->whereNotNull('foto_url')->distinct()->count('revision_solicitada_at'))->toBe($pendientes)
            ->and((clone $cuentas)->where('estado_cuenta', 'RECHAZADA')->count())->toBe($rechazadas)
            ->and((clone $cuentas)->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'APROBADO'))->has('materias')->has('disponibilidad')->count())->toBe($tutores)
            ->and((clone $cuentas)->whereHas('perfilTutor', fn ($q) => $q->where('estado', 'PENDIENTE'))->count())->toBe(1);
        foreach ($cuentas->get() as $cuenta) {
            expect($cuenta->numero_cuenta)->toMatch('/^\d{13}$/');
            expect(Hash::check('clave-local-de-prueba', $cuenta->password))->toBeTrue();
        }
    }
    $rechazada = User::where('email', 'rechazada.isidro@demo.unicah.edu')->sole();
    $this->assertDatabaseHas('validaciones_cuenta', ['user_id' => $rechazada->id, 'resultado' => 'RECHAZADA', 'categoria_motivo' => 'FOTO']);
    $this->assertDatabaseCount('solicitudes_foto', 1);
    $this->assertDatabaseHas('solicitudes_foto', ['estado' => 'PENDIENTE']);
});

test('sin clave de demostración no hay cuentas ni archivos demo', function () {
    $conteo = User::count();
    sembrarDemo($this, '');
    $this->assertDatabaseCount('users', $conteo);
    Storage::disk('public')->assertMissing('fotos/demo-cuenta.png');
});

test('el admin demo ve un resumen con datos y solo las cuentas de su sede', function () {
    sembrarDemo($this);
    Sanctum::actingAs(User::where('email', 'admin.isidro@demo.unicah.edu')->sole());
    $this->getJson('/api/v1/admin/resumen')->assertOk()
        ->assertJsonPath('data.contadores.postulaciones_pendientes', 1)
        ->assertJsonPath('data.contadores.fotos_pendientes', 1);
    $this->getJson('/api/v1/admin/cuentas')->assertOk()->assertJsonCount(3, 'data')
        ->assertJsonMissing(['email' => 'pendiente1.pedro@demo.unicah.edu']);
});

test('el validador demo recibe solo estudiantes pendientes de su campus', function () {
    sembrarDemo($this);
    Sanctum::actingAs(User::where('email', 'validador.pedro@demo.unicah.edu')->sole());
    $this->getJson('/api/v1/admin/cuentas?estado=APROBADA')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('data.0.estado_cuenta', 'PENDIENTE')
        ->assertJsonPath('data.1.estado_cuenta', 'PENDIENTE')
        ->assertJsonPath('data.0.campus.nombre', 'San Pedro y San Pablo')
        ->assertJsonPath('data.1.campus.nombre', 'San Pedro y San Pablo');
});

test('las tutorías demo usan estados válidos y notas de uno a cinco', function () {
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
    $this->assertDatabaseHas('tutorias_no_realizadas', ['tipo' => 'NO_ASISTIO_TUTOR', 'revisado_at' => null]);
    $this->assertDatabaseHas('tutorias_no_realizadas', ['tipo' => 'CANCELADA_ESTUDIANTE', 'motivo_para_admin' => 'Choque con otra actividad académica.']);
    $this->assertDatabaseCount('citaciones', 1);
    $this->assertDatabaseHas('bitacora', ['tipo_evento' => 'INASISTENCIA_REPORTADA', 'requiere_atencion' => true]);
});

test('la demo usa cuentas VALIDADOR separadas y prepara acciones recientes', function () {
    sembrarDemo($this);
    $validador = User::where('email', 'validador.isidro@demo.unicah.edu')->sole();
    expect($validador->rol)->toBe('VALIDADOR')->and($validador->esValidador())->toBeTrue();
    $this->assertDatabaseHas('users', ['email' => 'validador.inactivo.isidro@demo.unicah.edu', 'rol' => 'VALIDADOR', 'activo' => false]);
    $this->assertDatabaseHas('users', ['email' => 'rectora.isidro@demo.unicah.edu', 'rol' => 'ADMIN']);
    $this->assertDatabaseHas('users', ['email' => 'admin.inactivo.isidro@demo.unicah.edu', 'rol' => 'ADMIN', 'activo' => false]);
    $edicion = \App\Models\SolicitudEdicionPerfil::where('user_id', User::where('email', 'estudiante2.isidro@demo.unicah.edu')->value('id'))->sole();
    expect($edicion->estado)->toBe('PENDIENTE')->and($edicion->cambios)->toHaveKey('numero_cuenta');
    $estudiante = User::where('email', 'estudiante1.isidro@demo.unicah.edu')->sole();
    $this->assertDatabaseHas('tutorias', ['estudiante_id' => $estudiante->id, 'estado' => 'CONFIRMADA', 'fecha' => today()->toDateString()]);
    $this->assertDatabaseHas('tutorias', ['tutor_id' => User::where('email', 'ana.martinez@demo.unicah.edu')->value('id'), 'estado' => 'CONFIRMADA', 'fecha' => today()->toDateString()]);
    expect(User::where('email', 'like', 'pendiente%@demo.unicah.edu')->where('name', 'like', '%Solicitud%')->count())->toBe(0);
});

test('la demo permite comparar campus y tiene comentarios para Evaluaciones', function () {
    sembrarDemo($this);
    $principal = User::where('es_admin_principal', true)->firstOrFail();
    $estudiante = User::where('email', 'estudiante2.pedro@demo.unicah.edu')->firstOrFail();
    $tutoria = $estudiante->tutoriasComoEstudiante()->where('tema', 'Tutoría de comparación por campus')->firstOrFail();

    expect($principal->campus_id)->toBe(Campus::where('nombre', 'San Isidro')->value('id'));
    $this->assertDatabaseHas('evaluaciones', ['tutoria_id' => $tutoria->id, 'comentario' => 'Explicó con ejemplos sencillos.']);
    expect(Campus::whereHas('users.tutoriasComoEstudiante')->count())->toBeGreaterThanOrEqual(2);
});
