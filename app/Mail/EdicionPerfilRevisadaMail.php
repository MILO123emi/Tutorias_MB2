<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EdicionPerfilRevisadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $estado, public ?string $motivo = null) {}

    public function build(): self
    {
        $aprobada = $this->estado === 'APROBADA';
        $contenido = $aprobada
            ? 'Los cambios que solicitó en su perfil fueron aprobados.'
            : 'Los cambios que solicitó en su perfil fueron rechazados. Motivo: '.e($this->motivo ?? '');

        return $this->subject($aprobada ? 'Cambios de perfil aprobados' : 'Cambios de perfil rechazados')
            ->html('<p>'.$contenido.'</p>');
    }
}
