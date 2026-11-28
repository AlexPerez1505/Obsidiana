<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Series de los últimos meses para las gráficas chicas de las tarjetas de
 * métricas (<x-ui.kpi>). Trabaja sobre la misma colección que ya pinta la
 * pantalla, así la gráfica nunca dice algo distinto a la lista.
 */
class KpiSerie
{
    /**
     * Cuenta (o suma) por mes los registros de la colección.
     *
     * @param  string|callable  $fecha  atributo con la fecha o función que la regresa
     * @param  callable|null  $valor  qué sumar por registro (por omisión cuenta 1)
     * @param  bool  $acumulado  true = total acumulado al cierre de cada mes
     * @return array<int, array{mes:string, valor:float}>
     */
    public static function mensual(Collection $registros, string|callable $fecha = 'created_at', ?callable $valor = null, int $meses = 6, bool $acumulado = false): array
    {
        $leerFecha = is_callable($fecha) ? $fecha : fn ($r) => data_get($r, $fecha);
        $leerValor = $valor ?? fn () => 1;

        $porMes = [];
        $antes = 0.0;
        $inicio = now()->startOfMonth()->subMonths($meses - 1);

        foreach ($registros as $r) {
            $f = $leerFecha($r);
            if (! $f) {
                continue;
            }
            $f = $f instanceof CarbonInterface ? $f : \Illuminate\Support\Carbon::parse($f);
            $v = (float) $leerValor($r);
            if ($f->lt($inicio)) {
                $antes += $v;
                continue;
            }
            $clave = $f->format('Y-m');
            $porMes[$clave] = ($porMes[$clave] ?? 0) + $v;
        }

        $serie = [];
        $corrido = $antes;
        for ($i = 0; $i < $meses; $i++) {
            $mes = $inicio->copy()->addMonths($i);
            $delMes = $porMes[$mes->format('Y-m')] ?? 0;
            $corrido += $delMes;
            $serie[] = [
                'mes' => ucfirst(rtrim($mes->translatedFormat('M'), '.')),
                'valor' => $acumulado ? $corrido : $delMes,
            ];
        }

        return $serie;
    }

    /** Porcentaje entero de una parte sobre un total, sin dividir entre cero. */
    public static function pct(float $parte, float $total): int
    {
        return $total > 0 ? (int) round($parte / $total * 100) : 0;
    }
}
