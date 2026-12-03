<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\PushService;
use Illuminate\Notifications\Notification;

class FcmChannel
{
    public function __construct(private PushService $push) {}

    public function send(User $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toFcm')) {
            return;
        }
        $payload = $notification->toFcm($notifiable);
        $this->push->enviar($notifiable, $payload['titulo'], $payload['mensaje'], $payload['data']);
    }
}
