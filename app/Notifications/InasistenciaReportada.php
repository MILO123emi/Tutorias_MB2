<?php

namespace App\Notifications;

use App\Models\Tutoria;
use App\Models\User;
use App\Notifications\Concerns\AvisoPorCorreo;
use App\Notifications\Concerns\EnvioFcm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

// Avisa a la otra parte que se reportó una inasistencia, sin compartir el motivo privado.
class InasistenciaReportada extends Notification implements ShouldQueue
{
    use AvisoPorCorreo, EnvioFcm, Queueable;

    public function __construct(public Tutoria $tutoria)
    {
        $this->afterCommit();
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        return [
            'tutoria_id' => $this->tutoria->id,
            'titulo' => 'Inasistencia reportada',
            'mensaje' => 'Se reportó una inasistencia en la tutoría de '.$this->tutoria->materia->nombre.'.',
            'fecha' => $this->tutoria->fecha->format('Y-m-d'),
            'hora_inicio' => $this->tutoria->hora_inicio,
        ];
    }

    /** @return array<string, string|null> */
    protected function detallesCorreo(User $notifiable): array
    {
        return [
            'Materia' => $this->tutoria->materia->nombre,
            'Fecha' => $this->tutoria->fecha->format('d/m/Y'),
            'Hora' => sprintf('%02d:00 (hora de Honduras)', $this->tutoria->hora_inicio),
        ];
    }

    protected function rutaCorreo(User $notifiable): string
    {
        return $notifiable->id === $this->tutoria->tutor_id ? '/tutor/agenda' : '/estudiante/mis-tutorias';
    }
}
