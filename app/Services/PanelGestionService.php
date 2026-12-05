<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PanelGestionService
{
    public function __construct(private BitacoraService $bitacora) {}

    public function validadores(User $admin): LengthAwarePaginator
    {
        return User::where('rol', 'VALIDADOR')->with('campus')
            ->where('campus_id', $admin->campus_id)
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
        $this->cerrarSesiones($usuario);
        $this->bitacora->registrar($admin, 'VALIDADOR_DESACTIVADO', 'users', $usuario->id);
    }

    public function activarValidador(User $admin, User $usuario): void
    {
        abort_unless($usuario->rol === 'VALIDADOR' && $this->enAlcance($admin, $usuario), 404);
        $usuario->forceFill(['activo' => true])->save();
        $this->bitacora->registrar($admin, 'VALIDADOR_ACTIVADO', 'users', $usuario->id);
    }

    /** El admin escribe la clave nueva; se cierran las sesiones abiertas del validador. */
    public function restablecerClaveValidador(User $admin, User $validador, string $clave): void
    {
        abort_unless($validador->rol === 'VALIDADOR' && $this->enAlcance($admin, $validador), 404);

        DB::transaction(function () use ($admin, $validador, $clave): void {
            $validador->forceFill(['password' => Hash::make($clave)])->save();
            $this->cerrarSesiones($validador);

            $this->bitacora->registrar($admin, 'VALIDADOR_CLAVE_RESTABLECIDA', 'users', $validador->id);
        });
    }

    public function desactivarAdmin(User $principal, User $admin): void
    {
        abort_unless($principal->esAdminPrincipal(), 403);
        abort_unless($admin->rol === 'ADMIN', 404);
        if ($admin->is($principal) || $admin->esAdminPrincipal()) {
            throw new HttpException(422, 'No se puede desactivar a un administrador principal.');
        }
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
        if ($admin->esAdminPrincipal()) {
            throw new HttpException(422, 'No se puede modificar a un administrador principal.');
        }
        DB::transaction(function () use ($principal, $admin): void {
            $admin->forceFill(['activo' => true])->save();
            $this->bitacora->registrar($principal, 'ADMIN_ACTIVADO', 'users', $admin->id);
        });
    }

    /**
     * "Eliminar cuenta" del perfil: la cuenta queda inactiva y no se borra ningún dato.
     * El último administrador principal activo no puede desactivarse: nadie más podría gestionar el sistema.
     */
    public function desactivarCuentaPropia(User $usuario): void
    {
        DB::transaction(function () use ($usuario): void {
            if ($usuario->esAdminPrincipal()) {
                // Se bloquean todos en el mismo orden antes de comprobar el relevo.
                $relevos = User::where('rol', 'ADMIN')->where('es_admin_principal', true)->where('activo', true)
                    ->orderBy('id')->lockForUpdate()->get()
                    ->where('id', '!=', $usuario->id)
                    ->where('estado_cuenta', 'APROBADA');
                if ($relevos->isEmpty()) {
                    throw ValidationException::withMessages([
                        'cuenta' => 'No puede desactivar su cuenta: es el único administrador principal activo.',
                    ]);
                }
            }
            $usuario->forceFill(['activo' => false])->save();
            $this->cerrarSesiones($usuario);
            $this->bitacora->registrar($usuario, 'CUENTA_DESACTIVADA', 'users', $usuario->id,
                "{$usuario->name} desactivó su cuenta desde su perfil.");
        }, 3);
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
        return $usuario->campus_id === $admin->campus_id;
    }

    public function crearPersonal(User $actor, array $d, string $rol): User
    {
        abort_unless($actor->esAdmin(), 403);
        abort_unless(in_array($rol, ['ADMIN', 'VALIDADOR'], true), 403);

        // Los validadores quedan en el campus de quien los crea; los admins, en el campus elegido.
        $campus = $rol === 'ADMIN' && $actor->esAdminPrincipal() ? (int) $d['campus_id'] : $actor->campus_id;
        if ($campus === null) {
            throw new HttpException(422, 'Su cuenta no tiene un campus asignado.');
        }
        abort_unless(Campus::whereKey($campus)->exists(), 404);
        // Solo un admin principal nombra a otro admin principal.
        $principal = $rol === 'ADMIN' && $actor->esAdminPrincipal() && ! empty($d['es_admin_principal']);
        $u = new User;
        $u->forceFill(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'rol' => $rol, 'campus_id' => $campus, 'activo' => true, 'email_verified_at' => now(), 'estado_cuenta' => 'APROBADA', 'es_admin_principal' => $principal])->save();
        $this->bitacora->registrar($actor, $rol === 'ADMIN' ? 'ADMIN_CREADO' : 'VALIDADOR_CREADO', 'users', $u->id,
            $principal ? "Se creó a {$u->name} como administrador principal." : null);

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
