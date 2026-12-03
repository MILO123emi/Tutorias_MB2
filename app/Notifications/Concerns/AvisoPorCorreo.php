<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Manda por correo el mismo aviso de la campanita. El correo sale por la cola;
 * la campanita y el push siguen saliendo al momento (ver EnvioFcm::viaConnections).
 */
trait AvisoPorCorreo
{
    public function toMail(User $notifiable): MailMessage
    {
        $aviso = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject((string) $aviso['titulo'])
            ->view('emails.aviso', [
                'nombre' => $notifiable->name,
                'titulo' => (string) $aviso['titulo'],
                'mensaje' => (string) $aviso['mensaje'],
                'detalles' => array_filter($this->detallesCorreo($notifiable), fn ($valor) => filled($valor)),
                'enlace' => url($this->rutaCorreo($notifiable)),
            ]);
    }

    /**
     * Filas extra del correo, como "Fecha" o "Motivo".
     *
     * @return array<string, string|null>
     */
    protected function detallesCorreo(User $notifiable): array
    {
        return [];
    }

    protected function rutaCorreo(User $notifiable): string
    {
        return '/dashboard';
    }
}
