<?php

namespace App\Services;

use App\Models\Facultad;
use App\Models\Materia;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Catálogo de clases (`materias`) y facultades. Solo lo gestiona el admin principal. */
class CatalogoService
{
    public const POR_PAGINA = 5;

    public function __construct(private readonly BitacoraService $bitacora) {}

    /** @param array{buscar?: ?string, todas?: mixed} $filtros */
    public function facultades(array $filtros): LengthAwarePaginator|Collection
    {
        $consulta = Facultad::query()
            ->withCount('materias')
            ->when($filtros['buscar'] ?? null, fn (Builder $q, string $texto) => $this->buscar($q, $texto))
            ->orderBy('nombre');

        return ! empty($filtros['todas']) ? $consulta->get() : $consulta->paginate(self::POR_PAGINA);
    }

    /** @param array{buscar?: ?string, facultad_id?: ?int, carrera_id?: ?int} $filtros */
    public function materias(array $filtros): LengthAwarePaginator
    {
        return Materia::query()
            ->with(['carrera', 'facultad'])
            ->withExists(['tutorias', 'tutores'])
            ->when($filtros['buscar'] ?? null, fn (Builder $q, string $texto) => $this->buscar($q, $texto))
            ->when($filtros['facultad_id'] ?? null, fn (Builder $q, int $id) => $q->where('facultad_id', $id))
            ->when($filtros['carrera_id'] ?? null, fn (Builder $q, int $id) => $q->where('carrera_id', $id))
            ->orderBy('nombre')
            ->paginate(self::POR_PAGINA);
    }

    /** @param array{codigo: string, nombre: string} $datos */
    public function crearFacultad(User $actor, array $datos): Facultad
    {
        $facultad = Facultad::create($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_CREADO', 'facultades', $facultad->id, "Se creó la facultad {$facultad->codigo} · {$facultad->nombre}.");

        return $facultad->loadCount('materias');
    }

    /** @param array{codigo: string, nombre: string} $datos */
    public function editarFacultad(User $actor, Facultad $facultad, array $datos): Facultad
    {
        $facultad->update($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_EDITADO', 'facultades', $facultad->id, "Se editó la facultad {$facultad->codigo} · {$facultad->nombre}.");

        return $facultad->loadCount('materias');
    }

    public function eliminarFacultad(User $actor, Facultad $facultad): void
    {
        DB::transaction(function () use ($actor, $facultad): void {
            abort_if($facultad->materias()->exists(), 409, 'No se puede eliminar: la facultad tiene clases.');
            $facultad->delete();
            $this->bitacora->registrar($actor, 'CATALOGO_ELIMINADO', 'facultades', $facultad->id, "Se eliminó la facultad {$facultad->codigo} · {$facultad->nombre}.");
        });
    }

    /** @param array{codigo: string, nombre: string, carrera_id: int, facultad_id: int} $datos */
    public function crearMateria(User $actor, array $datos): Materia
    {
        $materia = Materia::create($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_CREADO', 'materias', $materia->id, "Se creó la clase {$materia->codigo} · {$materia->nombre}.");

        return $this->cargar($materia);
    }

    /** @param array{codigo: string, nombre: string, carrera_id: int, facultad_id: int} $datos */
    public function editarMateria(User $actor, Materia $materia, array $datos): Materia
    {
        $materia->update($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_EDITADO', 'materias', $materia->id, "Se editó la clase {$materia->codigo} · {$materia->nombre}.");

        return $this->cargar($materia);
    }

    public function eliminarMateria(User $actor, Materia $materia): void
    {
        DB::transaction(function () use ($actor, $materia): void {
            abort_if($materia->tutorias()->exists() || $materia->tutores()->exists(), 409, 'No se puede eliminar: la clase tiene tutorías o tutores.');
            $materia->delete();
            $this->bitacora->registrar($actor, 'CATALOGO_ELIMINADO', 'materias', $materia->id, "Se eliminó la clase {$materia->codigo} · {$materia->nombre}.");
        });
    }

    private function cargar(Materia $materia): Materia
    {
        return $materia->load(['carrera', 'facultad'])->loadExists(['tutorias', 'tutores']);
    }

    /** Busca por nombre o código (contiene). */
    private function buscar(Builder $consulta, string $texto): Builder
    {
        $patron = '%'.addcslashes(trim($texto), '%_\\').'%';

        return $consulta->where(fn (Builder $q) => $q->where('nombre', 'like', $patron)->orWhere('codigo', 'like', $patron));
    }
}
