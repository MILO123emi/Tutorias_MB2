<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Concerns\EnvioFcm;
use Illuminate\Notifications\Notification;

class CuentaRevisada extends Notification
{
    use EnvioFcm;

    public function __construct(private string $estado, private ?string $categoria, private ?string $motivo) {}

    /** @return array{tipo: string, estado: string, titulo: string, mensaje: string, categoria_motivo: ?string, motivo: ?string} */
    public function toArray(User $notifiable): array
    {
        $aprobada = $this->estado === 'APROBADA';

        return [
            'tipo' => $aprobada ? 'cuenta_aprobada' : 'cuenta_rechazada',
            'estado' => $this->estado,
            'titulo' => $aprobada ? 'Cuenta aprobada' : 'Cuenta rechazada',
            'mensaje' => $aprobada ? 'Su cuenta fue aprobada. Ya puede ingresar.' : 'Su cuenta fue rechazada. Revise el motivo y corrija sus datos.',
            'categoria_motivo' => $this->categoria,
            'motivo' => $this->motivo,
        ];
    }
}
