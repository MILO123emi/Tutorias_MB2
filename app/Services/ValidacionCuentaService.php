<?php

namespace App\Services;

use App\Mail\CuentaAprobadaMail;
use App\Mail\CuentaRechazadaMail;
use App\Models\User;
use App\Models\ValidacionCuenta;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\CuentaRevisada;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ValidacionCuentaService
{
    /** Pasa a true si el correo de la última revisión no se pudo enviar. */
    private bool $correoFallido = false;

    public function __construct(private BitacoraService $bitacora, private AlcanceCampusService $alcance) {}

    public function correoFallido(): bool
    {
        return $this->correoFallido;
    }

    /** Bandeja de cuentas. El validador solo ve cuentas pendientes de estudiantes. */
    public function bandeja(User $actor, ?string $estado, ?int $campusId, array $filtros = []): Builder
    {
        // Por defecto, la solicitud más antigua primero.
        $orden = Listado::orden($filtros['orden'] ?? null, 'asc');
        $cuentas = User::query()->with(['campus', 'carrera'])
            ->when(Listado::patron($filtros['buscar'] ?? null), fn (Builder $q, string $p) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', $p)->orWhere('email', 'like', $p)->orWhere('numero_cuenta', 'like', $p)))
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros, 'revision_solicitada_at'))
            ->orderBy('revision_solicitada_at', $orden)->orderBy('id', $orden);

        if ($actor->esAdmin()) {
            $cuentas->where('estado_cuenta', $estado ?? 'PENDIENTE');
        } else {
            $cuentas->where('estado_cuenta', 'PENDIENTE')->where('rol', 'ESTUDIANTE');
        }

        return $this->alcance->filtrarUsuarios($cuentas, $actor, $campusId);
    }

    public function revisar(User $actor, User $usuario, string $resultado, ?string $categoria = null, ?string $motivo = null): User
    {
        $this->correoFallido = false;

        return DB::transaction(function () use ($actor, $usuario, $resultado, $categoria, $motivo) {
            $usuario = User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            abort_if($actor->id === $usuario->id, 403, 'No puede revisar su propia cuenta.');
            abort_unless($usuario->estado_cuenta === 'PENDIENTE', 409, 'Esta cuenta ya fue revisada.');
            abort_if(in_array($usuario->rol, ['ADMIN', 'VALIDADOR'], true), 403, 'No puede revisar esta cuenta.');
            abort_unless($this->alcance->mismoCampus($actor, $usuario), 404);
            ValidacionCuenta::create(['user_id' => $usuario->id, 'resultado' => $resultado, 'categoria_motivo' => $categoria, 'motivo' => $motivo, 'revisado_por' => $actor->id]);
            $usuario->forceFill(['estado_cuenta' => $resultado, 'revision_solicitada_at' => null])->save();
            $this->bitacora->marcarRevisados($actor, 'CUENTA_SOLICITADA', 'users', $usuario->id);
            $this->bitacora->registrar($actor, 'CUENTA_'.$resultado, 'users', $usuario->id,
                ($resultado === 'APROBADA' ? 'Aprobó' : 'Rechazó')." la cuenta de {$usuario->name}.");
            $notificacion = new CuentaRevisada($resultado, $categoria, $motivo);
            $usuario->notifyNow($notificacion, ['database']);
            DB::afterCommit(function () use ($usuario, $resultado, $categoria, $motivo, $notificacion): void {
                try {
                    $usuario->notifyNow($notificacion, [FcmChannel::class]);
                } catch (Throwable $e) {
                    report($e);
                }

                try {
                    Mail::to($usuario)->send($resultado === 'APROBADA'
                        ? new CuentaAprobadaMail($usuario)
                        : new CuentaRechazadaMail($usuario, $categoria ?? 'OTRO', $motivo ?? ''));
                } catch (Throwable $e) {
                    report($e);
                    $this->correoFallido = true;
                    $this->bitacora->registrarCorreoFallido(
                        $usuario,
                        $resultado === 'APROBADA' ? 'Su cuenta fue aprobada' : 'Su cuenta fue rechazada',
                        $e->getMessage(),
                    );
                }
            });

            return $usuario;
        }, 3);
    }
}
