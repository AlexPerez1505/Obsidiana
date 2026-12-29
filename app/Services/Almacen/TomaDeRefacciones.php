<?php

namespace App\Services\Almacen;

use App\Models\OrdenServicioTrabajo;
use App\Models\PiezaProcesoRefaccion;
use App\Models\Refaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * El ingeniero toma refacciones sin esperar autorización de un admin.
 *
 * - inventario: sale del stock en ese momento (no deja tomar más de lo que hay).
 * - fuera: no está en el inventario, ya la tiene; solo queda anotada.
 * - comprar: hay que comprarla; sale en «Por comprar» hasta que alguien marca que llegó.
 *
 * Si se quita una que salió del inventario, regresa al stock.
 */
class TomaDeRefacciones
{
    public const ORIGENES = [
        'inventario' => 'Del inventario',
        'fuera' => 'Fuera de inventario',
        'comprar' => 'Por comprar',
    ];

    public static function reglas(): array
    {
        return [
            'origen' => ['required', Rule::in(array_keys(self::ORIGENES))],
            'refaccion_id' => ['nullable', 'required_if:origen,inventario', 'integer', 'exists:refacciones,id'],
            'descripcion' => ['nullable', 'required_unless:origen,inventario', 'string', 'max:500'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:999'],
        ];
    }

    public const MENSAJES = [
        'refaccion_id.required_if' => 'Elige la refacción del inventario.',
        'descripcion.required_unless' => 'Escribe qué refacción es.',
    ];

    /**
     * Arma los datos del renglón y, si sale del inventario, la descuenta.
     * Se llama dentro de la transacción de quien guarda el renglón.
     *
     * @return array{refaccion_id: ?int, descripcion: string, cantidad: int, origen: string}
     */
    public function tomar(array $d): array
    {
        $origen = $d['origen'];
        $cantidad = max(1, (int) ($d['cantidad'] ?? 1));
        $refaccion = null;

        if ($origen === 'inventario') {
            $refaccion = Refaccion::lockForUpdate()->findOrFail($d['refaccion_id']);
            if ($refaccion->stock < $cantidad) {
                throw ValidationException::withMessages(['cantidad' => $refaccion->stock > 0
                    ? ($refaccion->stock === 1 ? 'Solo queda 1' : "Solo quedan {$refaccion->stock}")." de «{$refaccion->name}». Toma esas y pide el resto con «Para comprar»."
                    : "«{$refaccion->name}» ya no tiene existencias. Márcala para comprar."]);
            }
            $refaccion->decrement('stock', $cantidad);
        }

        return [
            'refaccion_id' => $refaccion?->id,
            'descripcion' => trim((string) ($d['descripcion'] ?? '')) ?: (string) $refaccion?->name,
            'cantidad' => $cantidad,
            'origen' => $origen,
        ];
    }

    /** Si salió del inventario, la regresa al stock. */
    public function devolver(?string $origen, ?int $refaccionId, $cantidad): void
    {
        if ($origen === 'inventario' && $refaccionId) {
            Refaccion::whereKey($refaccionId)->increment('stock', max(1, (int) $cantidad));
        }
    }

    /** El catálogo para elegir, con lo que queda de cada una. */
    public function catalogo(): Collection
    {
        return Refaccion::orderBy('name')->get(['id', 'name', 'subtype', 'stock']);
    }

    /**
     * Lo que está por comprar, de Servicio técnico y de Procesos.
     *
     * @return Collection<int, array{tipo: string, id: int, descripcion: string, cantidad: int, donde: string, url: string, autor: ?\App\Models\User, fecha: \Illuminate\Support\Carbon}>
     */
    public function porComprar(): Collection
    {
        $st = OrdenServicioTrabajo::query()
            ->where('origen', 'comprar')->whereNull('llego_en')
            // Si la orden se canceló, ya no hay que comprarla.
            ->whereHas('orden', fn ($q) => $q->where(fn ($w) => $w->where('sin_reparar', false)->orWhereNull('sin_reparar')))
            ->with(['autor', 'orden'])->latest()->get()
            ->map(fn ($t) => [
                'tipo' => 'st', 'id' => $t->id, 'descripcion' => $t->descripcion, 'cantidad' => (int) $t->cantidad,
                'donde' => 'Servicio '.($t->orden?->folio ?? ''), 'url' => $t->orden ? route('st.show', $t->orden).'#reparacion' : '#',
                'autor' => $t->autor, 'fecha' => $t->created_at,
            ]);

        $pr = PiezaProcesoRefaccion::query()
            ->where('origen', 'comprar')->whereNull('llego_en')
            ->with(['autor', 'paso.pieza'])->latest()->get()
            ->map(fn ($r) => [
                'tipo' => 'proceso', 'id' => $r->id, 'descripcion' => $r->descripcion, 'cantidad' => $r->cantidad,
                'donde' => ($r->paso?->nombre() ?? 'Proceso').' '.($r->paso?->pieza?->codigo ?? ''), 'url' => $r->paso ? route('inventory.procesos.show', $r->paso) : '#',
                'autor' => $r->autor, 'fecha' => $r->created_at,
            ]);

        return $st->concat($pr)->sortByDesc('fecha')->values();
    }

    /** Marca que la refacción por comprar ya llegó. */
    public function llego(string $tipo, int $id): void
    {
        $modelo = $tipo === 'st' ? OrdenServicioTrabajo::class : PiezaProcesoRefaccion::class;
        $r = $modelo::where('origen', 'comprar')->findOrFail($id);
        $r->update(['llego_en' => now()]);
    }

    public function enTransaccion(callable $fn)
    {
        return DB::transaction($fn);
    }
}
