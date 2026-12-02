<?php

namespace App\Services;

use App\Mail\CuentaAprobadaMail;
use App\Mail\CuentaRechazadaMail;
use App\Models\User;
use App\Models\ValidacionCuenta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ValidacionCuentaService
{
    public function __construct(private BitacoraService $bitacora, private AlcanceCampusService $alcance) {}

    public function revisar(User $actor, User $usuario, string $resultado, ?string $categoria = null, ?string $motivo = null): User
    {
        return DB::transaction(function () use ($actor, $usuario, $resultado, $categoria, $motivo) {
            $usuario = User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            abort_if($actor->id === $usuario->id, 403, 'No puedes revisar tu propia cuenta.');
            abort_unless($usuario->estado_cuenta === 'PENDIENTE', 409, 'Esta cuenta ya fue revisada.');
            abort_if(in_array($usuario->rol, ['ADMIN', 'OBSERVADOR'], true), 403, 'No puedes revisar esta cuenta.');
            abort_unless($this->alcance->mismoCampus($actor, $usuario), 404);
            ValidacionCuenta::create(['user_id' => $usuario->id, 'resultado' => $resultado, 'categoria_motivo' => $categoria, 'motivo' => $motivo, 'revisado_por' => $actor->id]);
            $usuario->forceFill(['estado_cuenta' => $resultado, 'revision_solicitada_at' => null])->save();
            $this->bitacora->marcarRevisados($actor, 'CUENTA_SOLICITADA', 'users', $usuario->id);
            $this->bitacora->registrar($actor, 'CUENTA_'.$resultado, 'users', $usuario->id);
            if ($resultado === 'APROBADA') {
                Mail::to($usuario)->send(new CuentaAprobadaMail($usuario));
            } else {
                Mail::to($usuario)->send(new CuentaRechazadaMail($usuario, $categoria ?? 'OTRO', $motivo ?? ''));
            }

            return $usuario;
        }, 3);
    }
}
