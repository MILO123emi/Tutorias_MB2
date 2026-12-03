<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CuentaAprobadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $usuario) {}

    public function build(): self
    {
        return $this->subject('Su cuenta fue aprobada')->html('<p>Hola '.e($this->usuario->name).', su cuenta de Magnus Academy fue aprobada.</p>');
    }
}
