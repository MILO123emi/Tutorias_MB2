<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AlcanceCampusService
{
    public function campusDe(User $actor, ?int $pedido): ?int
    {
        // Todo admin, también el principal, trabaja solo con su campus; el campus que pidan se ignora.
        return $actor->campus_id;
    }

    public function filtrarUsuarios(Builder $q, User $actor, ?int $pedido, string $columna = 'campus_id'): Builder
    {
        $id = $this->campusDe($actor, $pedido);

        return $q->whereNotNull($columna)->where($columna, $id);
    }

    public function mismoCampus(User $actor, User $objetivo): bool
    {
        return $actor->campus_id !== null && $actor->campus_id === $objetivo->campus_id;
    }
}
