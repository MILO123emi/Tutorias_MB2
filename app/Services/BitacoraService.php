<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Str;
use Throwable;

class BitacoraService
{
    public function marcarRevisados(User $admin, string $tipoEvento, string $entidad, int $entidadId): int
    {
        return Bitacora::where('tipo_evento', $tipoEvento)
            ->where('entidad', $entidad)
            ->where('entidad_id', $entidadId)
            ->whereNull('revisado_at')
            ->update([
                'revisado_at' => CarbonImmutable::now(config('app.timezone')),
                'revisado_por' => $admin->id,
            ]);
    }

    /**
     * Registra un evento de la bitácora (sección 11.1). Lo llaman los servicios,
     * no los controladores. `requiereAtencion` marca los eventos (!) para la admin.
     */
    public function registrar(
        ?User $actor,
        string $tipoEvento,
        ?string $entidad = null,
        ?int $entidadId = null,
        ?string $detalle = null,
        bool $requiereAtencion = false,
    ): Bitacora {
        return Bitacora::create([
            'actor_id' => $actor?->id,
            'tipo_evento' => $tipoEvento,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'detalle' => $detalle ?? $tipoEvento,
            'requiere_atencion' => $requiereAtencion,
        ]);
    }

    /** Deja constancia de un correo que no salió, para que la admin lo vea en la bitácora. */
    public function registrarCorreoFallido(?User $usuario, string $asunto, string $motivo): Bitacora
    {
        $destino = $usuario ? "{$usuario->name} ({$usuario->email})" : 'un destinatario desconocido';

        return $this->registrar(
            null,
            'CORREO_FALLIDO',
            $usuario ? 'users' : null,
            $usuario?->id,
            Str::limit("No se pudo enviar el correo \"{$asunto}\" a {$destino}. Motivo: {$motivo}", 1000),
            true,
        );
    }

    /**
     * Recibe el trabajo de cola que falló y, si era un correo o una notificación
     * por correo, lo anota con el destinatario.
     */
    public function registrarFalloDeCola(mixed $comando, Throwable $error): void
    {
        if ($comando instanceof SendQueuedMailable) {
            $correo = $comando->mailable->to[0]['address'] ?? null;
            $usuario = $correo ? User::where('email', $correo)->first() : null;
            $this->registrarCorreoFallido($usuario, $comando->mailable->subject ?: class_basename($comando->mailable), $error->getMessage());
        } elseif ($comando instanceof SendQueuedNotifications && in_array('mail', (array) $comando->channels, true)) {
            foreach ($comando->notifiables as $destinatario) {
                $usuario = $destinatario instanceof User ? $destinatario : null;
                $this->registrarCorreoFallido($usuario, class_basename($comando->notification), $error->getMessage());
            }
        }
    }
}
