<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Folios consecutivos por serie y año que nunca se reusan.
 *
 * Antes cada modelo contaba sus registros (count() + 1): al borrar uno, el
 * siguiente volvía a tomar un folio que ya había existido. Ahora el último
 * número vive en folio_consecutivos y se toma con bloqueo, así que dos
 * ventas al mismo tiempo tampoco sacan el mismo folio.
 *
 * Por si algo se guardó sin pasar por aquí, cada vez se compara con el
 * folio más alto que ya existe y se sigue desde el mayor de los dos.
 */
class Folios
{
    /**
     * @param  string  $prefijo  "VEN", "COT", "OS", "SAL", "ENT"...
     * @param  callable(string $like): int  $masAlto  el consecutivo más alto ya usado para ese patrón
     */
    public static function siguiente(string $prefijo, callable $masAlto, ?int $anio = null): string
    {
        $anio ??= (int) now()->year;

        return DB::transaction(function () use ($prefijo, $anio, $masAlto) {
            DB::table('folio_consecutivos')->insertOrIgnore([
                'serie' => $prefijo, 'anio' => $anio, 'ultimo' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $fila = DB::table('folio_consecutivos')
                ->where('serie', $prefijo)->where('anio', $anio)
                ->lockForUpdate()
                ->first();

            $numero = max((int) $fila->ultimo, (int) $masAlto("{$prefijo}-{$anio}-%")) + 1;

            DB::table('folio_consecutivos')->where('id', $fila->id)
                ->update(['ultimo' => $numero, 'updated_at' => now()]);

            return sprintf('%s-%d-%04d', $prefijo, $anio, $numero);
        });
    }

    /** El consecutivo más alto de una columna de folios ("VEN-2026-0042" → 42). */
    public static function maximo($query, string $columna, string $like): int
    {
        return (int) $query->where($columna, 'like', $like)
            ->pluck($columna)
            ->map(fn ($f) => (int) substr(strrchr((string) $f, '-') ?: '-0', 1))
            ->max();
    }
}
