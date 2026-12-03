<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PanelGestionService
{
    public function __construct(private BitacoraService $bitacora) {}

    public function validadores(User $admin): LengthAwarePaginator
    {
        return User::where('rol', 'VALIDADOR')->with('campus')
            ->when(! $admin->esAdminPrincipal(), fn ($q) => $q->where('campus_id', $admin->campus_id))
            ->paginate(15);
    }

    public function administradores(User $admin): LengthAwarePaginator
    {
        return User::where('rol', 'ADMIN')->with('campus')
            ->when(! $admin->esAdminPrincipal(), fn ($q) => $q->where('campus_id', $admin->campus_id))
            ->paginate(15);
    }

    public function desactivarValidador(User $admin, User $usuario): void
    {
        abort_unless($usuario->rol === 'VALIDADOR' && $this->enAlcance($admin, $usuario), 404);
        $usuario->forceFill(['activo' => false])->save();
        $this->bitacora->registrar($admin, 'VALIDADOR_DESACTIVADO', 'users', $usuario->id);
    }

    public function activarValidador(User $admin, User $usuario): void
    {
        abort_unless($usuario->rol === 'VALIDADOR' && $this->enAlcance($admin, $usuario), 404);
        $usuario->forceFill(['activo' => true])->save();
        $this->bitacora->registrar($admin, 'VALIDADOR_ACTIVADO', 'users', $usuario->id);
    }

    public function restablecerClaveValidador(User $admin, User $validador): string
    {
        abort_unless($validador->rol === 'VALIDADOR' && $this->enAlcance($admin, $validador), 404);

        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $clave = '';
        for ($i = 0; $i < 12; $i++) {
            $clave .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }

        DB::transaction(function () use ($admin, $validador, $clave): void {
            $validador->forceFill(['password' => Hash::make($clave)])->save();
            $this->cerrarSesiones($validador);

            $this->bitacora->registrar($admin, 'VALIDADOR_CLAVE_RESTABLECIDA', 'users', $validador->id);
        });

        return $clave;
    }

    public function desactivarAdmin(User $principal, User $admin): void
    {
        abort_unless($principal->esAdminPrincipal(), 403);
        abort_unless($admin->rol === 'ADMIN', 404);
        if ($admin->is($principal) || $admin->esAdminPrincipal()) throw new HttpException(422, 'No podés desactivar al administrador principal.');
        DB::transaction(function () use ($principal, $admin): void {
            $admin->forceFill(['activo' => false])->save();
            $this->cerrarSesiones($admin);
            $this->bitacora->registrar($principal, 'ADMIN_DESACTIVADO', 'users', $admin->id);
        });
    }

    public function activarAdmin(User $principal, User $admin): void
    {
        abort_unless($principal->esAdminPrincipal(), 403);
        abort_unless($admin->rol === 'ADMIN', 404);
        if ($admin->esAdminPrincipal()) throw new HttpException(422, 'No podés modificar al administrador principal.');
        DB::transaction(function () use ($principal, $admin): void {
            $admin->forceFill(['activo' => true])->save();
            $this->bitacora->registrar($principal, 'ADMIN_ACTIVADO', 'users', $admin->id);
        });
    }

    private function cerrarSesiones(User $usuario): void
    {
        $usuario->tokens()->delete();
        if (Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id')) {
            DB::table('sessions')->where('user_id', (string) $usuario->id)->delete();
        }
    }

    private function enAlcance(User $admin, User $usuario): bool
    {
        return $admin->esAdminPrincipal() || $usuario->campus_id === $admin->campus_id;
    }

    public function crearPersonal(User $actor, array $d, string $rol): User
    {
        abort_unless($actor->esAdmin() && ($actor->esAdminPrincipal() || $rol === 'VALIDADOR'), 403);
        abort_unless(in_array($rol, ['ADMIN', 'VALIDADOR'], true), 403);

        $campus = $actor->esAdminPrincipal() ? (int) $d['campus_id'] : $actor->campus_id;
        abort_unless(Campus::whereKey($campus)->exists(), 404);
        $u = new User;
        $u->forceFill(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'rol' => $rol, 'campus_id' => $campus, 'activo' => true, 'email_verified_at' => now(), 'estado_cuenta' => 'APROBADA', 'es_admin_principal' => false])->save();
        $this->bitacora->registrar($actor, $rol === 'ADMIN' ? 'ADMIN_CREADO' : 'VALIDADOR_CREADO', 'users', $u->id);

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
