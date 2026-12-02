<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CuentaRechazadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $usuario, public string $categoria, public string $motivo) {}

    public function build(): self
    {
        $etiqueta = match ($this->categoria) {
            'FOTO' => 'Foto',
            'NUMERO_CUENTA' => 'Número de cuenta',
            'CAMPUS' => 'Campus',
            'DATOS' => 'Datos personales',
            'OTRO' => 'Otro',
            default => $this->categoria,
        };

        return $this->subject('Revisá los datos de tu cuenta')->html('<p>Tu cuenta necesita correcciones.</p><p>'.e($etiqueta).': '.e($this->motivo).'</p>');
    }
}
