<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function usarBaseRolesAislada(Closure $accion): void
{
    $original = DB::getDefaultConnection();
    config(['database.connections.migracion_roles' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:'])]);
    DB::purge('migracion_roles');
    DB::setDefaultConnection('migracion_roles');

    try {
        $accion();
    } finally {
        DB::setDefaultConnection($original);
        DB::purge('migracion_roles');
    }
}

test('la migración convierte OBSERVADOR existente en ADMIN', function () {
    usarBaseRolesAislada(function () {
        Schema::create('users', function ($table) {
            $table->id();
            $table->enum('rol', ['ESTUDIANTE', 'ADMIN', 'OBSERVADOR'])->default('ESTUDIANTE');
        });
        $id = DB::table('users')->insertGetId(['rol' => 'OBSERVADOR']);

        (require database_path('migrations/2026_12_02_000001_quitar_rol_observador.php'))->up();

        expect(DB::table('users')->where('id', $id)->value('rol'))->toBe('ADMIN');
    });
});

test('la migración vuelve normales a estudiantes con es_validador y elimina la columna', function () {
    usarBaseRolesAislada(function () {
        Schema::create('users', function ($table) {
            $table->id();
            $table->enum('rol', ['ESTUDIANTE', 'ADMIN'])->default('ESTUDIANTE');
            $table->boolean('es_validador')->default(false);
        });
        $id = DB::table('users')->insertGetId(['rol' => 'ESTUDIANTE', 'es_validador' => true]);

        (require database_path('migrations/2026_12_02_000002_validador_como_rol.php'))->up();

        expect(DB::table('users')->where('id', $id)->value('rol'))->toBe('ESTUDIANTE')
            ->and(Schema::hasColumn('users', 'es_validador'))->toBeFalse();
    });
});
