<?php

namespace App\Notifications;

use App\Models\Sugerencia;
use App\Models\User;
use App\Notifications\Concerns\AvisoPorCorreo;
use App\Notifications\Concerns\EnvioFcm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SugerenciaRespondida extends Notification implements ShouldQueue
{
    use AvisoPorCorreo, EnvioFcm, Queueable;

    public function __construct(private Sugerencia $sugerencia)
    {
        $this->afterCommit();
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        $tipo = $this->sugerencia->tipo === 'QUEJA' ? 'queja' : 'sugerencia';

        return [
            'tipo' => 'sugerencia_respondida',
            'sugerencia_id' => $this->sugerencia->id,
            'titulo' => 'Respondieron su '.$tipo,
            'mensaje' => 'La administración respondió su '.$tipo.' "'.$this->sugerencia->asunto.'".',
            'respuesta' => $this->sugerencia->respuesta,
        ];
    }

    /** @return array<string, string|null> */
    protected function detallesCorreo(User $notifiable): array
    {
        return ['Respuesta' => $this->sugerencia->respuesta];
    }

    protected function rutaCorreo(User $notifiable): string
    {
        return '/buzon';
    }
}
