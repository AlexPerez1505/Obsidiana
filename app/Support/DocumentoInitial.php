<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;

/**
 * Arma el arreglo de estado inicial que consume el formulario JS del cotizador,
 * a partir de un documento (Cotizacion o Venta) o de valores por defecto.
 * Cotización y venta comparten la misma estructura de items, pagos y fichas.
 */
class DocumentoInitial
{
    public static function build(?Model $doc, ?Customer $clientePre = null): array
    {
        $cliente = $clientePre ?? $doc?->customer;

        return [
            'customer' => $cliente ? [
                'id' => $cliente->id,
                'nombre' => trim($cliente->nombre.' '.$cliente->apellido),
                'correo' => $cliente->gmail,
                'rfc' => $cliente->rfc,
                'conocido' => $cliente->comoConocio(),
                'congreso_id' => $cliente->congreso_id,
            ] : null,
            'congreso_id' => $doc->congreso_id ?? '',
            // Documento nuevo: el congreso puede tomarse del cliente.
            'es_nuevo' => $doc === null,
            'garantia_meses' => $doc->garantia_meses ?? 6,
            'nota_cliente' => $doc->nota_cliente ?? '',
            'modalidad' => $doc->modalidad ?? 'contado',
            'aplica_iva' => (bool) ($doc->aplica_iva ?? false),
            'envio' => (float) ($doc->envio ?? 0),
            'descuento_tipo' => $doc->descuento_tipo ?? 'porcentaje',
            'descuento_valor' => (float) ($doc->descuento_valor ?? 0),
            'valor_a_cuenta' => (float) ($doc->valor_a_cuenta ?? 0),
            'equipos_a_cuenta' => array_values($doc->equipos_a_cuenta ?? []),
            'cupon_codigo' => $doc->cupon_codigo ?? '',
            'plan_nombre' => $doc->plan_nombre ?? 'Plan Personalizado',
            'num_meses' => (int) ($doc->num_meses ?? 2),
            'items' => $doc ? $doc->items->map(fn ($i) => [
                'tipo_item' => $i->tipo_item,
                'equipo_id' => $i->equipo_id,
                'paquete_id' => $i->paquete_id,
                'producto_id' => $i->producto_id,
                'nombre' => $i->nombre,
                'modelo' => $i->modelo,
                'marca' => $i->marca,
                'imagen' => $i->imagen, // ya guardado como URL lista para <img src>
                'cantidad' => $i->cantidad,
                'precio_unitario' => (float) $i->precio_unitario,
                'sobreprecio' => (float) $i->sobreprecio,
                'es_regalo' => (bool) $i->es_regalo,
                'contenido' => $i->tipo_item === 'paquete' && $i->paquete_id
                    ? (\App\Models\Paquete::with(['productos', 'equipos'])->find($i->paquete_id)?->contenido() ?? [])
                    : [],
            ] + static::disponibilidad($doc, $i))->values() : [],
            'pagos' => $doc ? $doc->pagos->map(fn ($p) => [
                'nombre' => $p->nombre,
                'fecha' => optional($p->fecha)->toDateString(),
                'porcentaje' => (float) $p->porcentaje,
                'monto' => (float) $p->monto,
                'bloqueado' => (bool) $p->bloqueado,
            ])->values() : [],
            'fichas' => $doc ? $doc->fichas->map(fn ($f) => ['id' => $f->id, 'titulo' => $f->titulo])->values() : [],
        ];
    }

    /**
     * Cuántas piezas hay y cuáles, para un renglón de producto. Sale del
     * conteo de piezas (la misma fuente con la que se vende). Antes el
     * renglón no lo traía y el formulario mostraba "0 disp.".
     *
     * Al editar una venta, sus propias piezas también cuentan: se liberan
     * al guardar y vienen ya marcadas.
     */
    private static function disponibilidad(Model $doc, $item): array
    {
        if ($item->tipo_item !== 'producto' || ! $item->producto_id) {
            return [];
        }

        $propias = $doc instanceof \App\Models\Venta
            ? \App\Models\ProductoSerial::with('congress')->where('venta_item_id', $item->id)->orderBy('id')->get()
            : collect();

        $libres = \App\Models\ProductoSerial::with('congress')
            ->where('producto_id', $item->producto_id)
            ->where('vendido', false)
            ->whereNotIn('estado', \App\Models\ProductoSerial::NO_VENDIBLES)
            ->orderBy('id')
            ->get();

        $piezas = $propias->merge($libres)->map(fn ($s) => [
            'id' => $s->id,
            'codigo' => $s->codigo,
            'no_serie' => $s->no_serie,
            'condicion' => $s->condicion,
            'congreso' => $s->congress?->nombre,
        ])->values();

        // Arreglos simples, no colecciones: la API convierte una cotización
        // en venta metiendo esto directo en la petición, y la validación
        // ("seriales" => array) rechazaba una colección.
        return [
            'stock' => $piezas->count(),
            'piezas' => $piezas->all(),
            'seriales' => $propias->pluck('id')->values()->all(),
        ];
    }
}
