<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Response;
use Illuminate\Pagination\PaginationState;
use Illuminate\Pagination\Paginator;

/**
 * Arma los reportes descargables (CSV y PDF) reusando los servicios de los listados,
 * así el alcance por campus y los permisos son los mismos que en pantalla.
 */
class ReporteService
{
    public const TIPOS = ['resumen', 'programa', 'no-realizadas', 'bitacora', 'evaluaciones', 'tutor'];

    public const TIPOS_RUTA = 'resumen|programa|no-realizadas|bitacora|evaluaciones|tutor';

    // Tope de páginas al recorrer un listado (20 filas por página como máximo).
    private const MAX_PAGINAS = 250;

    private const ESTADOS = [
        'CONFIRMADA' => 'Confirmada', 'COMPLETADA' => 'Completada', 'CANCELADA_TUTOR' => 'Cancelada por el tutor',
        'CANCELADA_ESTUDIANTE' => 'Cancelada por el estudiante', 'NO_ASISTIO_TUTOR' => 'El tutor no llegó',
        'NO_ASISTIO_ESTUDIANTE' => 'El estudiante no asistió', 'SIN_CONFIRMAR' => 'Sin confirmar',
    ];

    private const CONTADORES = [
        'tutorias_hoy' => 'Tutorías de hoy',
        'no_realizadas_sin_revisar' => 'No realizadas por revisar',
        'eventos_sin_revisar' => 'Eventos por revisar',
        'postulaciones_pendientes' => 'Postulaciones pendientes',
        'fotos_pendientes' => 'Fotos pendientes',
        'cuentas_pendientes' => 'Cuentas pendientes',
        'sugerencias_sin_responder' => 'Buzón sin responder',
        'estudiantes_registrados' => 'Estudiantes registrados (sin ser tutores)',
        'tutores_registrados' => 'Tutores registrados',
    ];

    private const ETIQUETAS_FILTRO = [
        'facultad' => 'Facultad', 'buscar' => 'Búsqueda', 'orden' => 'Orden', 'tipo' => 'Tipo', 'grupo' => 'Grupo', 'revisado' => 'Revisadas',
        'desde' => 'Desde', 'hasta' => 'Hasta', 'tutor_id' => 'Tutor (id)', 'estudiante_id' => 'Estudiante (id)',
        'materia_id' => 'Clase (id)', 'tipo_evento' => 'Evento', 'actor_id' => 'Actor (id)', 'usuario' => 'Usuario',
        'entidad' => 'Entidad', 'entidad_id' => 'Entidad (id)', 'requiere_atencion' => 'Requiere atención',
        'pendientes' => 'Solo pendientes', 'puntuacion' => 'Puntuación', 'solo_con_comentario' => 'Solo con comentario',
    ];

    public function __construct(
        private AdminResumenService $resumen,
        private ProgramaAdminService $programa,
        private ConsultaAdminService $consultas,
        private UsuarioAdminService $usuarios,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{titulo: string, archivo: string, filtros: array<string, string>, columnas: array<int, string>, filas: array<int, array<int, string|int|float>>}
     */
    public function generar(User $actor, string $tipo, array $filtros = []): array
    {
        abort_unless(in_array($tipo, self::TIPOS, true), 404);
        abort_unless($actor->esAdmin(), 403);
        $filtros = array_filter($filtros, fn ($valor) => $valor !== null && $valor !== '');

        [$titulo, $columnas, $filas] = match ($tipo) {
            'resumen' => $this->resumenCampus($actor, $filtros),
            'programa' => $this->programaCompleto($actor, $filtros),
            'no-realizadas' => $this->noRealizadas($actor, $filtros),
            'bitacora' => $this->bitacora($actor, $filtros),
            'evaluaciones' => $this->evaluaciones($actor, $filtros),
            'tutor' => $this->tutor($actor, (int) ($filtros['usuario_id'] ?? 0)),
        };

        $graficas = $this->graficas($actor, $tipo, $filtros);

        // Programa es de todo el programa salvo que se filtre un campus; los demás, del campus del usuario.
        $campus = $tipo === 'programa'
            ? (isset($filtros['campus_id']) ? Campus::find((int) $filtros['campus_id'])?->nombre : null)
            : $actor->campus?->nombre;

        return [
            'alcance' => $campus !== null ? 'Campus '.$campus : ($tipo === 'programa' ? 'Todos los campus' : null),
            'graficas' => $graficas,
            'titulo' => $titulo,
            'archivo' => 'reporte-'.$tipo.'-'.CarbonImmutable::now(config('app.timezone'))->format('Ymd-Hi'),
            'filtros' => $this->filtrosVisibles($filtros),
            'columnas' => $columnas,
            'filas' => $filas,
        ];
    }

    /** @param array{titulo: string, columnas: array<int, string>, filas: array<int, array<int, mixed>>} $reporte */
    public function csv(array $reporte): string
    {
        $flujo = fopen('php://temp', 'r+');
        fwrite($flujo, "\xEF\xBB\xBF");
        fputcsv($flujo, $reporte['columnas'], ',', '"', '');
        foreach ($reporte['filas'] as $fila) {
            fputcsv($flujo, array_map($this->celdaSegura(...), $fila), ',', '"', '');
        }
        rewind($flujo);
        $contenido = stream_get_contents($flujo);
        fclose($flujo);

        return $contenido;
    }

    /** @param array<string, mixed> $reporte */
    public function respuestaCsv(array $reporte): Response
    {
        return response($this->csv($reporte), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$reporte['archivo'].'.csv"',
        ]);
    }

    /** @param array<string, mixed> $reporte */
    public function respuestaPdf(array $reporte, User $actor): Response
    {
        $pdf = Pdf::loadView('reportes.pdf', [
            'reporte' => $reporte,
            'generado' => CarbonImmutable::now(config('app.timezone'))->format('d/m/Y H:i'),
            'alcance' => $reporte['alcance'] ?? null,
        ])->setPaper('a4', count($reporte['columnas']) > 5 ? 'landscape' : 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$reporte['archivo'].'.pdf"',
        ]);
    }

    /** @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>} */
    private function resumenCampus(User $actor, array $filtros): array
    {
        $datos = $this->resumen->resumen($actor);
        $graficas = $this->resumen->graficas($actor, null, Listado::buscar($filtros['facultad'] ?? null));
        $filas = [];
        foreach (self::CONTADORES as $clave => $nombre) {
            $filas[] = ['Contadores', $nombre, $datos['contadores'][$clave] ?? 0];
        }
        foreach ($graficas['estados'] as $fila) {
            $filas[] = ['Tutorías por estado', $this->estado($fila['nombre']), $fila['total']];
        }
        foreach ($graficas['semanales'] as $fila) {
            $filas[] = ['Tutorías por semana', 'Semana del '.$fila['semana'], $fila['total']];
        }
        foreach ($graficas['materias'] as $fila) {
            $filas[] = ['Clases con más tutorías', $fila['nombre'], $fila['total']];
        }
        foreach ($graficas['carreras'] as $fila) {
            $filas[] = ['Tutorías por carrera', $fila['nombre'], $fila['total']];
        }

        return ['Resumen del campus', ['Sección', 'Concepto', 'Total'], $filas];
    }

    /** @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>} */
    private function programaCompleto(User $actor, array $filtros): array
    {
        abort_unless($actor->esAdminPrincipal(), 403);
        $datos = $this->programa->comparacion();
        $tutorias = collect($datos['tutorias'])->keyBy('nombre');
        $noRealizadas = collect($datos['noRealizadas'])->keyBy('nombre');
        $estrellas = collect($datos['estrellas'])->keyBy('nombre');
        $filas = [];
        foreach ($datos['becados_por_campus'] as $sede) {
            $nombre = $sede['nombre'];
            $total = $tutorias->has($nombre)
                ? array_sum(array_filter($tutorias[$nombre], 'is_int')) : 0;
            $filas[] = [
                $nombre, $sede['estudiantes'], $sede['tutores'], $total,
                $noRealizadas[$nombre]['casos'] ?? 0, $noRealizadas[$nombre]['total'] ?? 0, $estrellas[$nombre]['total'] ?? 0,
            ];
        }

        foreach ($this->resumen->graficasPrograma($actor, null, Listado::buscar($filtros['facultad'] ?? null))['carreras'] as $carrera) {
            $filas[] = ['Tutorías por carrera', $carrera['nombre'], '', $carrera['total'], '', '', ''];
        }

        return [
            'Comparación del programa por campus',
            ['Campus', 'Estudiantes', 'Tutores', 'Tutorías', 'No realizadas', 'Tasa no realizadas (%)', 'Promedio de estrellas'],
            $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>}
     */
    private function noRealizadas(User $actor, array $filtros): array
    {
        $conRevisado = array_key_exists('revisado', $filtros);
        $revisado = filter_var($filtros['revisado'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $filas = [];
        foreach ($this->recorrer(fn () => $this->consultas->noRealizadas($filtros, $conRevisado, $revisado, $actor)) as $item) {
            $tutoria = $item->tutoria;
            $filas[] = [
                $item->id, $this->fecha($tutoria?->fecha), $this->estado($item->tipo), $tutoria?->materia?->nombre ?? '',
                $tutoria?->tutor?->name ?? '', $tutoria?->estudiante?->name ?? '', $item->reportador?->name ?? '',
                (string) $item->motivo_para_admin, $item->revisado_at ? 'Sí' : 'No', $this->fecha($item->created_at, true),
            ];
        }

        return [
            'Tutorías no realizadas',
            ['Id', 'Fecha de la tutoría', 'Tipo', 'Clase', 'Tutor', 'Estudiante', 'Reportado por', 'Motivo', 'Revisada', 'Fecha del reporte'],
            $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>}
     */
    private function bitacora(User $actor, array $filtros): array
    {
        $conAtencion = array_key_exists('requiere_atencion', $filtros);
        $atencion = filter_var($filtros['requiere_atencion'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $pendientes = filter_var($filtros['pendientes'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $filas = [];
        foreach ($this->recorrer(fn () => $this->consultas->bitacora($filtros, $conAtencion, $atencion, $pendientes, $actor)) as $evento) {
            $filas[] = [
                $evento->id, $this->fecha($evento->created_at, true), $evento->tipo_evento, $evento->actor?->name ?? 'Sistema',
                $evento->actor?->rol ?? '', $evento->entidad ?? '', $evento->entidad_id ?? '', (string) $evento->detalle,
                $evento->requiere_atencion ? 'Sí' : 'No', $evento->revisado_at ? 'Sí' : 'No',
            ];
        }

        return [
            'Bitácora',
            ['Id', 'Fecha', 'Evento', 'Actor', 'Rol', 'Entidad', 'Id de entidad', 'Detalle', 'Requiere atención', 'Revisado'],
            $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>}
     */
    private function evaluaciones(User $actor, array $filtros): array
    {
        $filas = [];
        foreach ($this->recorrer(fn () => $this->consultas->evaluaciones($actor, $filtros)['evaluaciones']) as $evaluacion) {
            $filas[] = [
                $this->fecha($evaluacion->created_at, true), $evaluacion->tutor?->name ?? '', $evaluacion->estudiante?->name ?? '',
                $evaluacion->tutoria?->materia?->nombre ?? '', $evaluacion->puntuacion, (string) $evaluacion->comentario,
            ];
        }

        return ['Evaluaciones', ['Fecha', 'Tutor', 'Estudiante', 'Clase', 'Puntuación', 'Comentario'], $filas];
    }

    /** @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>} */
    private function tutor(User $actor, int $usuarioId): array
    {
        // El servicio valida el alcance de campus y responde 404 si no es un tutor visible.
        $datos = $this->usuarios->tutoriasCompletadas($actor, $usuarioId);
        $nombre = User::whereKey($usuarioId)->value('name');
        $filas = [
            ['Resumen', 'Tutorías completadas', $datos['completadas']],
            ['Resumen', 'Horas', $datos['horas']],
            ['Resumen', 'Última completada', $datos['ultima_completada'] ?? 'Sin tutorías completadas'],
        ];
        foreach ($datos['por_clase'] as $fila) {
            $filas[] = ['Completadas por clase', $fila['materia']['codigo'].' · '.$fila['materia']['nombre'], $fila['completadas']];
        }
        foreach ($datos['por_mes'] as $fila) {
            $filas[] = ['Completadas por mes', $fila['mes'], $fila['total']];
        }
        foreach ($datos['por_resultado'] as $fila) {
            $filas[] = ['Realizadas, canceladas y rechazadas', $fila['nombre'], $fila['total']];
        }

        return ['Tutor: '.$nombre, ['Sección', 'Concepto', 'Valor'], $filas];
    }

    private function graficas(User $actor, string $tipo, array $filtros): array
    {
        $facultad = Listado::buscar($filtros['facultad'] ?? null);
        $grupos = [];
        if (in_array($tipo, ['resumen', 'programa'], true)) {
            $datos = $tipo === 'resumen' ? $this->resumen->graficas($actor, null, $facultad) : $this->resumen->graficasPrograma($actor, null, $facultad);
            $grupos = [
                'Tutorías por estado' => $datos['estados'],
                'Tutorías por semana' => $datos['semanales'],
                'Clases con más tutorías' => $datos['materias'],
                'Tutorías por carrera' => $datos['carreras'],
            ];
            if ($tipo === 'programa') {
                $comparacion = $this->programa->comparacion();
                $grupos['Tutorías por campus y estado'] = [];
                foreach ($comparacion['tutorias'] as $campus) {
                    foreach ($comparacion['estados'] as $estado) {
                        $grupos['Tutorías por campus y estado'][] = ['nombre' => $campus['nombre'].' · '.$this->estado($estado), 'total' => $campus[$estado] ?? 0, 'estado' => $estado];
                    }
                }
                $grupos['Tasa de no realizadas por campus (%)'] = $comparacion['noRealizadas'];
                $grupos['Promedio de estrellas por campus'] = $comparacion['estrellas'];
            }
        } elseif ($tipo === 'tutor') {
            $datos = $this->usuarios->tutoriasCompletadas($actor, (int) ($filtros['usuario_id'] ?? 0));
            $grupos = [
                'Completadas por clase' => array_map(fn ($fila) => ['nombre' => $fila['materia']['nombre'], 'total' => $fila['completadas']], $datos['por_clase']),
                'Completadas por mes' => $datos['por_mes'],
                'Realizadas, canceladas y rechazadas' => $datos['por_resultado'],
            ];
        }
        $paleta = ['#0879B9', '#168A65', '#B66A08', '#6755B6', '#BD3F62', '#335DA8', '#517A31', '#0E9AA7', '#C2410C', '#7C3AED'];
        $estados = ['COMPLETADA' => '#168A65', 'CONFIRMADA' => '#0879B9', 'SIN_CONFIRMAR' => '#B66A08', 'CANCELADA_TUTOR' => '#BD3F62', 'CANCELADA_ESTUDIANTE' => '#E07A93', 'NO_ASISTIO_TUTOR' => '#6755B6', 'NO_ASISTIO_ESTUDIANTE' => '#64748B', 'Realizadas' => '#168A65', 'Canceladas' => '#B66A08', 'Rechazadas' => '#BD3F62'];
        $resultado = [];
        foreach ($grupos as $titulo => $filas) {
            $maximo = max([1, ...array_column($filas, 'total')]);
            $barras = [];
            foreach ($filas as $indice => $fila) {
                $nombre = $fila['nombre'] ?? $fila['semana'] ?? $fila['mes'];
                $barras[] = [
                    'nombre' => $this->estado($nombre), 'total' => $fila['total'],
                    'color' => $estados[$fila['estado'] ?? $nombre] ?? $paleta[$indice % count($paleta)],
                    'ancho' => round(max(0, (float) $fila['total']) / $maximo * 100, 2),
                ];
            }
            $resultado[] = ['titulo' => $titulo, 'barras' => $barras];
        }

        return $resultado;
    }

    /**
     * Recorre todas las páginas de un listado paginado sin tocar sus filtros.
     *
     * @param  callable(): LengthAwarePaginator  $consulta
     * @return array<int, mixed>
     */
    private function recorrer(callable $consulta): array
    {
        $items = [];
        try {
            for ($pagina = 1; $pagina <= self::MAX_PAGINAS; $pagina++) {
                Paginator::currentPageResolver(fn () => $pagina);
                $resultado = $consulta();
                array_push($items, ...$resultado->items());
                if (! $resultado->hasMorePages()) {
                    break;
                }
            }
        } finally {
            PaginationState::resolveUsing(app());
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, string>
     */
    private function filtrosVisibles(array $filtros): array
    {
        $visibles = [];
        foreach (self::ETIQUETAS_FILTRO as $clave => $etiqueta) {
            if (! array_key_exists($clave, $filtros)) {
                continue;
            }
            $valor = $filtros[$clave];
            if (in_array($clave, ['revisado', 'requiere_atencion', 'pendientes', 'solo_con_comentario'], true)) {
                $valor = filter_var($valor, FILTER_VALIDATE_BOOLEAN) ? 'Sí' : 'No';
            } elseif ($clave === 'tipo') {
                $valor = $this->estado((string) $valor);
            } elseif ($clave === 'orden') {
                $valor = $valor === 'asc' ? 'Más antiguos primero' : 'Más recientes primero';
            }
            $visibles[$etiqueta] = (string) $valor;
        }

        return $visibles;
    }

    private function estado(string $valor): string
    {
        return self::ESTADOS[$valor] ?? $valor;
    }

    private function fecha(mixed $valor, bool $conHora = false): string
    {
        if (! $valor) {
            return '';
        }
        $fecha = CarbonImmutable::parse($valor);

        return $conHora
            ? $fecha->setTimezone(config('app.timezone'))->format('d/m/Y H:i')
            : $fecha->format('d/m/Y');
    }

    // Evita que Excel interprete una celda de texto como fórmula.
    private function celdaSegura(mixed $valor): mixed
    {
        if (is_string($valor) && $valor !== '' && str_contains('=+-@', $valor[0])) {
            return "'".$valor;
        }

        return $valor;
    }
}
