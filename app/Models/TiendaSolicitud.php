<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una solicitud de cotización enviada desde la tienda en línea.
 *
 * El cliente no tiene cuenta: deja sus datos y la lista de equipos que le
 * interesan. Si su teléfono o correo ya existen en Clientes, se liga sola.
 */
class TiendaSolicitud extends Model
{
    protected $table = 'tienda_solicitudes';

    public const ESTADOS = [
        'nueva' => ['texto' => 'Nueva', 'badge' => 'badge--warn'],
        'en_proceso' => ['texto' => 'En proceso', 'badge' => 'badge--info'],
        'cotizada' => ['texto' => 'Cotizada', 'badge' => 'badge--ok'],
        'descartada' => ['texto' => 'Descartada', 'badge' => 'badge--danger'],
    ];

    public const TIPOS = [
        'cotizacion' => 'Cotización',
        'contacto' => 'Contacto',
    ];

    /** Motivos del formulario de Contacto de la tienda. */
    public const MOTIVOS = [
        'compra' => 'Quiero comprar equipo',
        'renta' => 'Renta de equipo',
        'mantenimiento' => 'Mantenimiento o reparación',
        'garantia' => 'Garantía de un equipo',
        'otro' => 'Otro asunto',
    ];

    protected $fillable = [
        'folio', 'tipo', 'motivo','nombre', 'empresa', 'correo', 'telefono', 'ciudad',
        'especialidad', 'mensaje', 'articulos', 'estado', 'customer_id',
        'atendida_por', 'atendida_en', 'nota_interna', 'ip',
    ];

    protected function casts(): array
    {
        return [
            'articulos' => 'array',
            'atendida_en' => 'datetime',
        ];
    }

    /**
     * Solo se atiende a clientes de México: teléfono de 10 dígitos, con o
     * sin lada de país (+52, 52 o el viejo 521). Cualquier otro país no pasa.
     */
    public static function esTelefonoMexicano(?string $telefono): bool
    {
        $d = preg_replace('/\D/', '', (string) $telefono);
        if (strlen($d) === 13 && str_starts_with($d, '521')) {
            $d = substr($d, 3);
        } elseif (strlen($d) === 12 && str_starts_with($d, '52')) {
            $d = substr($d, 2);
        }

        // 10 dígitos y la lada nacional nunca empieza con 0 ni con 1.
        return (bool) preg_match('/^[2-9]\d{9}$/', $d);
    }

    /** Deja fuera las solicitudes de otros países (las que llegaron antes de la regla). */
    public function scopeDeMexico($query)
    {
        $fuera = static::query()->get(['id', 'telefono'])
            ->reject(fn (self $s) => self::esTelefonoMexicano($s->telefono))
            ->pluck('id');

        return $fuera->isEmpty() ? $query : $query->whereNotIn($query->qualifyColumn('id'), $fuera);
    }

    public function esDeMexico(): bool
    {
        return self::esTelefonoMexicano($this->telefono);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function atendidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendida_por');
    }

    /** WEB-AAAA-####, consecutivo por año tomando el mayor (no el conteo). */
    public static function siguienteFolio(): string
    {
        $prefijo = 'WEB-'.now()->format('Y').'-';
        $ultimo = static::where('folio', 'like', $prefijo.'%')->max('folio');
        $n = $ultimo ? ((int) substr($ultimo, strlen($prefijo))) + 1 : 1;

        return $prefijo.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function estadoTexto(): string
    {
        return self::ESTADOS[$this->estado]['texto'] ?? $this->estado;
    }

    public function estadoBadge(): string
    {
        return self::ESTADOS[$this->estado]['badge'] ?? '';
    }

    public function totalPiezas(): int
    {
        return (int) collect($this->articulos ?? [])->sum('cantidad');
    }

    public function esContacto(): bool
    {
        return $this->tipo === 'contacto';
    }

    public function motivoTexto(): ?string
    {
        return $this->motivo ? (self::MOTIVOS[$this->motivo] ?? $this->motivo) : null;
    }

    /** Lo que se pidió, en una línea: equipos o el motivo del mensaje. */
    public function resumen(): string
    {
        if ($this->esContacto()) {
            return 'Contacto: '.($this->motivoTexto() ?? 'mensaje');
        }

        return collect($this->articulos ?? [])->map(fn ($a) => $a['cantidad'].' × '.$a['nombre'])->implode(', ');
    }

    /** Teléfono en dígitos para armar el enlace de WhatsApp (México si son 10). */
    public function whatsapp(): string
    {
        $d = Customer::telefonoNormalizado($this->telefono);

        return strlen($d) === 10 ? '52'.$d : $d;
    }
}
