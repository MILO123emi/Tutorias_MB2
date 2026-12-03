<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Support\Str;

trait EnvioFcm
{
    /** @return array<int, string> */
    public function via(User $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /** @return array{titulo: string, mensaje: string, data: array<string, string>} */
    public function toFcm(User $notifiable): array
    {
        $item = $this->toArray($notifiable);
        $data = ['tipo' => $item['tipo'] ?? Str::snake(class_basename($this))];
        foreach (['tutoria_id', 'citacion_id'] as $key) {
            if (isset($item[$key])) {
                $data[$key] = (string) $item[$key];
            }
        }

        return ['titulo' => (string) $item['titulo'], 'mensaje' => (string) $item['mensaje'], 'data' => $data];
    }
}
