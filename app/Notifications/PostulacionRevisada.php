<?php

namespace App\Notifications;

use App\Models\PerfilTutor;
use App\Models\User;
use App\Notifications\Concerns\AvisoPorCorreo;
use App\Notifications\Concerns\EnvioFcm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PostulacionRevisada extends Notification implements ShouldQueue
{
    use AvisoPorCorreo, EnvioFcm, Queueable;

    public function __construct(private PerfilTutor $perfil, private string $estado, private ?string $motivo)
    {
        $this->afterCommit();
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        $aprobada = $this->estado === 'APROBADO';

        return [
            'perfil_tutor_id' => $this->perfil->id,
            'estado' => $this->estado,
            'titulo' => $aprobada ? '¡Ya es tutor!' : 'Postulación rechazada',
            'mensaje' => $aprobada ? 'Su postulación como tutor fue aprobada.' : 'Su postulación como tutor fue rechazada.',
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
        return $this->estado === 'APROBADO' ? '/tutor/agenda' : '/estudiante/postulacion';
    }
}
