<?php

use App\Models\Bitacora;
use App\Models\Campus;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

function datosCampus(array $extra = []): array
{
    return ['nombre' => 'Campus Norte', 'ciudad' => 'San Pedro Sula', 'direccion' => 'Barrio Centro', 'telefono' => '22001100', ...$extra];
}

test('solo el admin principal usa la API de campus', function () {
    $campus = Campus::first();

    foreach ([User::factory()->admin()->create(), User::factory()->validador()->create(), User::factory()->estudiante()->create()] as $usuario) {
        Sanctum::actingAs($usuario);
        $this->getJson('/api/v1/admin/campus')->assertForbidden();
        $this->postJson('/api/v1/admin/campus', datosCampus())->assertForbidden();
        $this->putJson("/api/v1/admin/campus/{$campus->id}", datosCampus(['activo' => true]))->assertForbidden();
    }
    $this->assertDatabaseMissing('campus', ['nombre' => 'Campus Norte']);
});

test('el principal crea un campus activo y queda en la bitácora', function () {
    $principal = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);

    $this->postJson('/api/v1/admin/campus', datosCampus())
        ->assertCreated()->assertJsonPath('data.nombre', 'Campus Norte')->assertJsonPath('data.activo', true);

    $this->assertDatabaseHas('campus', ['nombre' => 'Campus Norte', 'activo' => true]);
    expect(Bitacora::where(['tipo_evento' => 'CAMPUS_CREADO', 'actor_id' => $principal->id])->exists())->toBeTrue();
});

test('no se repite el nombre y se piden los datos obligatorios', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $existente = Campus::first();

    $this->postJson('/api/v1/admin/campus', datosCampus(['nombre' => $existente->nombre]))->assertJsonValidationErrors('nombre');
    $this->postJson('/api/v1/admin/campus', ['nombre' => 'X'])->assertJsonValidationErrors(['ciudad', 'direccion']);
});

test('el principal edita un campus con su mismo nombre sin chocar', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $campus = Campus::create(datosCampus() + ['activo' => true]);

    $this->putJson("/api/v1/admin/campus/{$campus->id}", datosCampus(['ciudad' => 'La Ceiba', 'activo' => true]))
        ->assertOk()->assertJsonPath('data.ciudad', 'La Ceiba');
    expect($campus->fresh()->ciudad)->toBe('La Ceiba');
});

test('desactiva un campus sin usuarios activos y lo reactiva', function () {
    $principal = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);
    $campus = Campus::create(datosCampus() + ['activo' => true]);
    User::factory()->suspendido()->create(['campus_id' => $campus->id]);

    $this->putJson("/api/v1/admin/campus/{$campus->id}", datosCampus(['activo' => false]))->assertOk()->assertJsonPath('data.activo', false);
    expect(Bitacora::where('tipo_evento', 'CAMPUS_DESACTIVADO')->exists())->toBeTrue();

    $this->putJson("/api/v1/admin/campus/{$campus->id}", datosCampus(['activo' => true]))->assertOk()->assertJsonPath('data.activo', true);
    expect(Bitacora::where('tipo_evento', 'CAMPUS_ACTIVADO')->exists())->toBeTrue();
});

test('no desactiva un campus con usuarios activos', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $campus = Campus::create(datosCampus() + ['activo' => true]);
    User::factory()->create(['campus_id' => $campus->id]);

    $this->putJson("/api/v1/admin/campus/{$campus->id}", datosCampus(['activo' => false]))
        ->assertUnprocessable()->assertJsonValidationErrors('activo');
    expect($campus->fresh()->activo)->toBeTrue();
});

test('el listado de campus busca y ordena por fecha', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    Campus::query()->delete();
    $viejo = Campus::create(datosCampus(['nombre' => 'Zeta', 'ciudad' => 'Tela']) + ['activo' => true]);
    $viejo->forceFill(['created_at' => now()->subDay()])->save();
    $nuevo = Campus::create(datosCampus(['nombre' => 'Alfa', 'ciudad' => 'Roatán']) + ['activo' => true]);

    expect(collect($this->getJson('/api/v1/admin/campus')->json('data'))->pluck('nombre')->all())->toBe(['Alfa', 'Zeta']);
    expect(collect($this->getJson('/api/v1/admin/campus?orden=asc')->json('data'))->pluck('nombre')->all())->toBe(['Zeta', 'Alfa']);
    expect(collect($this->getJson('/api/v1/admin/campus?orden=desc')->json('data'))->pluck('nombre')->all())->toBe(['Alfa', 'Zeta']);
    expect(collect($this->getJson('/api/v1/admin/campus?orden=cualquiera')->json('data'))->pluck('nombre')->all())->toBe(['Alfa', 'Zeta']);
    expect(collect($this->getJson('/api/v1/admin/campus?buscar=roat')->json('data'))->pluck('id')->all())->toBe([$nuevo->id]);
});

test('un campus inactivo no sale en el registro ni en los selects', function () {
    $inactivo = Campus::create(datosCampus(['nombre' => 'Cerrado']) + ['activo' => false]);

    $ids = collect($this->getJson('/api/v1/auth/registro/campus')->assertOk()->json('data'))->pluck('id');
    expect($ids)->not->toContain($inactivo->id);

    $this->withSession(['registro_correo' => 'nuevo@example.com', 'registro_token' => 'token'])->get('/registro/completar')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('campus', fn ($lista) => ! collect($lista)->pluck('id')->contains($inactivo->id)));

    // Tampoco se puede crear un administrador en un campus inactivo.
    $principal = User::factory()->adminPrincipal()->create();
    Sanctum::actingAs($principal);
    $this->postJson('/api/v1/admin/admins', ['name' => 'Otro', 'email' => 'otro@example.com', 'password' => 'password-segura', 'password_confirmation' => 'password-segura', 'rol' => 'ADMIN', 'campus_id' => $inactivo->id])
        ->assertJsonValidationErrors('campus_id');
});

test('la pantalla web de campus es solo del principal', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin/campus')->assertForbidden();
    $this->actingAs(User::factory()->validador()->create())->get('/admin/campus')->assertForbidden();

    $this->actingAs(User::factory()->adminPrincipal()->create())->get('/admin/campus')->assertRedirect('/admin/catalogo?seccion=campus');
    $this->get('/admin/catalogo?seccion=campus')->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('admin/CatalogoView')->has('campus', Campus::count()));
});

test('la web crea, edita y desactiva un campus', function () {
    $this->actingAs(User::factory()->adminPrincipal()->create());

    $this->post('/admin/campus', datosCampus())->assertRedirect()->assertSessionHas('ok');
    $campus = Campus::where('nombre', 'Campus Norte')->firstOrFail();
    expect($campus->activo)->toBeTrue();

    $this->put("/admin/campus/{$campus->id}", datosCampus(['direccion' => 'Otra calle', 'activo' => true]))->assertRedirect()->assertSessionHas('ok');
    expect($campus->fresh()->direccion)->toBe('Otra calle');

    User::factory()->create(['campus_id' => $campus->id]);
    $this->put("/admin/campus/{$campus->id}", datosCampus(['activo' => false]))->assertSessionHasErrors('activo');
    expect($campus->fresh()->activo)->toBeTrue();

    User::where('campus_id', $campus->id)->update(['activo' => false]);
    $this->put("/admin/campus/{$campus->id}", datosCampus(['activo' => false]))->assertSessionHas('ok');
    expect($campus->fresh()->activo)->toBeFalse();
});

test('el teléfono del campus no acepta letras', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());

    $this->postJson('/api/v1/admin/campus', datosCampus(['telefono' => 'abc-telefono']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['telefono']);
    $this->postJson('/api/v1/admin/campus', datosCampus(['telefono' => '+504 2222-0000']))->assertCreated();
});
