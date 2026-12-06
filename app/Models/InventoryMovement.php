<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class InventoryMovement extends Model
{
    /** @use HasFactory<\Database\Factories\InventoryMovementFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_ENTRY = 'entrada';
    public const TYPE_EXIT = 'salida';
    public const TYPE_TRANSFER = 'transferencia';

    public const ITEM_PRODUCT = 'producto';
    public const ITEM_EQUIPMENT = 'equipo';

    protected $fillable = [
        'folio',
        'movement_type',
        'item_type',
        'item_id',
        'item_code',
        'item_name',
        'warehouse',
        'destination_warehouse',
        'quantity',
        'unit',
        'stock_before',
        'stock_after',
        'reference',
        'venta_id',
        'movement_date',
        'fecha_fabricacion',
        'fecha_caducidad',
        'entregado_en',
        'notes',
        'condicion',
        'checklist_recepcion',
        'estado_general',
        'metadata',
        'evidence_paths',
        'signature_path',
        'video_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'venta_id' => 'integer',
            'quantity' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'movement_date' => 'date',
            'fecha_fabricacion' => 'date',
            'fecha_caducidad' => 'date',
            'entregado_en' => 'datetime',
            'metadata' => 'array',
            'evidence_paths' => 'array',
            'checklist_recepcion' => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Vendido vs. ya salió
    |--------------------------------------------------------------------------
    | El stock se descuenta al vender, pero el equipo puede tardar en salir
    | del almacén. Mientras no se firme su orden de salida, el movimiento es
    | una venta pendiente de entrega, no una salida consumada.
    */

    /**
     * La venta de esta salida, ligada por id. El folio en "reference" es
     * solo texto: los folios de ventas borradas se llegaron a reusar.
     */
    public function venta(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    /**
     * Marca la salida como cancelada sin borrarla (queda en el historial)
     * y regresa a disponible las piezas que salieron con ella. El stock
     * se recalcula desde las piezas, que son la fuente única.
     */
    public function marcarCancelada(string $motivo, ?int $quienId = null, bool $sinVenta = false): void
    {
        if ($this->salidaCancelada()) {
            return;
        }

        $productoIds = collect([$this->item_type === self::ITEM_PRODUCT ? $this->item_id : null]);
        $libre = ['vendido' => false, 'vendido_en' => null, 'venta_item_id' => null, 'estado' => 'disponible'];
        $regresadas = 0;

        if ($itemId = data_get($this->metadata, 'venta_item_id')) {
            $piezas = ProductoSerial::where('venta_item_id', $itemId)->where('vendido', true);
            if ($this->item_type === self::ITEM_PRODUCT && $this->item_id) {
                $piezas->where('producto_id', $this->item_id);
            }
            $productoIds = $productoIds->merge((clone $piezas)->pluck('producto_id'));
            $regresadas = $piezas->update($libre);
        }

        /*
        | Salida huérfana: al borrarse su venta, el renglón desapareció y sus
        | piezas quedaron "vendidas" sin renglón (venta_item_id en null). Se
        | regresan hasta completar la cantidad de la salida, las vendidas más
        | cerca de su fecha.
        */
        $faltan = (int) $this->quantity - $regresadas;
        if ($sinVenta && $faltan > 0 && $this->item_type === self::ITEM_PRODUCT && $this->item_id) {
            $fecha = ($this->movement_date ?? $this->created_at ?? now())->toDateString();
            $ids = ProductoSerial::where('producto_id', $this->item_id)
                ->where('vendido', true)->whereNull('venta_item_id')
                ->orderByRaw('ABS(DATEDIFF(COALESCE(vendido_en, updated_at), ?))', [$fecha])
                ->orderBy('id')
                ->limit($faltan)
                ->pluck('id');
            ProductoSerial::whereIn('id', $ids)->update($libre);
        }

        $productos = Producto::whereIn('id', $productoIds->filter()->unique())->get();
        $productos->each->recalcularStock();

        $metadata = $this->metadata ?? [];
        $metadata['salida_cancelada'] = true;
        $metadata['salida_cancelada_en'] = now()->toIso8601String();
        $metadata['salida_cancelada_por'] = $quienId;
        $metadata['salida_cancelada_motivo'] = $motivo;
        $metadata['stock_al_cancelar'] = $productos->mapWithKeys(fn ($p) => [$p->id => (int) $p->stock])->all();

        $this->metadata = $metadata;
        $this->save();
    }

    /** ¿Es una salida que todavía no se entrega físicamente? */
    public function ventaPendienteDeEntrega(): bool
    {
        return $this->movement_type === self::TYPE_EXIT
            && $this->entregado_en === null
            && ! $this->salidaCancelada();
    }

    public function salidaCancelada(): bool
    {
        return (bool) data_get($this->metadata, 'salida_cancelada', false);
    }

    public function entregada(): bool
    {
        return $this->movement_type === self::TYPE_EXIT && $this->entregado_en !== null;
    }

    /** "Entrada", "Vendido" (pendiente) o "Salida" (ya salió). */
    public function tipoVista(): string
    {
        return match (true) {
            $this->salidaCancelada() => 'cancelada',
            $this->ventaPendienteDeEntrega() => 'vendido',
            default => $this->movement_type,
        };
    }

    public function tipoVistaLabel(): string
    {
        return match ($this->tipoVista()) {
            self::TYPE_ENTRY => 'Entrada',
            'vendido' => 'Vendido',
            'cancelada' => 'Cancelada',
            self::TYPE_EXIT => 'Salida',
            self::TYPE_TRANSFER => 'Transferencia',
            default => ucfirst($this->movement_type),
        };
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Las unidades (seriales) que entraron con este movimiento. */
    public function seriales(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductoSerial::class);
    }

    /**
     * Unidades relacionadas con este movimiento, sin importar el tipo:
     * en una entrada son las que llegaron (inventory_movement_id); en una
     * salida son las que se vendieron en ese renglón de venta (guardado en
     * metadata al momento de descontar el stock).
     */
    public function unidadesRelacionadas(): \Illuminate\Support\Collection
    {
        if ($this->movement_type === self::TYPE_ENTRY) {
            return $this->seriales;
        }

        $ventaItemId = $this->metadata['venta_item_id'] ?? null;

        return $ventaItemId
            ? ProductoSerial::where('venta_item_id', $ventaItemId)->get()
            : collect();
    }

    /** El producto de este movimiento, cuando item_type es "producto". */
    public function producto(): ?Producto
    {
        return $this->item_type === self::ITEM_PRODUCT ? Producto::find($this->item_id) : null;
    }

    /** URLs públicas de las fotos de evidencia, listas para <img>. */
    public function evidenceUrls(): array
    {
        return collect($this->evidence_paths ?? [])
            ->map(fn ($path) => Storage::disk('public')->url($path))
            ->all();
    }

    /** URL pública de la firma digital de quien registró la entrada. */
    public function signatureUrl(): ?string
    {
        return $this->signature_path ? Storage::disk('public')->url($this->signature_path) : null;
    }

    /** URL pública del video de verificación del producto. */
    public function videoUrl(): ?string
    {
        return $this->video_path ? Storage::disk('public')->url($this->video_path) : null;
    }

    /** Siguiente folio de movimiento: ENT-2026-0001, SAL-2026-0001... */
    public static function siguienteFolio(string $movementType): string
    {
        $prefijo = match ($movementType) {
            self::TYPE_ENTRY => 'ENT',
            self::TYPE_EXIT => 'SAL',
            default => 'MOV',
        };

        return \App\Support\Folios::siguiente($prefijo, fn (string $like) => \App\Support\Folios::maximo(static::withTrashed(), 'folio', $like));
    }

    public function estadoTono(): string
    {
        if ($this->salidaCancelada()) {
            return 'gray';
        }

        return match ($this->movement_type) {
            self::TYPE_ENTRY => 'green',
            self::TYPE_EXIT => 'red',
            default => 'blue',
        };
    }
}
