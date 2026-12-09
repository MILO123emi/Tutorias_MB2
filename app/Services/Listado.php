<?php

namespace App\Services;

use Illuminate\Http\Request;

/** Ayudas comunes de los listados: texto de búsqueda y orden por fecha. */
final class Listado
{
    public const MAX_BUSCAR = 120;

    /** Texto limpio o null si viene vacío o no es texto. */
    public static function buscar(mixed $valor): ?string
    {
        if (! is_string($valor)) {
            return null;
        }
        $texto = mb_substr(trim($valor), 0, self::MAX_BUSCAR);

        return $texto === '' ? null : $texto;
    }

    /** Patrón para LIKE (contiene) con los comodines escapados. */
    public static function patron(mixed $valor): ?string
    {
        $texto = self::buscar($valor);

        return $texto === null ? null : '%'.addcslashes($texto, '%_\\').'%';
    }

    /** "asc" o "desc"; cualquier otro valor se ignora y queda el orden por defecto. */
    public static function orden(mixed $valor, string $defecto = 'desc'): string
    {
        $valor = is_string($valor) ? strtolower($valor) : null;

        return in_array($valor, ['asc', 'desc'], true) ? $valor : $defecto;
    }

    /** @return array{buscar: ?string, orden: ?string} lo que llegó en la URL, ya limpio */
    public static function desde(Request $request): array
    {
        $orden = $request->query('orden');

        return self::fechas($request->query()) + [
            'buscar' => self::buscar($request->query('buscar')),
            'orden' => in_array($orden, ['asc', 'desc'], true) ? $orden : null,
        ];
    }

    /** @return array{desde: ?string, hasta: ?string} */
    public static function fechas(array $filtros): array
    {
        $fecha = static function (mixed $valor): ?string {
            if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valor)) {
                return null;
            }
            [$ano, $mes, $dia] = array_map('intval', explode('-', $valor));

            return checkdate($mes, $dia, $ano) ? $valor : null;
        };
        $desde = $fecha($filtros['desde'] ?? null);
        $hasta = $fecha($filtros['hasta'] ?? null);
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            return ['desde' => null, 'hasta' => null];
        }

        return compact('desde', 'hasta');
    }

    public static function filtrarFechas(mixed $consulta, array $filtros, string $columna = 'created_at'): mixed
    {
        foreach (self::fechas($filtros) as $limite => $fecha) {
            if ($fecha !== null) {
                $consulta->whereDate($columna, $limite === 'desde' ? '>=' : '<=', $fecha);
            }
        }

        return $consulta;
    }
}
