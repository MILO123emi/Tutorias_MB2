<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

test('admin asigna la clave nueva al validador y no queda en bitácora', function () {
    $admin = User::factory()->admin()->create();
    $validador = User::factory()->validador()->create(['campus_id' => $admin->campus_id]);
    $token = $validador->createToken('celular')->plainTextToken;
    DB::table('sessions')->insert(['id' => 'sesion-prueba-validador', 'user_id' => $validador->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    Sanctum::actingAs($admin);

    $password = 'clave-nueva-123';
    $this->postJson("/api/v1/admin/validadores/{$validador->id}/restablecer-clave", ['password' => 'corta', 'password_confirmation' => 'corta'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    $response = $this->postJson("/api/v1/admin/validadores/{$validador->id}/restablecer-clave", ['password' => $password, 'password_confirmation' => $password]);

    $response->assertOk()->assertJsonMissingPath('password')
        ->assertJsonPath('message', 'La contraseña se cambió correctamente.');
    expect(Hash::check($password, $validador->fresh()->password))->toBeTrue()
        ->and(Hash::check('password', $validador->fresh()->password))->toBeFalse();
    $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $validador->id]);
    $this->assertDatabaseMissing('sessions', ['id' => 'sesion-prueba-validador']);
    $this->postJson('/api/v1/auth/login', ['email' => $validador->email, 'password' => 'password'])->assertUnprocessable();
    $this->postJson('/api/v1/auth/login', ['email' => $validador->email, 'password' => $password])->assertOk();
    expect($token)->not->toBeEmpty()
        ->and(Bitacora::where('tipo_evento', 'VALIDADOR_CLAVE_RESTABLECIDA')->exists())->toBeTrue()
        ->and(Bitacora::get()->toJson())->not->toContain($password);
});

test('no se puede restablecer una clave fuera del campus y solo admin puede hacerlo', function () {
    $campus = Campus::create(['nombre' => 'Campus Prueba', 'ciudad' => 'Tegucigalpa', 'direccion' => 'Centro', 'activo' => true]);
    $admin = User::factory()->admin()->create();
    $validadorOtro = User::factory()->validador()->create(['campus_id' => $campus->id]);
    $clave = ['password' => 'clave-nueva-123', 'password_confirmation' => 'clave-nueva-123'];
    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/admin/validadores/{$validadorOtro->id}/restablecer-clave", $clave)->assertNotFound();

    $validador = User::factory()->validador()->create(['campus_id' => $admin->campus_id]);
    Sanctum::actingAs($validador);
    $this->postJson("/api/v1/admin/validadores/{$validador->id}/restablecer-clave", $clave)->assertForbidden();

    $estudiante = User::factory()->create();
    Sanctum::actingAs($estudiante);
    $this->postJson("/api/v1/admin/validadores/{$validador->id}/restablecer-clave", $clave)->assertForbidden();
});

test('la web cambia la clave con la que escribe el admin y avisa el resultado', function () {
    $admin = User::factory()->admin()->create();
    $validador = User::factory()->validador()->create(['campus_id' => $admin->campus_id]);

    $this->actingAs($admin)->from('/admin/validadores')
        ->post("/admin/validadores/{$validador->id}/restablecer-clave", ['password' => 'clave-nueva-123', 'password_confirmation' => 'otra-cosa-123'])
        ->assertRedirect('/admin/validadores')->assertSessionHasErrors('password');
    $this->from('/admin/validadores')
        ->post("/admin/validadores/{$validador->id}/restablecer-clave", ['password' => 'clave-nueva-123', 'password_confirmation' => 'clave-nueva-123'])
        ->assertRedirect('/admin/validadores')->assertSessionHasNoErrors()
        ->assertSessionHas('ok', 'La contraseña se cambió correctamente.');
    expect(Hash::check('clave-nueva-123', $validador->fresh()->password))->toBeTrue();
    $this->get('/admin/validadores')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/ValidadoresView')->missing('claveValidador'));
});
