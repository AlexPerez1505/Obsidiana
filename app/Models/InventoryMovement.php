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

        $anio = now()->year;

        // El número más alto usado (aunque se haya borrado), no cuántos hay.
        $maximo = 0;
        foreach (static::withTrashed()->where('folio', 'like', "{$prefijo}-{$anio}-%")->pluck('folio') as $f) {
            if (preg_match('/^'.$prefijo.'-'.$anio.'-(\d+)$/', (string) $f, $m)) {
                $maximo = max($maximo, (int) $m[1]);
            }
        }

        return sprintf('%s-%d-%04d', $prefijo, $anio, $maximo + 1);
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
