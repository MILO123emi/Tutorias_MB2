<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

test('admin aplica su foto directamente y puede quitarla', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create(['foto_url' => '/storage/fotos/anterior.jpg']);
    Sanctum::actingAs($admin);
    $this->postJson('/api/v1/perfil/foto', ['foto' => UploadedFile::fake()->image('admin.png')])->assertOk();
    $this->assertDatabaseCount('solicitudes_foto', 0);
    $this->deleteJson('/api/v1/perfil/foto')->assertOk();
    expect($admin->fresh()->foto_url)->toBeNull();
});

test('validador no puede subir foto propia', function () {
    Sanctum::actingAs(User::factory()->validador()->create());
    $this->postJson('/api/v1/perfil/foto', ['foto' => UploadedFile::fake()->image('validador.png')])->assertForbidden();
});
