<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Búsqueda "como Google" para listas de personas (clientes):
 *
 *  - Cada palabra se busca por separado y en cualquier campo, en cualquier
 *    orden: "juan diaz" encuentra a "DÍAZ PÉREZ JUAN".
 *  - Basta un pedazo de la palabra, no tiene que ser el principio:
 *    "ernan" encuentra "Hernández".
 *  - No importan mayúsculas, acentos ni las letras que suenan igual:
 *    "dias" encuentra "Díaz", "gonsales" a "González", "beronica" a
 *    "Verónica", "ernandez" a "Hernández".
 *
 * La misma normalización vive en JS (partials/tabla-filtrable/script) para
 * las listas que filtran en la pantalla: si se cambia aquí, cambiarla allá.
 */
class BusquedaLibre
{
    /** Reemplazos en orden; el SQL y el PHP los aplican igual. */
    private const SONIDOS = [
        'll' => 'y',
        'qu' => 'k',
        'ce' => 'se',
        'ci' => 'si',
        'z' => 's',
        'v' => 'b',
        'h' => '',
    ];

    private const ACENTOS = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'];

    /** Texto en minúsculas, sin acentos y con las letras que suenan igual unificadas. */
    public static function normalizar(?string $texto): string
    {
        $t = mb_strtolower((string) $texto);
        $t = strtr($t, self::ACENTOS);
        $t = Str::ascii($t);

        return strtr($t, self::SONIDOS);
    }

    /** Las palabras de lo que se escribió, ya normalizadas. @return array<int, string> */
    public static function palabras(?string $texto): array
    {
        $palabras = preg_split('/\s+/', trim((string) $texto)) ?: [];

        return array_values(array_filter(
            array_map(fn ($p) => self::normalizar(trim($p, ".,;:()\"'")), $palabras),
            fn ($p) => $p !== ''
        ));
    }

    /**
     * Filtra la consulta: cada palabra tiene que aparecer en alguno de los
     * campos. Los que coinciden tal cual se ordenan primero.
     *
     * @param  array<int, string>  $columnas
     */
    public static function aplicar(Builder $query, array $columnas, ?string $texto, bool $ordenar = true): Builder
    {
        $palabras = self::palabras($texto);
        if ($palabras === []) {
            return $query;
        }

        $tabla = $query->getModel()->getTable();
        $grammar = $query->getQuery()->getGrammar();
        $campos = array_map(fn ($c) => "COALESCE({$grammar->wrap($tabla.'.'.$c)}, '')", $columnas);
        $todo = 'CONCAT_WS(\' \', '.implode(', ', $campos).')';

        $sql = "LOWER({$todo})";
        foreach (self::ACENTOS + self::SONIDOS as $de => $a) {
            $sql = "REPLACE({$sql}, '{$de}', '{$a}')";
        }

        foreach ($palabras as $palabra) {
            $query->whereRaw("{$sql} LIKE ?", ['%'.addcslashes($palabra, '%_\\').'%']);
        }

        if ($ordenar) {
            // Primero lo que trae lo escrito tal cual (acentos y mayúsculas
            // aparte), luego lo que solo coincidió por sonido.
            $exacto = '%'.addcslashes(trim((string) $texto), '%_\\').'%';
            $query->orderByRaw("CASE WHEN {$todo} LIKE ? THEN 0 ELSE 1 END", [$exacto]);
        }

        return $query;
    }
}
