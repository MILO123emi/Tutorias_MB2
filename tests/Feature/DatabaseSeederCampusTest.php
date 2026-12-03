<?php

use App\Models\Campus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('DatabaseSeeder crea admin, estudiante y tutores de prueba aprobados en San Isidro', function () {
    $variables = [
        'ADMIN_EMAIL' => 'admin-seeder-test@unicah.edu',
        'ADMIN_PASSWORD' => 'clave-admin-test',
        'ADMIN_PRINCIPAL_EMAIL' => 'principal-seeder-test@unicah.edu',
        'ADMIN_PRINCIPAL_PASSWORD' => 'clave-principal-test',
        'ESTUDIANTE_PRUEBA_EMAIL' => 'estudiante@unicah.edu',
        'ESTUDIANTE_PRUEBA_PASSWORD' => 'clave-estudiante-test',
    ];
    $estadoAnterior = [];

    foreach ($variables as $nombre => $valor) {
        $estadoAnterior[$nombre] = [
            'env' => $_ENV[$nombre] ?? null,
            'server' => $_SERVER[$nombre] ?? null,
            'process' => getenv($nombre),
        ];
        $_ENV[$nombre] = $valor;
        $_SERVER[$nombre] = $valor;
        putenv("{$nombre}={$valor}");
    }

    try {
        $this->app->detectEnvironment(fn () => 'local');
        $this->seed(DatabaseSeeder::class);

        $campusId = Campus::where('nombre', 'San Isidro')->value('id');
        $correos = [
            'admin-seeder-test@unicah.edu',
            'estudiante@unicah.edu',
            'ana.martinez@unicah.edu',
            'carlos.reyes@unicah.edu',
            'maria.lopez@unicah.edu',
            'jose.mejia@unicah.edu',
            'daniela.banegas@unicah.edu',
            'luis.castillo@unicah.edu',
            'gabriela.flores@unicah.edu',
            'kevin.hernandez@unicah.edu',
            'valeria.zelaya@unicah.edu',
        ];

        expect(User::whereIn('email', $correos)->where('estado_cuenta', 'APROBADA')->where('campus_id', $campusId)->count())
            ->toBe(count($correos));
    } finally {
        $this->app->detectEnvironment(fn () => 'testing');
        foreach ($estadoAnterior as $nombre => $anterior) {
            if ($anterior['env'] === null) {
                unset($_ENV[$nombre]);
            } else {
                $_ENV[$nombre] = $anterior['env'];
            }
            if ($anterior['server'] === null) {
                unset($_SERVER[$nombre]);
            } else {
                $_SERVER[$nombre] = $anterior['server'];
            }
            if ($anterior['process'] === false) {
                putenv($nombre);
            } else {
                putenv("{$nombre}={$anterior['process']}");
            }
        }
    }
});
