<?php

use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\Citacion;
use App\Models\Materia;
use App\Models\PerfilTutor;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\User;
use App\Services\Listado;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

function ids(TestResponse $respuesta): array
{
    return collect($respuesta->assertOk()->json('data'))->pluck('id')->all();
}

test('Listado ignora los valores inválidos', function () {
    expect(Listado::orden('ASC'))->toBe('asc')
        ->and(Listado::orden('raro', 'asc'))->toBe('asc')
        ->and(Listado::orden(['x']))->toBe('desc')
        ->and(Listado::buscar('   '))->toBeNull()
        ->and(Listado::buscar(['a']))->toBeNull()
        ->and(Listado::patron('50%_'))->toBe('%50\\%\\_%');
});

test('los administradores se buscan y se ordenan por fecha de alta', function () {
    $principal = User::factory()->adminPrincipal()->create(['name' => 'Principal Zeta']);
    $principal->forceFill(['created_at' => now()->subDays(3)])->save();
    $maria = User::factory()->admin()->create(['name' => 'María Lagos']);
    $maria->forceFill(['created_at' => now()->subDay()])->save();
    $pedro = User::factory()->admin()->create(['name' => 'Pedro Soto']);
    Sanctum::actingAs($principal);

    expect(ids($this->getJson('/api/v1/admin/admins')))->toBe([$principal->id, $maria->id, $pedro->id]);
    expect(ids($this->getJson('/api/v1/admin/admins?orden=desc')))->toBe([$pedro->id, $maria->id, $principal->id]);
    expect(ids($this->getJson('/api/v1/admin/admins?orden=nada')))->toBe([$principal->id, $maria->id, $pedro->id]);
    expect(ids($this->getJson('/api/v1/admin/admins?buscar=lagos')))->toBe([$maria->id]);
});

test('los validadores se buscan por nombre o correo y la web conserva el filtro', function () {
    $admin = User::factory()->admin()->create();
    $ana = User::factory()->validador()->create(['campus_id' => $admin->campus_id, 'name' => 'Ana Validadora', 'email' => 'ana@example.com']);
    User::factory()->validador()->create(['campus_id' => $admin->campus_id, 'name' => 'Luis Revisor', 'email' => 'luis@example.com']);
    Sanctum::actingAs($admin);

    expect(ids($this->getJson('/api/v1/admin/validadores?buscar=ana@')))->toBe([$ana->id]);

    $this->actingAs($admin)->get('/admin/validadores?buscar=luis')->assertOk()
        ->assertInertia(fn ($p) => $p->component('admin/ValidadoresView')->has('validadores.data', 1));
});

test('la bitácora busca por detalle y ordena por fecha', function () {
    $admin = User::factory()->admin()->create();
    $viejo = Bitacora::create(['actor_id' => $admin->id, 'tipo_evento' => 'FOTO_APROBADA', 'detalle' => 'Detalle viejo']);
    $viejo->forceFill(['created_at' => now()->subDays(2)])->save();
    $nuevo = Bitacora::create(['actor_id' => $admin->id, 'tipo_evento' => 'CUENTA_APROBADA', 'detalle' => 'Detalle nuevo']);
    Sanctum::actingAs($admin);

    $propios = fn (array $lista) => collect($lista)->intersect([$viejo->id, $nuevo->id])->values()->all();
    expect($propios(ids($this->getJson('/api/v1/admin/bitacora'))))->toBe([$nuevo->id, $viejo->id]);
    expect($propios(ids($this->getJson('/api/v1/admin/bitacora?orden=asc'))))->toBe([$viejo->id, $nuevo->id]);
    expect($propios(ids($this->getJson('/api/v1/admin/bitacora?buscar=viejo'))))->toBe([$viejo->id]);
    expect($propios(ids($this->getJson('/api/v1/admin/bitacora?buscar=cuenta'))))->toBe([$nuevo->id]);
});

test('mis tutorías respeta el orden por defecto, el elegido y la búsqueda', function () {
    $estudiante = User::factory()->create();
    $cerca = Tutoria::factory()->create(['estudiante_id' => $estudiante->id, 'fecha' => now()->addDay()->toDateString()]);
    $lejos = Tutoria::factory()->create(['estudiante_id' => $estudiante->id, 'fecha' => now()->addDays(6)->toDateString()]);
    Sanctum::actingAs($estudiante);

    expect(ids($this->getJson('/api/v1/mis-tutorias?tipo=proximas')))->toBe([$cerca->id, $lejos->id]);
    expect(ids($this->getJson('/api/v1/mis-tutorias?tipo=proximas&orden=desc')))->toBe([$lejos->id, $cerca->id]);
    expect(ids($this->getJson('/api/v1/mis-tutorias?tipo=proximas&orden=zzz')))->toBe([$cerca->id, $lejos->id]);

    $nombre = $lejos->materia->nombre;
    expect(ids($this->getJson('/api/v1/mis-tutorias?tipo=proximas&buscar='.urlencode($nombre))))->toBe([$lejos->id]);
});

test('la agenda del tutor busca por estudiante y ordena', function () {
    $tutor = User::factory()->create();
    PerfilTutor::factory()->aprobado()->create(['user_id' => $tutor->id]);
    $ana = User::factory()->create(['name' => 'Ana Pérez']);
    $beto = User::factory()->create(['name' => 'Beto Ruiz']);
    $primera = Tutoria::factory()->create(['tutor_id' => $tutor->id, 'estudiante_id' => $ana->id, 'fecha' => now()->addDay()->toDateString()]);
    $segunda = Tutoria::factory()->create(['tutor_id' => $tutor->id, 'estudiante_id' => $beto->id, 'fecha' => now()->addDays(3)->toDateString()]);
    Sanctum::actingAs($tutor);

    expect(ids($this->getJson('/api/v1/mi-agenda?tipo=proximas')))->toBe([$primera->id, $segunda->id]);
    expect(ids($this->getJson('/api/v1/mi-agenda?tipo=proximas&orden=desc')))->toBe([$segunda->id, $primera->id]);
    expect(ids($this->getJson('/api/v1/mi-agenda?tipo=proximas&buscar=beto')))->toBe([$segunda->id]);
});

test('las citaciones y el buzón propio se filtran y ordenan', function () {
    $usuario = User::factory()->create();
    $c1 = Citacion::factory()->create(['user_id' => $usuario->id, 'mensaje' => 'Preséntese el lunes']);
    $c1->forceFill(['created_at' => now()->subDay()])->save();
    $c2 = Citacion::factory()->create(['user_id' => $usuario->id, 'mensaje' => 'Traiga su carné']);
    $s1 = Sugerencia::factory()->create(['autor_id' => $usuario->id, 'asunto' => 'Wifi lento']);
    $s1->forceFill(['created_at' => now()->subDay()])->save();
    $s2 = Sugerencia::factory()->create(['autor_id' => $usuario->id, 'asunto' => 'Más horarios']);
    Sanctum::actingAs($usuario);

    expect(ids($this->getJson('/api/v1/citaciones')))->toBe([$c2->id, $c1->id]);
    expect(ids($this->getJson('/api/v1/citaciones?orden=asc')))->toBe([$c1->id, $c2->id]);
    expect(ids($this->getJson('/api/v1/citaciones?buscar=lunes')))->toBe([$c1->id]);
    expect(ids($this->getJson('/api/v1/citaciones?buscar=carné')))->toBe([$c2->id]);
    expect(ids($this->getJson('/api/v1/sugerencias?orden=asc')))->toBe([$s1->id, $s2->id]);
    expect(ids($this->getJson('/api/v1/sugerencias?buscar=wifi')))->toBe([$s1->id]);
});

test('las notificaciones se ordenan y buscan', function () {
    $usuario = User::factory()->create();
    $vieja = $usuario->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'X', 'data' => ['titulo' => 'Cuenta aprobada', 'mensaje' => 'ok'], 'created_at' => now()->subDay()]);
    $nueva = $usuario->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'X', 'data' => ['titulo' => 'Tutoría cancelada', 'mensaje' => 'ok'], 'created_at' => now()]);
    Sanctum::actingAs($usuario);

    expect(ids($this->getJson('/api/v1/notificaciones')))->toBe([$nueva->id, $vieja->id]);
    expect(ids($this->getJson('/api/v1/notificaciones?orden=asc')))->toBe([$vieja->id, $nueva->id]);
    expect(ids($this->getJson('/api/v1/notificaciones?buscar=cancelada')))->toBe([$nueva->id]);
});

test('el catálogo de clases ordena por fecha solo si se pide', function () {
    Sanctum::actingAs(User::factory()->adminPrincipal()->create());
    $carrera = Carrera::factory()->create();
    $zeta = Materia::factory()->create(['carrera_id' => $carrera->id, 'nombre' => 'Zeta']);
    $zeta->forceFill(['created_at' => now()->subDays(2)])->save();
    $alfa = Materia::factory()->create(['carrera_id' => $carrera->id, 'nombre' => 'Alfa']);

    expect(ids($this->getJson('/api/v1/admin/materias')))->toBe([$alfa->id, $zeta->id]);
    expect(ids($this->getJson('/api/v1/admin/materias?orden=asc')))->toBe([$zeta->id, $alfa->id]);
    expect(ids($this->getJson('/api/v1/admin/materias?orden=desc')))->toBe([$alfa->id, $zeta->id]);
});
