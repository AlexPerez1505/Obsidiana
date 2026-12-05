<?php

namespace App\Services\Almacen;

use App\Models\OrdenSalida;
use App\Models\OrdenSalidaItem;
use App\Models\ProductoSerial;
use App\Models\VentaItem;
use Illuminate\Support\Collection;

/**
 * Cotejo de la salida contra la venta: renglón por renglón, lo que se
 * vendió junto a lo que almacén va a entregar (la partida de la orden y
 * las piezas apartadas con su serie), con lo que no cuadra dicho en
 * palabras. Lo usa la hoja de cotejo que imprime quien da las salidas.
 */
class CotejoDeSalida
{
    /**
     * @return array{filas: Collection, extras: Collection, cuadran: int, revisar: int, piezas_vendidas: int, piezas_salen: int}
     */
    public function armar(OrdenSalida $orden): array
    {
        $orden->loadMissing([
            'venta.customer', 'venta.seller', 'asignadaA',
            'venta.items.paquete.productos', 'venta.items.paquete.equipos',
            'venta.items.seriales.congress', 'venta.items.seriales.componentes',
            'items',
        ]);

        $partidas = $orden->items->groupBy('venta_item_id');
        $vendidos = $orden->venta?->items?->sortBy('orden')->values() ?? collect();

        $filas = $vendidos->map(fn (VentaItem $v) => $this->fila($v, $partidas->get($v->id, collect())));

        // Lo que la orden saca y no viene de ningún renglón de la venta.
        $idsVendidos = $vendidos->pluck('id')->all();
        $extras = $orden->items
            ->filter(fn (OrdenSalidaItem $i) => ! $i->venta_item_id || ! in_array($i->venta_item_id, $idsVendidos, true))
            ->values();

        return [
            'filas' => $filas,
            'extras' => $extras,
            'cuadran' => $filas->where('cuadra', true)->count(),
            'revisar' => $filas->where('cuadra', false)->count() + $extras->count(),
            'piezas_vendidas' => (int) $vendidos->sum('cantidad'),
            'piezas_salen' => (int) $orden->items->sum('cantidad'),
        ];
    }

    private function fila(VentaItem $v, Collection $partidas): array
    {
        $vendida = (int) $v->cantidad;
        $enOrden = (int) $partidas->sum('cantidad');
        $piezas = $v->seriales->sortBy('id')->values();
        $controlPorPieza = $v->producto_id !== null;

        $seriesVendidas = $this->series($v->no_series);
        $seriesPiezas = $piezas->map(fn (ProductoSerial $s) => $this->normal($s->no_serie))->filter()->values();

        $avisos = [];

        if ($partidas->isEmpty()) {
            $avisos[] = 'No está en la orden de salida';
        } elseif ($enOrden !== $vendida) {
            $avisos[] = "La orden saca {$enOrden} y se vendieron {$vendida}";
        }

        if ($controlPorPieza) {
            $faltan = $vendida - $piezas->count();
            if ($faltan > 0) {
                $avisos[] = $faltan === 1 ? 'Falta apartar 1 pieza' : "Faltan apartar {$faltan} piezas";
            } elseif ($faltan < 0) {
                $avisos[] = 'Hay '.abs($faltan).' pieza(s) apartada(s) de más';
            }
        }

        // Series escritas en la venta que no son las de las piezas que salen.
        if ($piezas->isNotEmpty()) {
            foreach ($seriesVendidas as $serie) {
                if (! $seriesPiezas->contains($this->normal($serie))) {
                    $avisos[] = "La serie vendida {$serie} no es la que sale";
                }
            }
        }

        foreach ($piezas as $p) {
            foreach ($p->componentes->where('estado', 'por_llegar') as $c) {
                $avisos[] = 'Componente por llegar: '.$c->nombre.($p->no_serie ? " (de {$p->no_serie})" : '');
            }
        }

        return [
            'vendido' => $v,
            'nombre' => trim($v->nombre) ?: 'Partida',
            'detalle' => trim(collect([$v->marca, $v->modelo])->filter()->implode(' · ')),
            'contenido' => $v->paquete ? $v->paquete->contenido($vendida) : [],
            'cantidad' => $vendida,
            'series_vendidas' => $seriesVendidas,
            'partidas' => $partidas,
            'en_orden' => $enOrden,
            'piezas' => $piezas,
            'control_por_pieza' => $controlPorPieza,
            'avisos' => $avisos,
            'cuadra' => $avisos === [],
        ];
    }

    /** "SN1, SN2 / SN3" → ['SN1', 'SN2', 'SN3']. */
    private function series(?string $texto): array
    {
        return collect(preg_split('/[,;\/\n\r]+/', (string) $texto))
            ->map(fn ($s) => trim($s))
            ->filter(fn ($s) => $s !== '' && $s !== '-' && $s !== '—')
            ->unique()->values()->all();
    }

    private function normal(?string $serie): string
    {
        return mb_strtoupper(preg_replace('/\s+/', '', (string) $serie));
    }
}
