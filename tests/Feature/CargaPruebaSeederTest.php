<?php

use App\Models\Aviso;
use App\Models\Evaluacion;
use App\Models\PerfilTutor;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Database\Seeders\CargaPruebaSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

/** Siembra con variables de entorno fijas y las restaura al terminar. */
function sembrarCarga($test, string ...$seeders): void
{
    $entorno = $_ENV;
    $servidor = $_SERVER;
    foreach ([
        'DEMO_PASSWORD' => 'clave-local-de-prueba',
        'ADMIN_PRINCIPAL_EMAIL' => 'principal@unicah.edu',
        'ADMIN_PRINCIPAL_PASSWORD' => 'clave-principal-de-prueba',
        'ADMIN_PRINCIPAL_CAMPUS' => 'San Isidro',
    ] as $clave => $valor) {
        $_ENV[$clave] = $_SERVER[$clave] = $valor;
    }

    try {
        foreach ($seeders as $seeder) {
            $test->seed($seeder);
        }
    } finally {
        $_ENV = $entorno;
        $_SERVER = $servidor;
    }
}

it('no hace nada sin la demo cargada', function () {
    sembrarCarga($this, CargaPruebaSeeder::class);

    expect(Tutoria::count())->toBe(0)
        ->and(User::where('email', 'like', '%@demo.unicah.edu')->count())->toBe(0);
});

it('agrega estudiantes, tutorías en todos los estados y datos para cada pantalla', function () {
    sembrarCarga($this, DemoSeeder::class, CargaPruebaSeeder::class);

    $estudiantes = User::where('email', 'like', 'prueba%@demo.unicah.edu')->get();
    expect($estudiantes)->toHaveCount(32)
        ->and($estudiantes->every(fn (User $u) => $u->rol === 'ESTUDIANTE' && $u->estado_cuenta === 'APROBADA'))->toBeTrue();

    $carga = Tutoria::whereIn('estudiante_id', $estudiantes->pluck('id'))->get();
    expect($carga->count())->toBeGreaterThanOrEqual(130)
        ->and($carga->pluck('estado')->unique()->sort()->values()->all())->toBe([
            'CANCELADA_ESTUDIANTE', 'CANCELADA_TUTOR', 'COMPLETADA', 'CONFIRMADA',
            'NO_ASISTIO_ESTUDIANTE', 'NO_ASISTIO_TUTOR', 'SIN_CONFIRMAR',
        ]);

    // Confirmadas solo a futuro; el resto solo en el pasado.
    expect($carga->where('estado', 'CONFIRMADA')->every(fn (Tutoria $t) => $t->fecha->gte(today())))->toBeTrue()
        ->and($carga->where('estado', '!=', 'CONFIRMADA')->every(fn (Tutoria $t) => $t->fecha->lt(today())))->toBeTrue();

    // Cubre unos tres meses hacia atrás.
    expect($carga->min('fecha')->lte(today()->subDays(75)))->toBeTrue();

    // Cada tutoría cae en un bloque del horario de su tutor y en una clase que el tutor da.
    foreach ($carga as $tutoria) {
        expect(DB::table('disponibilidad')->where([
            'tutor_id' => $tutoria->tutor_id, 'dia_semana' => $tutoria->fecha->isoWeekday(), 'hora_inicio' => $tutoria->hora_inicio,
        ])->exists())->toBeTrue()
            ->and(DB::table('tutor_materias')->where(['tutor_id' => $tutoria->tutor_id, 'materia_id' => $tutoria->materia_id])->exists())->toBeTrue();
    }

    $completadas = $carga->where('estado', 'COMPLETADA');
    expect($completadas->every(fn (Tutoria $t) => $t->asistencia_confirmada_at !== null))->toBeTrue()
        ->and(Evaluacion::whereIn('tutoria_id', $completadas->pluck('id'))->count())->toBeGreaterThan(intdiv($completadas->count(), 2));

    $noRealizadas = $carga->whereNotIn('estado', ['CONFIRMADA', 'COMPLETADA']);
    expect(TutoriaNoRealizada::whereIn('tutoria_id', $noRealizadas->pluck('id'))->count())->toBe($noRealizadas->count());

    expect(Aviso::count())->toBeGreaterThanOrEqual(4)
        ->and(Sugerencia::whereIn('estado', ['EN_REVISION', 'CERRADA'])->count())->toBeGreaterThanOrEqual(2)
        ->and(DB::table('notifications')->count())->toBeGreaterThan(0)
        ->and(DB::table('citaciones')->whereIn('tutoria_id', $carga->pluck('id'))->count())->toBeGreaterThan(0);
});

it('mantiene el promedio de cada tutor igual a sus evaluaciones', function () {
    sembrarCarga($this, DemoSeeder::class, CargaPruebaSeeder::class);

    foreach (PerfilTutor::where('estado', 'APROBADO')->where('total_calificaciones', '>', 0)->get() as $perfil) {
        $evaluaciones = Evaluacion::where('tutor_id', $perfil->user_id);
        expect($perfil->total_calificaciones)->toBe($evaluaciones->count())
            ->and((float) $perfil->promedio_calificacion)->toBe(round((float) $evaluaciones->avg('puntuacion'), 2));
    }
});

it('se puede repetir sin duplicar datos', function () {
    sembrarCarga($this, DemoSeeder::class, CargaPruebaSeeder::class);
    $antes = [Tutoria::count(), User::count(), Aviso::count(), Sugerencia::count(), DB::table('notifications')->count(), DB::table('citaciones')->count()];

    sembrarCarga($this, CargaPruebaSeeder::class);

    expect([Tutoria::count(), User::count(), Aviso::count(), Sugerencia::count(), DB::table('notifications')->count(), DB::table('citaciones')->count()])->toBe($antes);
});
