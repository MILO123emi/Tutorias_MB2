<?php

use App\Models\SolicitudFoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function usuarioConFoto(string $archivo = 'fotos/anterior.jpg'): User
{
    Storage::disk('public')->put($archivo, 'x');

    return User::factory()->create(['foto_url' => '/storage/'.$archivo]);
}

function subirFoto(User $usuario): SolicitudFoto
{
    Sanctum::actingAs($usuario);
    test()->postJson('/api/v1/perfil/foto', ['foto' => UploadedFile::fake()->image('nueva.jpg')])->assertStatus(202);

    return SolicitudFoto::where('user_id', $usuario->id)->latest('id')->firstOrFail();
}

function rutaDe(SolicitudFoto $solicitud): string
{
    return substr($solicitud->foto_nueva_url, strlen('/storage/'));
}

test('al aprobar se borra el archivo de la foto anterior y queda el nuevo', function () {
    Storage::fake('public');
    $usuario = usuarioConFoto();
    $solicitud = subirFoto($usuario);
    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $usuario->campus_id]));

    $this->postJson("/api/v1/admin/fotos/{$solicitud->id}/aprobar")->assertOk();

    Storage::disk('public')->assertMissing('fotos/anterior.jpg');
    Storage::disk('public')->assertExists(rutaDe($solicitud));
    expect($usuario->refresh()->foto_url)->toBe($solicitud->foto_nueva_url);
});

test('al rechazar se borra el archivo pendiente y se conserva la foto actual', function () {
    Storage::fake('public');
    $usuario = usuarioConFoto();
    $solicitud = subirFoto($usuario);
    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $usuario->campus_id]));

    $this->postJson("/api/v1/admin/fotos/{$solicitud->id}/rechazar", ['motivo' => 'La foto no muestra el rostro.'])->assertOk();

    Storage::disk('public')->assertMissing(rutaDe($solicitud));
    Storage::disk('public')->assertExists('fotos/anterior.jpg');
});

test('una nueva solicitud reemplaza a la pendiente y borra su archivo', function () {
    Storage::fake('public');
    $usuario = usuarioConFoto();
    $primera = subirFoto($usuario);
    $segunda = subirFoto($usuario);

    Storage::disk('public')->assertMissing(rutaDe($primera));
    Storage::disk('public')->assertExists(rutaDe($segunda));
    Storage::disk('public')->assertExists('fotos/anterior.jpg');
    expect($primera->refresh()->estado)->toBe('RECHAZADA')
        ->and(SolicitudFoto::pendientes()->where('user_id', $usuario->id)->count())->toBe(1);
});

test('no se borra un archivo que otra cuenta sigue usando', function () {
    Storage::fake('public');
    $usuario = usuarioConFoto();
    User::factory()->create(['foto_url' => '/storage/fotos/anterior.jpg']);
    $solicitud = subirFoto($usuario);
    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $usuario->campus_id]));

    $this->postJson("/api/v1/admin/fotos/{$solicitud->id}/aprobar")->assertOk();

    Storage::disk('public')->assertExists('fotos/anterior.jpg');
});

test('si el archivo anterior ya no existe, aprobar no falla', function () {
    Storage::fake('public');
    $usuario = User::factory()->create(['foto_url' => '/storage/fotos/perdida.jpg']);
    $solicitud = subirFoto($usuario);
    Sanctum::actingAs(User::factory()->admin()->create(['campus_id' => $usuario->campus_id]));

    $this->postJson("/api/v1/admin/fotos/{$solicitud->id}/aprobar")->assertOk();
    Storage::disk('public')->assertExists(rutaDe($solicitud));
});
