<?php

namespace App\Services;

use App\Models\Citacion;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Listados del usuario con búsqueda y orden: notificaciones y citaciones. */
class AvisoService
{
    /** @param array{buscar?: mixed, orden?: mixed} $filtros */
    public function notificaciones(User $usuario, array $filtros = []): LengthAwarePaginator
    {
        $orden = Listado::orden($filtros['orden'] ?? null);

        return $usuario->notifications()
            ->reorder()
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->where('data', 'like', $p))
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros))
            ->orderBy('created_at', $orden)->orderBy('id', $orden)
            ->paginate(15)->withQueryString();
    }

    /**
     * @param  array{buscar?: mixed, orden?: mixed}  $filtros
     * @return Collection<int, Citacion>
     */
    public function citaciones(User $usuario, array $filtros = [], int $limite = 20): Collection
    {
        return $this->consultaCitaciones($usuario, $filtros)->limit($limite)->get();
    }

    public function citacionesPaginadas(User $usuario, array $filtros = []): LengthAwarePaginator
    {
        return $this->consultaCitaciones($usuario, $filtros)->paginate(15)->withQueryString();
    }

    private function consultaCitaciones(User $usuario, array $filtros): Builder
    {
        $orden = Listado::orden($filtros['orden'] ?? null);

        return Citacion::where('user_id', $usuario->id)
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->where('mensaje', 'like', $p))
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros))
            ->orderBy('created_at', $orden)->orderBy('id', $orden);
    }
}
