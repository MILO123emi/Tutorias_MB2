<?php

namespace App\Notifications;

use App\Models\Tutoria;
use App\Models\User;
use App\Notifications\Concerns\EnvioFcm;
use Illuminate\Notifications\Notification;

// Avisa a la contraparte sin compartir el motivo privado.
class TutoriaCancelada extends Notification
{
    use EnvioFcm;

    public function __construct(public Tutoria $tutoria) {}

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        return [
            'tutoria_id' => $this->tutoria->id,
            'titulo' => 'Tutoría cancelada',
            'mensaje' => 'Se canceló la tutoría de '.$this->tutoria->materia->nombre.'.',
            'fecha' => $this->tutoria->fecha->format('Y-m-d'),
            'hora_inicio' => $this->tutoria->hora_inicio,
        ];
    }
}
