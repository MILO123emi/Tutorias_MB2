<?php

use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->carpeta = sys_get_temp_dir().'/tutorias_'.uniqid();
    mkdir($this->carpeta.'/manuales', 0777, true);
    config([
        'tutorias.apk_ruta' => $this->carpeta.'/magnus-academy.apk',
        'tutorias.manuales_ruta' => $this->carpeta.'/manuales',
    ]);
});

afterEach(function () {
    foreach (glob($this->carpeta.'/{,manuales/}*', GLOB_BRACE) as $archivo) {
        @unlink($archivo);
    }
    @rmdir($this->carpeta.'/manuales');
    @rmdir($this->carpeta);
});

test('descargar-app sirve el APK con su tipo MIME', function () {
    file_put_contents(config('tutorias.apk_ruta'), 'apk');

    $respuesta = $this->get('/descargar-app')->assertOk();

    expect($respuesta->headers->get('content-type'))->toContain('application/vnd.android.package-archive')
        ->and($respuesta->headers->get('content-disposition'))->toContain('magnus-academy.apk');
});

test('sin APK, descargar-app manda a la ayuda con un aviso', function () {
    $this->get('/descargar-app')
        ->assertRedirect('/ayuda')
        ->assertSessionHas('aviso', 'La aplicación estará disponible pronto.');
});

test('app/version responde con la versión y los enlaces', function () {
    $this->getJson('/api/v1/app/version')->assertOk()->assertExactJson([
        'version' => '1.1.0',
        'url' => url('/descargar-app'),
        'ayuda' => url('/ayuda'),
    ]);
});

test('/ayuda es pública, muestra el video en preparación y solo los manuales que existen', function () {
    config(['tutorias.video_tutorial_url' => '']);
    file_put_contents(config('tutorias.manuales_ruta').'/manual-tutor.pdf', 'pdf');

    $this->get('/ayuda')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Ayuda')
        ->where('videoUrl', null)
        ->where('apkDisponible', false)
        ->has('manuales', 1)
        ->where('manuales.0.rol', 'Tutor'));
});

test('/ayuda incrusta el video cuando hay enlace', function () {
    config(['tutorias.video_tutorial_url' => 'https://www.youtube.com/embed/abc']);

    $this->get('/ayuda')->assertInertia(fn (Assert $page) => $page->where('videoUrl', 'https://www.youtube.com/embed/abc'));
});
