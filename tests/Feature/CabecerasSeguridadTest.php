<?php

test('la web y el API mandan las cabeceras de seguridad', function (string $ruta) {
    $this->get($ruta)
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('X-Powered-By');
})->with(['/login', '/api/v1/auth/registro/campus']);
