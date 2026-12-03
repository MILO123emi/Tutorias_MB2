<?php

namespace App\Services;

use App\Models\Materia;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MateriasTutorService
{
    public function __construct(private BitacoraService $bitacora) {}

    /** @return Collection<int, Materia> */
    public function disponibles(User $tutor): Collection
    {
        return Materia::where('carrera_id', $tutor->carrera_id)->orderBy('nombre')->get();
    }

    /** @param array<int, int> $ids
     * @return Collection<int, Materia> */
    public function actualizar(User $tutor, array $ids): Collection
    {
        return DB::transaction(function () use ($tutor, $ids): Collection {
            $tutor->materias()->sync($ids);
            $this->bitacora->registrar($tutor, 'TUTOR_MATERIAS_ACTUALIZADAS', 'users', $tutor->id);

            return $tutor->materias()->orderBy('nombre')->get();
        });
    }
}
