<?php

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

uses(TestCase::class);

// Los formularios de la web y de la app dicen "Mínimo 8 caracteres": en producción debe ser igual.
it('pide 8 caracteres en producción, sin más requisitos', function (string $entorno) {
    app()->detectEnvironment(fn () => $entorno);

    $valida = fn (string $clave) => Validator::make(['clave' => $clave], ['clave' => Password::defaults()])->passes();

    expect($valida('abcdefgh'))->toBeTrue()
        ->and($valida('abcdefg'))->toBeFalse();
})->with(['production', 'local']);
