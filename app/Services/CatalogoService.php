<?php

namespace App\Services;

use App\Models\Carrera;
use App\Models\Materia;
use App\Models\SolicitudEdicionPerfil;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Catálogo de clases (`materias`) y carreras. Solo lo gestiona el admin principal. */
class CatalogoService
{
    public const POR_PAGINA = 5;

    public const MAX_FILAS_IMPORTACION = 1000;

    public function __construct(private readonly BitacoraService $bitacora) {}

    /** @param array{buscar?: ?string, todas?: mixed} $filtros */
    public function carreras(array $filtros): LengthAwarePaginator|Collection
    {
        $consulta = Carrera::query()
            ->withCount('materias')->withExists('users')
            ->when($filtros['buscar'] ?? null, fn (Builder $q, string $texto) => $this->buscar($q, $texto));
        Listado::filtrarFechas($consulta, $filtros);
        $this->ordenar($consulta, $filtros['orden'] ?? null);

        return ! empty($filtros['todas']) ? $consulta->get() : $consulta->paginate(self::POR_PAGINA);
    }

    /** @param array{buscar?: ?string, carrera_id?: ?int} $filtros */
    public function materias(array $filtros): LengthAwarePaginator
    {
        $consulta = Materia::query()
            ->with('carrera')
            ->withExists(['tutorias', 'tutores'])
            ->when($filtros['buscar'] ?? null, fn (Builder $q, string $texto) => $this->buscar($q, $texto))
            ->when($filtros['carrera_id'] ?? null, fn (Builder $q, mixed $id) => $id === 'generales' ? $q->whereNull('carrera_id') : $q->where('carrera_id', $id));

        Listado::filtrarFechas($consulta, $filtros);

        return $this->ordenar($consulta, $filtros['orden'] ?? null)->paginate(self::POR_PAGINA);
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

    /**
     * Importa clases desde el texto de un CSV (codigo, nombre, carrera_codigo; separador "," o ";").
     * Cada fila se valida como al crear una clase: las válidas se guardan y las demás salen en el reporte.
     *
     * @return array{importadas: int, total: int, errores: array<int, array{fila: int, codigo: string, motivo: string}>}
     */
    public function importarMaterias(User $actor, string $contenido): array
    {
        abort_unless($actor->esAdminPrincipal(), 403);

        $filas = $this->leerCsv($contenido);
        $carreras = Carrera::whereNotNull('codigo')->get()
            ->keyBy(fn (Carrera $c) => $this->normalizarCodigoCarrera($c->codigo));

        $importadas = 0;
        $errores = [];
        foreach ($filas as $numero => $fila) {
            $codigo = mb_strtoupper(trim($fila['codigo']));
            $nombre = trim($fila['nombre']);
            $codigoCarrera = $this->normalizarCodigoCarrera($fila['carrera_codigo']);

            $carrera = $codigoCarrera === '' ? null : $carreras->get($codigoCarrera);
            if ($codigoCarrera !== '' && ! $carrera) {
                $errores[] = ['fila' => $numero, 'codigo' => $codigo, 'motivo' => "La carrera \"{$fila['carrera_codigo']}\" no existe."];

                continue;
            }

            $validador = Validator::make(
                ['codigo' => $codigo, 'nombre' => $nombre, 'carrera_id' => $carrera?->id],
                [
                    'codigo' => ['required', 'string', 'max:20', Rule::unique('materias', 'codigo')],
                    'nombre' => ['required', 'string', 'max:120', Rule::unique('materias', 'nombre')->where('carrera_id', $carrera?->id)],
                    'carrera_id' => ['nullable', 'integer'],
                ],
                [
                    'codigo.required' => 'Falta el código de la clase.',
                    'codigo.max' => 'El código puede tener hasta 20 caracteres.',
                    'codigo.unique' => 'Ya existe una clase con ese código.',
                    'nombre.required' => 'Falta el nombre de la clase.',
                    'nombre.max' => 'El nombre puede tener hasta 120 caracteres.',
                    'nombre.unique' => 'Esa carrera ya tiene una clase con ese nombre.',
                ],
            );
            if ($validador->fails()) {
                $errores[] = ['fila' => $numero, 'codigo' => $codigo, 'motivo' => $validador->errors()->first()];

                continue;
            }

            try {
                DB::transaction(fn () => Materia::create($validador->validated()));
                $importadas++;
            } catch (UniqueConstraintViolationException) {
                $errores[] = ['fila' => $numero, 'codigo' => $codigo, 'motivo' => 'Ya existe una clase con ese código o nombre.'];
            }
        }

        $this->bitacora->registrar($actor, 'CATALOGO_IMPORTADO', 'materias', null,
            "Se importaron {$importadas} clases desde un archivo CSV"
            .($errores ? ' y '.count($errores).' filas tuvieron error.' : '.'));

        return ['importadas' => $importadas, 'total' => count($filas), 'errores' => $errores];
    }

    /**
     * Lee el CSV y devuelve las filas con datos, con la clave igual al número de fila del archivo.
     *
     * @return array<int, array{codigo: string, nombre: string, carrera_codigo: string}>
     */
    private function leerCsv(string $contenido): array
    {
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido) ?? $contenido;
        // Excel en español suele guardar en Windows-1252.
        if (! mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        }

        $primera = strtok($contenido, "\n") ?: '';
        $separador = substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',';

        $flujo = fopen('php://temp', 'r+');
        fwrite($flujo, $contenido);
        rewind($flujo);

        $columnas = null;
        $filas = [];
        $numero = 0;
        while (($registro = fgetcsv($flujo, 0, $separador, '"', '')) !== false) {
            $numero++;
            if ($columnas === null) {
                $encabezado = array_map(fn ($c) => mb_strtolower(trim((string) $c)), $registro);
                $columnas = ['codigo' => array_search('codigo', $encabezado, true), 'nombre' => array_search('nombre', $encabezado, true), 'carrera_codigo' => array_search('carrera_codigo', $encabezado, true)];
                if (in_array(false, $columnas, true)) {
                    fclose($flujo);
                    throw ValidationException::withMessages(['archivo' => 'El archivo debe tener las columnas: codigo, nombre, carrera_codigo.']);
                }

                continue;
            }
            if (count(array_filter($registro, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            if (count($filas) >= self::MAX_FILAS_IMPORTACION) {
                fclose($flujo);
                throw ValidationException::withMessages(['archivo' => 'El archivo tiene más de '.self::MAX_FILAS_IMPORTACION.' filas. Divídalo en partes.']);
            }
            $filas[$numero] = [
                'codigo' => (string) ($registro[$columnas['codigo']] ?? ''),
                'nombre' => (string) ($registro[$columnas['nombre']] ?? ''),
                'carrera_codigo' => (string) ($registro[$columnas['carrera_codigo']] ?? ''),
            ];
        }
        fclose($flujo);

        if ($columnas === null) {
            throw ValidationException::withMessages(['archivo' => 'El archivo está vacío.']);
        }

        return $filas;
    }

    private function normalizarCodigoCarrera(?string $codigo): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', '', (string) $codigo));
    }

    private function cargar(Materia $materia): Materia
    {
        return $materia->load('carrera')->loadExists(['tutorias', 'tutores']);
    }

    private function conUso(Carrera $carrera): Carrera
    {
        return $carrera->loadCount('materias')->loadExists('users');
    }

    /** Sin orden elegido, alfabético; con "asc" o "desc", por fecha de alta. */
    private function ordenar(Builder $consulta, mixed $orden): Builder
    {
        $orden = Listado::orden($orden, '');

        return $orden === ''
            ? $consulta->orderBy('nombre')
            : $consulta->orderBy('created_at', $orden)->orderBy('id', $orden);
    }

    /** Busca por nombre o código (contiene). */
    private function buscar(Builder $consulta, string $texto): Builder
    {
        $patron = '%'.addcslashes(trim($texto), '%_\\').'%';

        return $consulta->where(fn (Builder $q) => $q->where('nombre', 'like', $patron)->orWhere('codigo', 'like', $patron));
    }
}
