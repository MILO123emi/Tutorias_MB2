<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\TutoriaNoRealizada;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ConsultaAdminService
{
    /** @param array<string, mixed> $filtros
     * @return LengthAwarePaginator<int, TutoriaNoRealizada> */
    public function noRealizadas(array $filtros, bool $filtroRevisado, bool $revisado): LengthAwarePaginator
    {
        return TutoriaNoRealizada::query()
            ->with(['tutoria.materia', 'tutoria.tutor', 'tutoria.estudiante', 'reportador', 'revisor'])
            ->when($filtros['tipo'] ?? null, fn (Builder $q, string $tipo) => $q->where('tipo', $tipo))
            ->when($filtroRevisado, fn (Builder $q) => $revisado ? $q->whereNotNull('revisado_at') : $q->sinRevisar())
            ->whereHas('tutoria', fn (Builder $q) => $q
                ->when($filtros['desde'] ?? null, fn (Builder $query, string $desde) => $query->whereDate('fecha', '>=', $desde))
                ->when($filtros['hasta'] ?? null, fn (Builder $query, string $hasta) => $query->whereDate('fecha', '<=', $hasta))
                ->when($filtros['tutor_id'] ?? null, fn (Builder $query, int $id) => $query->where('tutor_id', $id))
                ->when($filtros['estudiante_id'] ?? null, fn (Builder $query, int $id) => $query->where('estudiante_id', $id))
                ->when($filtros['materia_id'] ?? null, fn (Builder $query, int $id) => $query->where('materia_id', $id)))
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();
    }

    /** @param array<string, mixed> $filtros
     * @return LengthAwarePaginator<int, Bitacora> */
    public function bitacora(array $filtros, bool $requiereAtencionSet, bool $requiereAtencion, bool $pendientes): LengthAwarePaginator
    {
        return Bitacora::query()->with(['actor', 'revisor'])
            ->when($filtros['tipo_evento'] ?? null, fn (Builder $q, string $tipo) => $q->where('tipo_evento', $tipo))
            ->when($filtros['actor_id'] ?? null, fn (Builder $q, int $id) => $q->where('actor_id', $id))
            ->when($filtros['entidad'] ?? null, fn (Builder $q, string $entidad) => $q->where('entidad', $entidad))
            ->when($filtros['entidad_id'] ?? null, fn (Builder $q, int $id) => $q->where('entidad_id', $id))
            ->when($requiereAtencionSet, fn (Builder $q) => $q->where('requiere_atencion', $requiereAtencion))
            ->when($pendientes, fn (Builder $q) => $q->pendientesDeAtencion())
            ->when($filtros['desde'] ?? null, fn (Builder $q, string $desde) => $q->whereDate('created_at', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn (Builder $q, string $hasta) => $q->whereDate('created_at', '<=', $hasta))
            ->latest()->orderByDesc('id')->paginate(20)->withQueryString();
    }
}
