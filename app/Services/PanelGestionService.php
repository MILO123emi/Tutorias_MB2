<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PanelGestionService
{
    public function __construct(private BitacoraService $bitacora) {}

    public function validadores(User $admin): LengthAwarePaginator
    {
        return User::where('es_validador', true)->with('campus')
            ->when(! $admin->esAdminPrincipal(), fn ($q) => $q->where('campus_id', $admin->campus_id))
            ->paginate(15);
    }

    public function administradores(User $admin): LengthAwarePaginator
    {
        return User::whereIn('rol', ['ADMIN', 'OBSERVADOR'])->with('campus')
            ->when(! $admin->esAdminPrincipal(), fn ($q) => $q->where('campus_id', $admin->campus_id))
            ->paginate(15);
    }

    public function candidatosValidador(User $admin, string $q): Collection
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return new Collection;
        }

        $patron = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';

        return User::query()->where('rol', 'ESTUDIANTE')->where('estado_cuenta', 'APROBADA')
            ->where('activo', true)->where('es_validador', false)
            ->when(! $admin->esAdminPrincipal(), fn ($query) => $query->where('campus_id', $admin->campus_id))
            ->where(fn ($query) => $query->whereRaw("name LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("numero_cuenta LIKE ? ESCAPE '!'", [$patron]))
            ->orderBy('name')->limit(10)->get(['id', 'name', 'email']);
    }

    public function nombrarValidador(User $admin, User $usuario): User
    {
        abort_unless($usuario->rol === 'ESTUDIANTE' && $usuario->cuentaAprobada() && $usuario->activo && ($admin->esAdminPrincipal() || $usuario->campus_id === $admin->campus_id) && ! $usuario->es_validador, 404);
        $usuario->forceFill(['es_validador' => true])->save();
        $this->bitacora->registrar($admin, 'VALIDADOR_NOMBRADO', 'users', $usuario->id);

        return $usuario;
    }

    public function quitarValidador(User $admin, User $usuario): void
    {
        abort_unless($usuario->es_validador && ($admin->esAdminPrincipal() || $usuario->campus_id === $admin->campus_id), 404);
        $usuario->forceFill(['es_validador' => false])->save();
        $this->bitacora->registrar($admin, 'VALIDADOR_REMOVIDO', 'users', $usuario->id);
    }

    public function crearAdmin(User $actor, array $d): User
    {
        $campus = $actor->esAdminPrincipal() ? (int) $d['campus_id'] : $actor->campus_id;
        abort_unless(Campus::whereKey($campus)->exists(), 404);
        $u = new User;
        $u->forceFill(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'rol' => $d['rol'], 'campus_id' => $campus, 'activo' => true, 'email_verified_at' => now(), 'estado_cuenta' => 'APROBADA', 'es_admin_principal' => false])->save();
        $this->bitacora->registrar($actor, 'ADMIN_CREADO', 'users', $u->id);

        return $u;
    }

    public function guardarCampus(array $d, ?Campus $campus = null): Campus
    {
        if ($campus) {
            $campus->update($d);
        } else {
            $campus = Campus::create($d);
        }

        return $campus->refresh();
    }
}
