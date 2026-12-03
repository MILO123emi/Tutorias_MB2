<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

trait EnvioFcm
{
    /** @return array<int, string> */
    public function via(User $notifiable): array
    {
        $canales = ['database', FcmChannel::class];
        // El correo solo va en los avisos que van por cola y saben armarlo.
        if ($this instanceof ShouldQueue && method_exists($this, 'toMail') && filled($notifiable->email)) {
            $canales[] = 'mail';
        }

        return $canales;
    }

    /**
     * La campanita y el push no esperan al worker; solo el correo usa la cola.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync', FcmChannel::class => 'sync'];
    }

    /** @return array{titulo: string, mensaje: string, data: array<string, string>} */
    public function toFcm(User $notifiable): array
    {
        $item = $this->toArray($notifiable);
        $data = ['tipo' => $item['tipo'] ?? Str::snake(class_basename($this))];
        foreach (['tutoria_id', 'citacion_id', 'sugerencia_id'] as $key) {
            if (isset($item[$key])) {
                $data[$key] = (string) $item[$key];
            }
        }

        return ['titulo' => (string) $item['titulo'], 'mensaje' => (string) $item['mensaje'], 'data' => $data];
    }
}
