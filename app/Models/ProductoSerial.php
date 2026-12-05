<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductoSerial extends Model
{
    protected $table = 'producto_seriales';

    /** Prefijo de la etiqueta interna que va impresa en el QR. */
    public const PREFIJO = 'MB';

    /**
     * Por dónde va la pieza.
     *
     * No es una secuencia: el estado sale de la ruta de la pieza (ver
     * RutaDeProcesos). Los estados que coinciden con un proceso significan
     * "ahí es donde está parada ahorita".
     */
    public const ESTADOS = [
        'recibido' => 'Recibido',
        'en_revision' => 'En revisión',
        'hojalateria' => 'Hojalatería',
        'mantenimiento' => 'Ingeniería',
        'limpieza' => 'Limpieza',
        'disponible' => 'Disponible',
        'vendido' => 'Vendido',
        'baja' => 'Baja',
    ];

    /** Estados desde los que la pieza todavía no se puede vender. */
    public const NO_VENDIBLES = ['recibido', 'en_revision', 'hojalateria', 'mantenimiento', 'limpieza', 'baja'];

    protected $fillable = [
        'producto_id',
        'codigo',
        'condicion',
        'estado',
        'no_serie',
        'foto_path',
        'evidence_paths',
        'video_path',
        'vendido',
        'vendido_en',
        'venta_item_id',
        'inventory_movement_id',
        'capturado_por',
        'editado_por',
        'congress_id',
        'enviado_a_congreso_en',
    ];

    protected function casts(): array
    {
        return [
            'vendido' => 'boolean',
            'vendido_en' => 'datetime',
            'enviado_a_congreso_en' => 'datetime',
            'evidence_paths' => 'array',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * A qu� congreso se llevaron esta pieza, si aplica.
     *
     * Es solo informativo: mientras est� en el congreso la pieza sigue
     * vendible (all� mismo la pueden vender), no se bloquea ni cambia de
     * estado por esto.
     */
    public function congress(): BelongsTo
    {
        return $this->belongsTo(Congress::class);
    }

    public function enCongreso(): bool
    {
        return $this->congress_id !== null;
    }

    public function ventaItem(): BelongsTo
    {
        return $this->belongsTo(VentaItem::class);
    }

    /** La entrada de inventario (con su evidencia) que trajo esta unidad. */
    public function entrada(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class, 'inventory_movement_id');
    }

    /** Quién capturó esta unidad al momento de la entrada. */
    public function capturadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'capturado_por');
    }

    /** Quién hizo la última corrección al serial o la foto de esta unidad. */
    public function editadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editado_por');
    }

    /** Los pasos por los que tiene que pasar esta pieza, en orden. */
    public function procesos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PiezaProceso::class)->orderBy('orden')->orderBy('id');
    }

    /** Lo que trae dentro: procesador, fuente, pigtail, interfaz… */
    public function componentes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PiezaComponente::class, 'producto_serial_id')->orderBy('id');
    }

    /** Lo que le falta para poder venderse. */
    public function procesosPendientes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->procesos()->whereIn('estado', ['pendiente', 'en_curso']);
    }

    public function estadoLabel(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** Lo que falta, en palabras: "Hojalatería y mantenimiento". */
    public function faltaTexto(): ?string
    {
        $faltan = $this->procesos->whereIn('estado', ['pendiente', 'en_curso'])
            ->map(fn (PiezaProceso $p) => $p->nombre());

        if ($faltan->isEmpty()) {
            return null;
        }

        if ($faltan->count() === 1) {
            return $faltan->first();
        }

        return $faltan->slice(0, -1)->implode(', ').' y '.$faltan->last();
    }

    /**
     * A dónde lleva el QR pegado a esta pieza.
     *
     * Es una liga pública: la abre quien tenga la pieza enfrente, sin
     * cuenta en el sistema. Por eso la ficha no enseña precios ni notas
     * internas.
     */
    public function urlPublica(): ?string
    {
        return $this->codigo ? route('publico.equipo', $this->codigo) : null;
    }

    /**
     * Vendida, pero sin una venta que lo respalde: el renglón o la venta ya
     * no existen, o la venta se canceló. Pasa con ventas viejas borradas a
     * mano; esa pieza se puede regresar a stock o eliminar.
     */
    public function ventaHuerfana(): bool
    {
        if (! $this->vendido) {
            return false;
        }

        $venta = $this->ventaItem?->venta;

        return $venta === null || $venta->cancelada();
    }

    /**
     * Si la pieza está vendida pero su venta no cuadra, en palabras; null si
     * cuadra (o si no está vendida). Una pieza así se puede regresar a stock
     * o eliminar del inventario.
     */
    public function problemaDeVenta(): ?string
    {
        if (! $this->vendido) {
            return null;
        }

        $clave = $this->venta_item_id.'|'.$this->producto_id;
        if ($this->problemaCalculado !== null && $this->problemaCalculado[0] === $clave) {
            return $this->problemaCalculado[1];
        }

        return ($this->problemaCalculado = [$clave, $this->calcularProblemaDeVenta()])[1];
    }

    /** @var array{0: string, 1: ?string}|null */
    private ?array $problemaCalculado = null;

    private function calcularProblemaDeVenta(): ?string
    {

        $item = $this->ventaItem;
        $venta = $item?->venta;

        if ($venta === null) {
            return 'Su venta ya no existe.';
        }

        if ($venta->cancelada()) {
            return "Su venta {$venta->folio} está cancelada.";
        }

        if ($item->producto_id && (int) $item->producto_id !== (int) $this->producto_id) {
            return "La venta {$venta->folio} es de otro equipo.";
        }

        $ligadas = static::where('venta_item_id', $item->id)->count();
        $vendidas = max(1, (int) $item->cantidad);
        if ($ligadas > $vendidas) {
            return "La venta {$venta->folio} tiene {$ligadas} piezas ligadas y solo vendió {$vendidas}.";
        }

        // Venta capturada dos veces: mismo cliente, mismo total y el mismo
        // equipo, con pocos días de diferencia.
        if ($venta->customer_id && $venta->created_at) {
            $gemela = Venta::query()
                ->where('id', '!=', $venta->id)
                ->where('customer_id', $venta->customer_id)
                ->where('estado', '!=', 'cancelada')
                ->where('total', $venta->total)
                ->whereBetween('created_at', [$venta->created_at->copy()->subDays(7), $venta->created_at->copy()->addDays(7)])
                ->whereHas('items', fn ($q) => $q->where('producto_id', $this->producto_id))
                ->orderBy('id')
                ->first();

            if ($gemela) {
                return "La venta {$venta->folio} parece duplicada de la {$gemela->folio}.";
            }
        }

        return null;
    }

    /**
     * ¿Se puede sacar de su venta (regresar a stock o eliminar)? Si la
     * venta no cuadra, sí; si cuadra, solo un administrador.
     */
    public function liberablePor(?User $user): bool
    {
        return (bool) $this->vendido && ($this->problemaDeVenta() !== null || (bool) $user?->isAdmin());
    }

    /** Folio y cliente de su venta, para el aviso: "VEN-12 · JUAN PÉREZ". */
    public function ventaTexto(): ?string
    {
        $venta = $this->ventaItem?->venta;
        if (! $venta) {
            return null;
        }
        $cliente = trim(($venta->customer?->nombre ?? '').' '.($venta->customer?->apellido ?? ''));

        return $venta->folio.($cliente !== '' ? ' · '.$cliente : '');
    }

    /** Una pieza en hojalatería o mantenimiento todavía no se puede vender. */
    public function vendible(): bool
    {
        return ! $this->vendido && ! in_array($this->estado, self::NO_VENDIBLES, true);
    }

    /**
     * Reserva de golpe los siguientes N códigos de etiqueta.
     *
     * Se calcula el consecutivo una sola vez y se reparte: dar de alta 100
     * accesorios no puede significar 100 consultas para saber qué número
     * sigue.
     *
     * @return array<int, string>
     */
    public static function generarCodigos(int $cuantos): array
    {
        $ultimo = static::withoutGlobalScopes()
            ->where('codigo', 'like', self::PREFIJO.'-%')
            ->orderByRaw('LENGTH(codigo) DESC, codigo DESC')
            ->value('codigo');

        $desde = $ultimo ? (int) substr($ultimo, strlen(self::PREFIJO) + 1) : 0;

        return collect(range(1, max(1, $cuantos)))
            ->map(fn (int $i) => self::PREFIJO.'-'.str_pad((string) ($desde + $i), 6, '0', STR_PAD_LEFT))
            ->all();
    }

    /** URL pública de la foto individual de esta unidad, lista para <img>. */
    public function fotoUrl(): ?string
    {
        return $this->foto_path
            ? Storage::disk(config('filesystems.fotos_disk', 'public'))->url($this->foto_path)
            : null;
    }

    /** URLs de todas las fotos de evidencia de la entrada de esta unidad. */
    public function evidenceUrls(): array
    {
        $disco = config('filesystems.fotos_disk', 'public');

        return collect($this->evidence_paths ?? [])
            ->map(fn (string $path) => Storage::disk($disco)->url($path))
            ->all();
    }

    /** URL pública del video de entrada, si lo tiene. */
    public function videoUrl(): ?string
    {
        return $this->video_path
            ? Storage::disk(config('filesystems.fotos_disk', 'public'))->url($this->video_path)
            : null;
    }

    /** Todas las fotos + el video como lista para la galería. */
    public function mediosGaleria(): array
    {
        $medios = [];

        foreach ($this->evidenceUrls() as $url) {
            $medios[] = ['tipo' => 'foto', 'url' => $url];
        }

        if ($this->videoUrl()) {
            $medios[] = ['tipo' => 'video', 'url' => $this->videoUrl()];
        }

        return $medios;
    }

    /** Texto corto para el botón de evidencia. */
    public function etiquetaEvidencia(): string
    {
        $fotos = count($this->evidence_paths ?? []);
        $tieneVideo = (bool) $this->video_path;

        if ($fotos === 0 && ! $tieneVideo) {
            return 'Sin evidencia';
        }

        $partes = [];
        if ($fotos > 0) {
            $partes[] = $fotos.' '.($fotos === 1 ? 'foto' : 'fotos');
        }
        if ($tieneVideo) {
            $partes[] = 'video';
        }

        return 'Ver evidencia ('.implode(' + ', $partes).')';
    }
}
