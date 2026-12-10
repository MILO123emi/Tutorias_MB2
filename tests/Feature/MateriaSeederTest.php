<?php

use App\Models\Materia;
use Database\Seeders\CarreraSeeder;
use Database\Seeders\MateriaSeeder;

test('el catálogo trae clases generales sin carrera y no repite clases', function () {
    $this->seed([CarreraSeeder::class, MateriaSeeder::class]);
    $this->seed(MateriaSeeder::class); // correrlo dos veces no duplica

    expect(Materia::count())->toBe(101)
        ->and(Materia::whereNull('carrera_id')->count())->toBe(11)
        ->and(Materia::where('nombre', 'Matemáticas')->count())->toBe(1)
        ->and(Materia::where('nombre', 'Matemáticas')->value('carrera_id'))->toBeNull()
        ->and(Materia::where('nombre', 'like', 'Práctica%')->exists())->toBeFalse()
        ->and(Materia::where('nombre', 'Física II')->exists())->toBeFalse();
});
