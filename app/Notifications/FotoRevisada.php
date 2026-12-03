<?php

namespace App\Notifications;

use App\Models\SolicitudFoto;
use App\Models\User;
use App\Notifications\Concerns\AvisoPorCorreo;
use App\Notifications\Concerns\EnvioFcm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class FotoRevisada extends Notification implements ShouldQueue
{
    use AvisoPorCorreo, EnvioFcm, Queueable;

    public function __construct(private SolicitudFoto $solicitud, private string $estado, private ?string $motivo)
    {
        $this->afterCommit();
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        $aprobada = $this->estado === 'APROBADA';

        return [
            'solicitud_id' => $this->solicitud->id,
            'estado' => $this->estado,
            'titulo' => $aprobada ? 'Foto de perfil aprobada' : 'Foto de perfil rechazada',
            'mensaje' => $aprobada ? 'Su foto de perfil fue aprobada.' : 'Su foto de perfil fue rechazada.',
            'motivo' => $this->motivo,
        ];
    }

    /** @return array<string, string|null> */
    protected function detallesCorreo(User $notifiable): array
    {
        return ['Motivo' => $this->motivo];
    }

    protected function rutaCorreo(User $notifiable): string
    {
        return '/settings/profile';
    }
}
