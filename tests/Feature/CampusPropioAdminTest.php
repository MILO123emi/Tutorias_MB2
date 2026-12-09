<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function campusExtra(bool $activo = true): Campus
{
    return Campus::create([
        'nombre' => 'Campus '.fake()->unique()->lexify('????'),
        'ciudad' => 'Tegucigalpa',
        'direccion' => 'Col. Centro',
        'activo' => $activo,
    ]);
}

test('el admin cambia su campus desde el perfil web', function () {
    $admin = User::factory()->admin()->create();
    $nuevo = campusExtra();

    $this->actingAs($admin)
        ->patch(route('profile.update'), ['name' => $admin->name, 'telefono' => '99991234', 'campus_id' => $nuevo->id])
        ->assertSessionHasNoErrors();

    expect($admin->fresh()->campus_id)->toBe($nuevo->id);
    expect(Bitacora::where(['tipo_evento' => 'CAMPUS_CAMBIADO', 'actor_id' => $admin->id])->count())->toBe(1);
});

test('el admin cambia su campus desde la API y la respuesta lo trae', function () {
    $admin = User::factory()->admin()->create();
    $nuevo = campusExtra();
    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/perfil', ['name' => $admin->name, 'telefono' => '99991234', 'campus_id' => $nuevo->id])
        ->assertOk()
        ->assertJsonPath('usuario.campus_id', $nuevo->id)
        ->assertJsonPath('usuario.campus.id', $nuevo->id)
        ->assertJsonPath('usuario.campus.nombre', $nuevo->nombre);

    $bitacora = Bitacora::where('tipo_evento', 'CAMPUS_CAMBIADO')->first();
    expect($bitacora->actor_id)->toBe($admin->id)
        ->and($bitacora->detalle)->toContain($nuevo->nombre);
});

test('si el campus no cambia no se registra nada', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/perfil', ['name' => $admin->name, 'telefono' => '99991234', 'campus_id' => $admin->campus_id])
        ->assertOk();

    expect(Bitacora::where('tipo_evento', 'CAMPUS_CAMBIADO')->exists())->toBeFalse();
});

test('un campus inactivo o inexistente se rechaza', function () {
    $admin = User::factory()->admin()->create();
    $inactivo = campusExtra(false);

    $this->actingAs($admin)
        ->patch(route('profile.update'), ['name' => $admin->name, 'telefono' => '99991234', 'campus_id' => $inactivo->id])
        ->assertSessionHasErrors(['campus_id' => 'Elija un campus activo.']);

    Sanctum::actingAs($admin);
    $this->putJson('/api/v1/perfil', ['name' => $admin->name, 'telefono' => '99991234', 'campus_id' => $inactivo->id])
        ->assertJsonValidationErrors(['campus_id']);

    expect($admin->fresh()->campus_id)->not->toBe($inactivo->id);
});

test('la app anterior que no manda campus_id puede guardar el perfil del admin', function () {
    $admin = User::factory()->admin()->create();
    $campusOriginal = $admin->campus_id;

    Sanctum::actingAs($admin);
    $this->putJson('/api/v1/perfil', ['name' => 'Nombre Nuevo', 'telefono' => '99991234'])->assertOk();

    expect($admin->fresh())->name->toBe('Nombre Nuevo')->campus_id->toBe($campusOriginal);
});

test('estudiante y validador no pueden mandar campus_id', function () {
    $nuevo = campusExtra();
    $estudiante = User::factory()->estudiante()->create();
    $validador = User::factory()->validador()->create();

    $this->actingAs($estudiante)
        ->patch(route('profile.update'), ['telefono' => '99991234', 'campus_id' => $nuevo->id])
        ->assertSessionHasErrors('campus_id');

    Sanctum::actingAs($estudiante);
    $this->putJson('/api/v1/perfil', [
        'name' => $estudiante->name, 'telefono' => '99991234', 'carrera_id' => $estudiante->carrera_id, 'campus_id' => $nuevo->id,
    ])->assertJsonValidationErrors('campus_id');

    expect($estudiante->fresh()->campus_id)->not->toBe($nuevo->id);
    expect($validador->fresh()->campus_id)->not->toBe($nuevo->id);
    expect(Bitacora::where('tipo_evento', 'CAMPUS_CAMBIADO')->exists())->toBeFalse();
});
