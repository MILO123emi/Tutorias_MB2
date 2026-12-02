<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\User;

class PanelGestionService
{
    public function __construct(private BitacoraService $bitacora) {}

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
