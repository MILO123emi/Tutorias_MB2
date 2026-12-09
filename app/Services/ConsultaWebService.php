<?php

namespace App\Services;

use App\Models\Materia;
use App\Models\Tutoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ConsultaWebService
{
    /** @param array<string, mixed> $datos
     * @return LengthAwarePaginator<int, User> */
    public function tutores(User $usuario, array $datos): LengthAwarePaginator
    {
        $carrera = $datos['carrera_id'] ?? $usuario->carrera_id;
        $materia = $datos['materia_id'] ?? $datos['asignatura_id'] ?? null;
        $materia = is_int($materia) || (is_string($materia) && ctype_digit($materia)) ? (int) $materia : null;
        if ($materia !== null && Materia::whereKey($materia)->whereNull('carrera_id')->exists()) {
            $carrera = 'todas';
        }
        $modalidad = is_string($datos['modalidad'] ?? null) ? $datos['modalidad'] : null;
        $buscar = is_string($datos['buscar'] ?? null) ? trim($datos['buscar']) : '';

        return User::query()->where('activo', true)
            ->where('campus_id', $usuario->campus_id)
            ->whereHas('perfilTutor', fn (Builder $q) => $q->where('estado', 'APROBADO'))
            ->whereKeyNot($usuario->id)
            ->when($carrera !== null && $carrera !== 'todas', fn (Builder $q) => $q->where('carrera_id', (int) $carrera))
            ->when($materia !== null, fn (Builder $q) => $q->whereHas('materias', fn (Builder $m) => $m->whereKey((int) $materia)))
            ->when($modalidad !== null, fn (Builder $q) => $q->whereHas('disponibilidad', fn (Builder $d) => $d->where('modalidad', $modalidad)))
            ->when($buscar !== '', fn (Builder $q) => $q->where('name', 'like', '%'.addcslashes($buscar, '%_\\').'%'))
            ->with(['carrera', 'materias' => fn ($m) => $m->orderBy('nombre'), 'perfilTutor'])
            ->orderBy('name')->paginate(15)->withQueryString();
    }

    public function tutor(int $id, User $actor): User
    {
        return User::query()->where('activo', true)->where('campus_id', $actor->campus_id)
            ->whereHas('perfilTutor', fn (Builder $q) => $q->where('estado', 'APROBADO'))
            ->with(['carrera', 'materias' => fn ($m) => $m->orderBy('nombre'), 'perfilTutor'])
            ->findOrFail($id);
    }

    /** @return LengthAwarePaginator<int, Tutoria> */
    public function misTutorias(User $usuario, string $tipo, array $filtros = []): LengthAwarePaginator
    {
        // Próximas: la más cercana primero; historial: la más reciente primero.
        $orden = Listado::orden($filtros['orden'] ?? null, $tipo === 'proximas' ? 'asc' : 'desc');

        return Tutoria::query()->where('estudiante_id', $usuario->id)
            ->when($tipo === 'proximas', fn ($q) => $q->where('estado', 'CONFIRMADA'), fn ($q) => $q->where('estado', '!=', 'CONFIRMADA'))
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->where(fn ($w) => $w
                ->whereHas('materia', fn ($m) => $m->where('nombre', 'like', $p))
                ->orWhereHas('tutor', fn ($u) => $u->where('name', 'like', $p))))
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros, 'fecha'))
            ->orderBy('fecha', $orden)->orderBy('hora_inicio', $orden)->orderBy('id', $orden)
            ->with(['materia', 'tutor', 'evaluacion'])->paginate(15)->withQueryString();
    }

    /** @return LengthAwarePaginator<int, Tutoria> */
    public function agenda(User $usuario, string $tipo, array $filtros = []): LengthAwarePaginator
    {
        $orden = Listado::orden($filtros['orden'] ?? null, $tipo === 'historial' ? 'desc' : 'asc');

        return Tutoria::where('tutor_id', $usuario->id)
            ->when(Listado::patron($filtros['buscar'] ?? null), fn ($q, string $p) => $q->where(fn ($w) => $w
                ->whereHas('materia', fn ($m) => $m->where('nombre', 'like', $p))
                ->orWhereHas('estudiante', fn ($u) => $u->where('name', 'like', $p))))
            ->when($tipo === 'hoy', fn ($q) => $q->where('fecha', today()->toDateString())->whereNotIn('estado', ['CANCELADA_TUTOR', 'CANCELADA_ESTUDIANTE']))
            ->when($tipo === 'proximas', fn ($q) => $q->where('estado', 'CONFIRMADA'))
            ->when($tipo === 'historial', fn ($q) => $q->where('estado', '!=', 'CONFIRMADA'))
            ->tap(fn ($q) => Listado::filtrarFechas($q, $filtros, 'fecha'))
            ->orderBy('fecha', $orden)->orderBy('hora_inicio', $orden)
            ->orderBy('id')->with(['materia', 'estudiante', 'evaluacion'])->paginate(15)->withQueryString();
    }
}
