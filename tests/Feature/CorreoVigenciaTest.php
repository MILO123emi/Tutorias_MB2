<?php

use App\Mail\CodigoVerificacionMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

function usuarioConCorreoVencido(): User
{
    return User::factory()->create(['email_verified_at' => now()->subMonths(13)]);
}

// Pide el código de revalidación y devuelve el que se envió por correo.
function pedirCodigoDeRevalidacion(): string
{
    $codigo = null;
    test()->postJson('/api/v1/cuenta/correo/enviar-codigo')->assertOk();
    Mail::assertSent(CodigoVerificacionMail::class, function ($mail) use (&$codigo) {
        $codigo = $mail->codigo;

        return $mail->tipo === 'REVALIDAR_CORREO';
    });

    return $codigo;
}

test('el correo es vigente hasta cumplir la vigencia configurada', function () {
    expect(User::factory()->make(['email_verified_at' => now()->subMonths(11)])->correoVigente())->toBeTrue()
        ->and(User::factory()->make(['email_verified_at' => now()->subMonths(13)])->correoVigente())->toBeFalse()
        ->and(User::factory()->make(['email_verified_at' => null])->correoVigente())->toBeFalse();

    config(['tutorias.vigencia_correo_meses' => 6]);
    expect(User::factory()->make(['email_verified_at' => now()->subMonths(7)])->correoVigente())->toBeFalse();
});

test('la migración llena los correos sin confirmar con la fecha de hoy', function () {
    $usuario = User::factory()->create();
    $usuario->forceFill(['email_verified_at' => null])->save();

    (require database_path('migrations/2026_12_08_100000_agregar_revalidar_correo_a_codigos.php'))->up();

    expect($usuario->refresh()->email_verified_at)->not->toBeNull()
        ->and($usuario->correoVigente())->toBeTrue();
});

test('la API devuelve 403 CORREO_VENCIDO con el correo vencido', function () {
    Sanctum::actingAs(usuarioConCorreoVencido());

    $this->getJson('/api/v1/perfil')
        ->assertForbidden()
        ->assertJson(['codigo' => 'CORREO_VENCIDO', 'message' => 'Debe confirmar su correo, como cada año.']);
    $this->getJson('/api/v1/tutores')->assertForbidden()->assertJsonPath('codigo', 'CORREO_VENCIDO');
});

test('las rutas exentas siguen funcionando con el correo vencido', function () {
    $usuario = usuarioConCorreoVencido();
    Sanctum::actingAs($usuario);

    $this->getJson('/api/v1/auth/yo')->assertOk()
        ->assertJsonPath('usuario.correo_vigente', false)
        ->assertJsonPath('usuario.correo_verificado_en', $usuario->email_verified_at->toIso8601String());
    expect($this->deleteJson('/api/v1/dispositivos', ['token' => 'x'])->status())->not->toBe(403);
    $this->postJson('/api/v1/auth/logout')->assertOk();
});

test('un correo vigente no se bloquea', function () {
    Sanctum::actingAs(User::factory()->create(['email_verified_at' => now()->subMonths(2)]));

    $this->getJson('/api/v1/perfil')->assertOk();
    $this->getJson('/api/v1/auth/yo')->assertJsonPath('usuario.correo_vigente', true);
});

test('con el código correcto el correo se confirma y la cuenta vuelve a funcionar', function () {
    Mail::fake();
    $usuario = usuarioConCorreoVencido();
    Sanctum::actingAs($usuario);

    $codigo = pedirCodigoDeRevalidacion();

    $this->postJson('/api/v1/cuenta/correo/verificar', ['codigo' => $codigo])
        ->assertOk()
        ->assertJsonPath('usuario.correo_vigente', true);

    expect($usuario->refresh()->email_verified_at->isToday())->toBeTrue();
    $this->getJson('/api/v1/perfil')->assertOk();
});

test('con un código incorrecto el correo sigue vencido', function () {
    Mail::fake();
    $usuario = usuarioConCorreoVencido();
    Sanctum::actingAs($usuario);
    $codigo = pedirCodigoDeRevalidacion();
    $incorrecto = $codigo === '000000' ? '111111' : '000000';

    $this->postJson('/api/v1/cuenta/correo/verificar', ['codigo' => $incorrecto])
        ->assertUnprocessable()->assertJsonValidationErrors('codigo');
    $this->postJson('/api/v1/cuenta/correo/verificar', ['codigo' => 'abc'])->assertUnprocessable();

    expect($usuario->refresh()->correoVigente())->toBeFalse();
    $this->getJson('/api/v1/perfil')->assertForbidden();
});

test('en la web el correo vencido redirige a la pantalla de confirmación', function () {
    $this->actingAs(usuarioConCorreoVencido());

    $this->get('/dashboard')->assertRedirect(route('cuenta.correo'));
    $this->get('/estudiante/explorar')->assertRedirect('/cuenta/correo');
    $this->get('/settings/profile')->assertRedirect('/cuenta/correo');
    $this->get('/cuenta/correo')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('cuenta/Correo')->has('correo'));
});

test('en la web se pide y se escribe el código para confirmar', function () {
    Mail::fake();
    $usuario = usuarioConCorreoVencido();
    $this->actingAs($usuario);

    $this->post('/cuenta/correo/enviar-codigo')->assertSessionHasNoErrors();
    $codigo = null;
    Mail::assertSent(CodigoVerificacionMail::class, function ($mail) use (&$codigo) {
        $codigo = $mail->codigo;

        return true;
    });

    $this->post('/cuenta/correo/verificar', ['codigo' => $codigo === '000000' ? '111111' : '000000'])
        ->assertSessionHasErrors('codigo');
    $this->post('/cuenta/correo/verificar', ['codigo' => $codigo])->assertRedirect(route('dashboard'));

    expect($usuario->refresh()->correoVigente())->toBeTrue();
    $this->get('/cuenta/correo')->assertRedirect(route('dashboard'));
});

test('el envío del código anual muestra la dirección exacta por API y por web', function () {
    Mail::fake();
    $usuario = usuarioConCorreoVencido();
    Sanctum::actingAs($usuario);

    $this->postJson('/api/v1/cuenta/correo/enviar-codigo')->assertOk()
        ->assertJsonPath('correo', $usuario->email)
        ->assertJsonPath('message', "Enviamos el código a {$usuario->email}. Si no llega en unos minutos, revise la carpeta de spam y que el correo esté bien escrito.");

    $this->actingAs($usuario)->get('/cuenta/correo')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('cuenta/Correo')->where('correo', $usuario->email));
});
