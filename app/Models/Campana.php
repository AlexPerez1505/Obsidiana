<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Una campaña de promoción por WhatsApp: el mensaje, la oferta (productos,
 * cupón, vigencia), a quién va (filtros) y lo que pasó con cada envío.
 *
 * borrador → programada → enviando ⇄ pausada → completada
 *         ↘ (enviar ahora) ↗          cualquiera sin terminar → cancelada
 */
class Campana extends Model
{
    protected $table = 'campanas';

    public const BORRADOR = 'borrador';
    public const PROGRAMADA = 'programada';
    public const ENVIANDO = 'enviando';
    public const PAUSADA = 'pausada';
    public const COMPLETADA = 'completada';
    public const CANCELADA = 'cancelada';

    public const ESTADOS = [
        self::BORRADOR => 'Borrador',
        self::PROGRAMADA => 'Programada',
        self::ENVIANDO => 'Enviando',
        self::PAUSADA => 'Pausada',
        self::COMPLETADA => 'Completada',
        self::CANCELADA => 'Cancelada',
    ];

    protected $fillable = [
        'nombre', 'titulo_oferta', 'mensaje', 'plantilla', 'imagen_path', 'cupon_id', 'cupon_exclusivo',
        'filtros', 'creado_por', 'actualizado_por', 'enviado_por', 'cancelado_por',
        'programada_para', 'vigencia_inicio', 'vigencia_fin', 'estado',
        'iniciada_en', 'pausada_en', 'terminada_en', 'cancelada_en', 'prueba_enviada_en',
    ];

    protected function casts(): array
    {
        return [
            'filtros' => 'array',
            'cupon_exclusivo' => 'boolean',
            'programada_para' => 'datetime',
            'vigencia_inicio' => 'datetime',
            'vigencia_fin' => 'datetime',
            'iniciada_en' => 'datetime',
            'pausada_en' => 'datetime',
            'terminada_en' => 'datetime',
            'cancelada_en' => 'datetime',
            'prueba_enviada_en' => 'datetime',
        ];
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por');
    }

    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class, 'cupon_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CampanaItem::class)->orderBy('orden');
    }

    public function destinatarios(): HasMany
    {
        return $this->hasMany(CampanaDestinatario::class);
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(MktEvento::class)->latest('id');
    }

    public function estadoLabel(): string
    {
        return self::ESTADOS[$this->estado] ?? ucfirst((string) $this->estado);
    }

    public function tonoEstado(): string
    {
        return [
            self::BORRADOR => 'neutral', self::PROGRAMADA => 'info', self::ENVIANDO => 'info',
            self::PAUSADA => 'warn', self::COMPLETADA => 'ok', self::CANCELADA => 'danger',
        ][$this->estado] ?? 'neutral';
    }

    public function editable(): bool
    {
        return in_array($this->estado, [self::BORRADOR, self::PROGRAMADA], true) || $this->reabrible();
    }

    /** ¿Algún mensaje real salió a WhatsApp (enviado, entregado o leído)? */
    public function llegoAClientes(): bool
    {
        return $this->destinatarios()->where('es_prueba', false)
            ->whereIn('estado', [CampanaDestinatario::ENVIADO, CampanaDestinatario::ENTREGADO, CampanaDestinatario::LEIDO])
            ->exists();
    }

    /**
     * Terminada o cancelada sin haberle llegado a nadie (todo falló o se
     * simuló): se puede editar y volver a enviar, sin duplicarla.
     */
    public function reabrible(): bool
    {
        return in_array($this->estado, [self::COMPLETADA, self::CANCELADA], true) && ! $this->llegoAClientes();
    }

    /** Se borra cualquiera, menos la que está enviándose (primero se pausa o cancela). */
    public function eliminable(): bool
    {
        return $this->estado !== self::ENVIANDO;
    }

    /** Por qué no se edita (para decírselo a quien lo intenta). */
    public function motivoNoEditable(): string
    {
        return match (true) {
            $this->estado === self::ENVIANDO => 'Se está enviando: páusala primero.',
            $this->estado === self::PAUSADA => 'Está pausada a medio envío: cancélala o duplícala para cambiarla.',
            default => 'Ya les llegó a clientes, así que el mensaje no se puede cambiar. Duplícala para hacer otra.',
        };
    }

    public function puedeEnviarse(): bool
    {
        return in_array($this->estado, [self::BORRADOR, self::PROGRAMADA], true);
    }

    public function puedePausarse(): bool
    {
        return in_array($this->estado, [self::ENVIANDO, self::PROGRAMADA], true);
    }

    public function puedeReanudarse(): bool
    {
        return $this->estado === self::PAUSADA;
    }

    public function puedeCancelarse(): bool
    {
        return in_array($this->estado, [self::BORRADOR, self::PROGRAMADA, self::ENVIANDO, self::PAUSADA], true);
    }

    /** ¿La oferta sigue abierta para que el cliente arme su pedido? */
    public function ofertaVigente(): bool
    {
        if ($this->estado === self::CANCELADA) {
            return false;
        }
        if ($this->vigencia_inicio && $this->vigencia_inicio->isFuture()) {
            return false;
        }

        return ! ($this->vigencia_fin && $this->vigencia_fin->isPast());
    }

    public function imagenUrl(): ?string
    {
        return $this->imagen_path ? Storage::disk('public')->url($this->imagen_path) : null;
    }

    /**
     * La imagen con su dirección completa (https://dominio/...). WhatsApp la
     * descarga de ahí: con una ruta relativa ("/storage/...") Meta rechaza el
     * mensaje con "image.link is not a valid URI".
     */
    public function imagenUrlAbsoluta(): ?string
    {
        $url = $this->imagenUrl();
        if (! $url || preg_match('#^https?://#i', $url)) {
            return $url;
        }

        // Con el dominio del .env (https), no con el de la petición: el envío
        // también corre desde la cola o la tarea programada.
        return rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
    }

    public function plantillaWhatsapp(): string
    {
        return $this->plantilla ?: (string) config('promociones.whatsapp.plantilla');
    }
}
