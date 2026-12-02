<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\PerfilTutor;
use App\Models\SolicitudFoto;
use App\Models\Tutoria;
use App\Models\TutoriaNoRealizada;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class AdminResumenService
{
    /** @return array{fecha: string, contadores: array<string, int>, tutorias_hoy: Collection<int, Tutoria>} */
    public function resumen(?User $actor = null): array
    {
        $fecha = CarbonImmutable::now(config('app.timezone'))->toDateString();
        $campus = $actor && ! $actor->esAdminPrincipal() ? $actor->campus_id : null;
        $tutorias = Tutoria::whereDate('fecha', $fecha)
            ->when($campus, fn ($q) => $q->whereHas('estudiante', fn ($u) => $u->where('campus_id', $campus)))
            ->with(['materia', 'tutor', 'estudiante'])
            ->orderBy('hora_inicio')->orderBy('id')->get();
        $postulaciones = PerfilTutor::where('estado', 'PENDIENTE')->when($campus, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('campus_id', $campus)))->count();
        $fotos = SolicitudFoto::pendientes()->when($campus, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('campus_id', $campus)))->count();

        return [
            'fecha' => $fecha,
            'contadores' => [
                'tutorias_hoy' => $tutorias->count(),
                'no_realizadas_sin_revisar' => TutoriaNoRealizada::sinRevisar()->when($campus, fn ($q) => $q->whereHas('tutoria.estudiante', fn ($u) => $u->where('campus_id', $campus)))->count(),
                'eventos_sin_revisar' => Bitacora::pendientesDeAtencion()->when($campus, fn ($q) => $q->whereHas('actor', fn ($u) => $u->where('campus_id', $campus)))->count(),
                'postulaciones_pendientes' => $postulaciones,
                'fotos_pendientes' => $fotos,
                'aprobaciones_pendientes' => $postulaciones + $fotos,
            ],
            'tutorias_hoy' => $tutorias,
        ];
    }
}
