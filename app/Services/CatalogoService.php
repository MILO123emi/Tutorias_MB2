<?php

namespace App\Services;

use App\Models\Carrera;
use App\Models\Materia;
use App\Models\SolicitudEdicionPerfil;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Catálogo de clases (`materias`) y carreras. Solo lo gestiona el admin principal. */
class CatalogoService
{
    public const POR_PAGINA = 5;

    public function __construct(private readonly BitacoraService $bitacora) {}

    /** @param array{buscar?: ?string, todas?: mixed} $filtros */
    public function carreras(array $filtros): LengthAwarePaginator|Collection
    {
        $consulta = Carrera::query()
            ->withCount('materias')->withExists('users')
            ->when($filtros['buscar'] ?? null, fn (Builder $q, string $texto) => $this->buscar($q, $texto))
            ->orderBy('nombre');

        return ! empty($filtros['todas']) ? $consulta->get() : $consulta->paginate(self::POR_PAGINA);
    }

    /** @param array{buscar?: ?string, carrera_id?: ?int} $filtros */
    public function materias(array $filtros): LengthAwarePaginator
    {
        return Materia::query()
            ->with('carrera')
            ->withExists(['tutorias', 'tutores'])
            ->when($filtros['buscar'] ?? null, fn (Builder $q, string $texto) => $this->buscar($q, $texto))
            ->when($filtros['carrera_id'] ?? null, fn (Builder $q, int $id) => $q->where('carrera_id', $id))
            ->orderBy('nombre')
            ->paginate(self::POR_PAGINA);
    }

    /** @param array{codigo: string, nombre: string} $datos */
    public function crearCarrera(User $actor, array $datos): Carrera
    {
        abort_unless($actor->esAdminPrincipal(), 403);
        $carrera = Carrera::create($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_CREADO', 'carreras', $carrera->id, "Se creó la carrera {$carrera->codigo} · {$carrera->nombre}.");

        return $this->conUso($carrera);
    }

    /** @param array{codigo: string, nombre: string} $datos */
    public function editarCarrera(User $actor, Carrera $carrera, array $datos): Carrera
    {
        abort_unless($actor->esAdminPrincipal(), 403);
        $carrera->update($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_EDITADO', 'carreras', $carrera->id, "Se editó la carrera {$carrera->codigo} · {$carrera->nombre}.");

        return $this->conUso($carrera);
    }

    public function eliminarCarrera(User $actor, Carrera $carrera): void
    {
        abort_unless($actor->esAdminPrincipal(), 403);
        DB::transaction(function () use ($actor, $carrera): void {
            abort_if(SolicitudEdicionPerfil::where('estado', 'PENDIENTE')->where('cambios->carrera_id->despues', $carrera->id)->exists(), 409, 'No se puede eliminar: la carrera tiene ediciones de perfil pendientes.');
            abort_if($carrera->materias()->exists() || $carrera->users()->exists(), 409, 'No se puede eliminar: la carrera tiene clases o estudiantes.');
            $carrera->delete();
            $this->bitacora->registrar($actor, 'CATALOGO_ELIMINADO', 'carreras', $carrera->id, "Se eliminó la carrera {$carrera->codigo} · {$carrera->nombre}.");
        });
    }

    /** @param array{codigo: string, nombre: string, carrera_id: int} $datos */
    public function crearMateria(User $actor, array $datos): Materia
    {
        abort_unless($actor->esAdminPrincipal(), 403);
        $materia = Materia::create($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_CREADO', 'materias', $materia->id, "Se creó la clase {$materia->codigo} · {$materia->nombre}.");

        return $this->cargar($materia);
    }

    /** @param array{codigo: string, nombre: string, carrera_id: int} $datos */
    public function editarMateria(User $actor, Materia $materia, array $datos): Materia
    {
        abort_unless($actor->esAdminPrincipal(), 403);
        $materia->update($datos);
        $this->bitacora->registrar($actor, 'CATALOGO_EDITADO', 'materias', $materia->id, "Se editó la clase {$materia->codigo} · {$materia->nombre}.");

        return $this->cargar($materia);
    }

    public function eliminarMateria(User $actor, Materia $materia): void
    {
        abort_unless($actor->esAdminPrincipal(), 403);
        DB::transaction(function () use ($actor, $materia): void {
            abort_if($materia->tutorias()->exists() || $materia->tutores()->exists(), 409, 'No se puede eliminar: la clase tiene tutorías o tutores.');
            $materia->delete();
            $this->bitacora->registrar($actor, 'CATALOGO_ELIMINADO', 'materias', $materia->id, "Se eliminó la clase {$materia->codigo} · {$materia->nombre}.");
        });
    }

    private function cargar(Materia $materia): Materia
    {
        return $materia->load('carrera')->loadExists(['tutorias', 'tutores']);
    }

    private function conUso(Carrera $carrera): Carrera
    {
        return $carrera->loadCount('materias')->loadExists('users');
    }

    /** Busca por nombre o código (contiene). */
    private function buscar(Builder $consulta, string $texto): Builder
    {
        $patron = '%'.addcslashes(trim($texto), '%_\\').'%';

        return $consulta->where(fn (Builder $q) => $q->where('nombre', 'like', $patron)->orWhere('codigo', 'like', $patron));
    }
}
