<?php

namespace App\Notifications;

use App\Models\Citacion;
use App\Models\User;
use App\Notifications\Concerns\AvisoPorCorreo;
use App\Notifications\Concerns\EnvioFcm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CitacionRecibida extends Notification implements ShouldQueue
{
    use AvisoPorCorreo, EnvioFcm, Queueable;

    public function __construct(private Citacion $citacion)
    {
        $this->afterCommit();
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        return [
            'citacion_id' => $this->citacion->id,
            'titulo' => 'Tiene una citación',
            'mensaje' => $this->citacion->mensaje,
            'fecha_cita' => $this->citacion->fecha_cita?->toIso8601String(),
        ];
    }

    /** @return array<string, string|null> */
    protected function detallesCorreo(User $notifiable): array
    {
        return [
            'Fecha de la cita' => $this->citacion->fecha_cita?->format('d/m/Y'),
            'Qué hacer' => 'Abra la sección Avisos y marque la citación como enterada.',
        ];
    }

    protected function rutaCorreo(User $notifiable): string
    {
        return '/avisos';
    }
}
