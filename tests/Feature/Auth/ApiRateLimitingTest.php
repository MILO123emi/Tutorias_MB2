<?php

dataset('rutas públicas de autenticación', [
    'login' => ['POST', 'login', 10],
    'enviar registro' => ['POST', 'registro/enviar-codigo', 10],
    'verificar registro' => ['POST', 'registro/verificar-codigo', 20],
    'completar registro' => ['POST', 'registro/completar', 10],
    'carreras' => ['GET', 'registro/carreras', 30],
    'enviar recuperación' => ['POST', 'recuperar/enviar-codigo', 10],
    'restablecer contraseña' => ['POST', 'recuperar/restablecer', 20],
]);

test('cada ruta pública conserva su límite sin bloquear las demás', function (string $metodo, string $ruta, int $limite) {
    $this->freezeTime();
    $datos = ['email' => 'invalido', 'correo' => 'invalido'];
    $url = '/api/v1/auth/'.$ruta;
    $estado = $metodo === 'GET' ? 200 : 422;

    foreach (range(1, $limite) as $intento) {
        $this->json($metodo, $url, $datos)->assertStatus($estado);
    }

    $this->json($metodo, $url, $datos)
        ->assertTooManyRequests()
        ->assertExactJson(['message' => 'Demasiados intentos. Espera un momento.'])
        ->assertHeader('Retry-After');

    foreach ([
        'login', 'registro/enviar-codigo', 'registro/verificar-codigo',
        'registro/completar', 'registro/carreras',
        'recuperar/enviar-codigo', 'recuperar/restablecer',
    ] as $otraRuta) {
        if ($otraRuta === $ruta) {
            continue;
        }

        $esCatalogo = $otraRuta === 'registro/carreras';
        $this->json($esCatalogo ? 'GET' : 'POST', '/api/v1/auth/'.$otraRuta, $datos)
            ->assertStatus($esCatalogo ? 200 : 422);
    }

    $this->travel(61)->seconds();
    $this->json($metodo, $url, $datos)->assertStatus($estado);
})->with('rutas públicas de autenticación');

test('el límite distingue correo e IP y normaliza el correo', function (string $ruta, string $campo, int $limite) {
    $this->freezeTime();
    $url = '/api/v1/auth/'.$ruta;

    foreach (range(1, $limite) as $intento) {
        $this->postJson($url, [$campo => 'primero'])->assertUnprocessable();
    }

    $this->postJson($url, [$campo => ' PRIMERO '])->assertTooManyRequests();
    $this->postJson($url, [$campo => 'segundo'])->assertUnprocessable();

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
        ->postJson($url, [$campo => 'primero'])->assertUnprocessable();
})->with([
    'login' => ['login', 'email', 10],
    'enviar registro' => ['registro/enviar-codigo', 'correo', 10],
    'verificar registro' => ['registro/verificar-codigo', 'correo', 20],
    'enviar recuperación' => ['recuperar/enviar-codigo', 'correo', 10],
    'restablecer contraseña' => ['recuperar/restablecer', 'correo', 20],
]);
