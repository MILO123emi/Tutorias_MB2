<?php

use App\Models\Campus;
use App\Models\Carrera;
use App\Models\CodigoVerificacion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function campusRegistroToken(string $correo): string
{
    $token = Str::random(64);
    CodigoVerificacion::create([
        'correo' => $correo,
        'tipo' => 'VERIFICAR_CORREO',
        'codigo_hash' => Hash::make('123456'),
        'intentos' => 0,
        'expira_at' => now()->addMinutes(15),
        'usado_at' => now(),
        'ultimo_envio_at' => now(),
        'token_registro_hash' => hash('sha256', $token),
        'token_registro_expira_at' => now()->addMinutes(30),
    ]);

    return $token;
}

function campusDatosRegistro(string $correo, string $cuenta, int $campus, bool $conFoto = true): array
{
    return array_filter([
        'registro_token' => campusRegistroToken($correo),
        'name' => 'Estudiante de prueba',
        'carrera_id' => Carrera::factory()->create()->id,
        'telefono' => '99998888',
        'password' => 'ClaveNueva123',
        'password_confirmation' => 'ClaveNueva123',
        'campus_id' => $campus,
        'numero_cuenta' => $cuenta,
        'foto' => $conFoto ? UploadedFile::fake()->image('foto.jpg') : null,
    ], fn ($valor) => $valor !== null);
}

test('registro rechaza números de cuenta que no tengan trece dígitos', function (string $numero) {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    $this->postJson('/api/v1/auth/registro/completar', campusDatosRegistro('cuenta@unicah.edu', $numero, $campus->id))
        ->assertUnprocessable()->assertJsonValidationErrors('numero_cuenta');
})->with(['doce dígitos' => ['123456789012'], 'catorce dígitos' => ['12345678901234']]);

test('registro rechaza número repetido, campus inactivo y foto ausente', function () {
    $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
    User::factory()->create(['numero_cuenta' => '1234567890123']);
    $this->postJson('/api/v1/auth/registro/completar', campusDatosRegistro('repetido@unicah.edu', '1234567890123', $campus->id))
        ->assertUnprocessable()->assertJsonValidationErrors('numero_cuenta');

    $campus->update(['activo' => false]);
    $this->postJson('/api/v1/auth/registro/completar', campusDatosRegistro('inactivo@unicah.edu', '1234567890124', $campus->id))
        ->assertUnprocessable()->assertJsonValidationErrors('campus_id');

    $campus->update(['activo' => true]);
    $this->postJson('/api/v1/auth/registro/completar', campusDatosRegistro('sin-foto@unicah.edu', '1234567890125', $campus->id, false))
        ->assertUnprocessable()->assertJsonValidationErrors('foto');
});
