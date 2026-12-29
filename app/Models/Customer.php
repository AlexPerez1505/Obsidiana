<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rule;

class Customer extends Model
{
    /** Quien no lo tiene, solo ve los clientes que él mismo registró. El administrador siempre lo tiene. */
    public const PERMISO_VER_TODOS = 'clientes.ver_todos';

    /**
     * Solo los clientes que este usuario puede ver.
     *
     * Quien tiene `clientes.ver_todos` (y el administrador, que siempre
     * puede todo) ve el directorio completo. Al resto se le muestran
     * únicamente los clientes que él mismo registró, es decir, los que
     * tienen su id como asesor.
     */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        if ($user->can(self::PERMISO_VER_TODOS)) {
            return $query;
        }

        return $query->where('asesor_id', $user->id);
    }

    /** ¿Este cliente en particular le aparece a este usuario? */
    public function visiblePara(User $user): bool
    {
        return $user->can(self::PERMISO_VER_TODOS) || (int) $this->asesor_id === (int) $user->id;
    }

    public static function reglaVisiblePara(User $user): Exists
    {
        $rule = Rule::exists('clientes', 'id');

        if (! $user->can(self::PERMISO_VER_TODOS)) {
            $rule->where('asesor_id', $user->id);
        }

        return $rule;
    }

    /**
     * Deja un teléfono en puros dígitos y se queda con los últimos 10.
     *
     * Así "722 123 45 67", "(722) 123-4567" y "+52 722 123 4567" cuentan
     * como el mismo número: lo que cambia es el formato o la lada del
     * país, no el cliente.
     */
    public static function telefonoNormalizado(?string $telefono): string
    {
        $digitos = preg_replace('/\D+/', '', (string) $telefono) ?? '';

        return strlen($digitos) > 10 ? substr($digitos, -10) : $digitos;
    }

    /**
     * ¿Ya hay un cliente con este teléfono o este correo?
     *
     * Regresa el primero que coincida y por qué (teléfono o correo), o
     * null si no hay ninguno. Al editar se pasa el id del propio cliente
     * para que no choque consigo mismo.
     *
     * @return array{motivo: string, cliente: Customer}|null
     */
    public static function buscarSimilar(?string $telefono, ?string $correo, ?int $ignorarId = null, ?User $user = null): ?array
    {
        $digitos = static::telefonoNormalizado($telefono);

        if ($digitos !== '') {
            // Se compara contra el teléfono guardado ya normalizado en SQL,
            // para que también pesque los que se capturaron con otro formato.
            $porTelefono = static::query()
                ->when($user, fn ($q) => $q->visiblesPara($user))
                ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
                ->whereRaw(
                    strlen($digitos) >= 10
                        ? "RIGHT(REGEXP_REPLACE(telefono, '[^0-9]', ''), 10) = ?"
                        : "REGEXP_REPLACE(telefono, '[^0-9]', '') = ?",
                    [$digitos]
                )
                ->with(['asesor', 'tipoEquipo', 'congress'])
                ->first();

            if ($porTelefono) {
                return ['motivo' => 'telefono', 'cliente' => $porTelefono];
            }
        }

        $correo = mb_strtolower(trim((string) $correo));

        if ($correo !== '') {
            $porCorreo = static::query()
                ->when($user, fn ($q) => $q->visiblesPara($user))
                ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
                ->whereRaw('LOWER(gmail) = ?', [$correo])
                ->with(['asesor', 'tipoEquipo', 'congress'])
                ->first();

            if ($porCorreo) {
                return ['motivo' => 'correo', 'cliente' => $porCorreo];
            }
        }

        return null;
    }

    /**
     * Lo que se le enseña a quien intentó registrar un cliente repetido:
     * los datos del que ya existe, para que sepa de quién se trata. La
     * liga a su ficha solo va si el usuario tiene permiso de verlo.
     */
    public function resumenParaAviso(User $user): array
    {
        return [
            'id' => $this->id,
            'nombre' => trim($this->nombre.' '.$this->apellido),
            'telefono' => $this->telefono,
            'correo' => $this->gmail,
            'direccion' => $this->direccion,
            'categoria' => $this->tipoEquipo?->name,
            'conocido' => $this->comoConocio(),
            'asesor' => $this->asesor?->name,
            'activo' => (bool) $this->activo,
            'alta' => $this->created_at?->format('d/m/Y'),
            'url' => $this->visiblePara($user) ? route('commercial.clientes.show', $this) : null,
        ];
    }

    protected $table = 'clientes';

    protected $fillable = [
        'nombre',
        'apellido',
        'telefono',
        'rfc',
        'gmail',
        'direccion',
        'estado',
        'municipio',
        'colonia',
        'codigo_postal',
        'calle',
        'comentarios',
        'congreso_id',
        'como_conocio',
        'categoria_id',
        'recibe_promocion',
        'activo',
        'etapa',
        'asesor_id',
        'legacy_id',
        'importacion_id',
    ];

    /**
     * Importado de Excel sin estado o sin municipio. Solo se marca a los
     * importados: los registrados a mano antes de que existieran esos campos
     * tienen la dirección en texto y no se les señala de golpe.
     */
    public function datosIncompletos(): bool
    {
        return $this->importacion_id && (blank($this->estado) || blank($this->municipio));
    }

    /** Importados sin estado o sin municipio. */
    public function scopeDatosIncompletos(Builder $query): Builder
    {
        return $query->whereNotNull('importacion_id')->where(fn ($q) => $q->whereNull('estado')->orWhere('estado', '')
            ->orWhereNull('municipio')->orWhere('municipio', ''));
    }

    public function importacion(): BelongsTo
    {
        return $this->belongsTo(ClienteImportacion::class, 'importacion_id');
    }

    /** Un prospecto es alguien interesado que todavía no compra. */
    public const ETAPAS = [
        'cliente' => 'Cliente',
        'prospecto' => 'Prospecto',
    ];

    /** Nombre con el que se registra el cliente genérico de mostrador. */
    public const PUBLICO_EN_GENERAL = 'Público en general';

    /**
     * El cliente de las ventas rápidas (mostrador y congresos).
     *
     * Una venta necesita cliente, pero en un congreso nadie se detiene a
     * capturar a quien compra un capuchón. Todas esas ventas cuelgan de
     * este único registro; se crea la primera vez que hace falta.
     */
    public static function publicoEnGeneral(): self
    {
        return static::firstOrCreate(
            ['nombre' => self::PUBLICO_EN_GENERAL, 'apellido' => null],
            [
                'etapa' => 'cliente',
                'activo' => true,
                'recibe_promocion' => false,
                'comentarios' => 'Cliente genérico de las ventas rápidas (mostrador y congresos). No borrar.',
            ]
        );
    }

    public function esPublicoEnGeneral(): bool
    {
        return $this->nombre === self::PUBLICO_EN_GENERAL && ! $this->apellido;
    }

    public function esProspecto(): bool
    {
        return $this->etapa === 'prospecto';
    }

    public function etapaLabel(): string
    {
        return self::ETAPAS[$this->etapa] ?? 'Cliente';
    }

    public function seguimientos(): HasMany
    {
        return $this->hasMany(ClienteSeguimiento::class)->orderByRaw('hecho_en IS NULL DESC')->orderBy('fecha')->orderBy('id');
    }

    /** El siguiente seguimiento que falta por hacer, si hay. */
    public function proximoSeguimiento(): ?ClienteSeguimiento
    {
        return $this->seguimientos->first(fn (ClienteSeguimiento $s) => $s->abierto());
    }

    protected $casts = [
        'recibe_promocion' => 'boolean',
        'activo' => 'boolean',
        'promocion_autorizada_en' => 'datetime',
        'promocion_confirmada_en' => 'datetime',
        'promocion_revocada_en' => 'datetime',
    ];

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesor_id');
    }

    /**
     * Tipo de equipo del catálogo (Configuración > Catálogos). La columna
     * conserva el nombre `categoria_id`, pero ya apunta a equipment_types.
     */
    public function tipoEquipo(): BelongsTo
    {
        return $this->belongsTo(EquipmentType::class, 'categoria_id');
    }

    public function congress(): BelongsTo
    {
        return $this->belongsTo(Congress::class, 'congreso_id');
    }

    /**
     * Cómo se conoció al cliente, para mostrar en un solo dato: el nombre
     * del congreso si se levantó en uno, o lo que se haya escrito a mano
     * si no. Si no hay ninguno de los dos, no se sabe y se deja vacío.
     */
    public function comoConocio(): ?string
    {
        return $this->congress?->nombre ?: $this->como_conocio ?: null;
    }

    // Ojo: en cotizaciones la llave es customer_id, no cliente_id como en el resto.
    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'customer_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'customer_id');
    }

    /**
     * Lo que este cliente todavía debe de sus ventas.
     *
     * Se apoya en el saldo de cada venta en vez de recalcular la cuenta
     * aquí: esa lógica ya considera el valor a cuenta y los cobros
     * registrados, y duplicarla en dos lugares es como terminan
     * discrepando.
     */
    public function saldoPendiente(): float
    {
        return (float) $this->ventas
            ->where('estado', '!=', 'cancelada')
            ->sum(fn (Venta $v) => $v->saldo());
    }

    public function planPagos(): HasMany
    {
        return $this->hasMany(PlanPago::class, 'cliente_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'cliente_id');
    }

    // ===================== Marketing y promociones =====================

    /**
     * ¿Se le pueden mandar promociones? Solo con consentimiento confirmado
     * y sin baja posterior. Nunca al "Público en general".
     */
    public function puedeRecibirPromociones(): bool
    {
        // Quien pidió la baja nunca recibe. El consentimiento previo se exige
        // solo si así está configurado (PROMO_EXIGIR_CONSENTIMIENTO).
        return $this->promocion_revocada_en === null
            && ($this->promocion_confirmada_en !== null || ! config('promociones.exigir_consentimiento'))
            && ! $this->esPublicoEnGeneral();
    }

    /** Teléfono para WhatsApp en E.164 sin "+" (México por omisión), o null si no sirve. */
    public function telefonoWhatsapp(): ?string
    {
        return \App\Services\WhatsApp\Telefono::e164($this->telefono);
    }

    public function consentimientos(): HasMany
    {
        return $this->hasMany(MktConsentimiento::class, 'cliente_id')->latest('id');
    }

    public function promocionesRecibidas(): HasMany
    {
        return $this->hasMany(CampanaDestinatario::class, 'cliente_id')->where('es_prueba', false);
    }

    public function usosDeCupon(): HasMany
    {
        return $this->hasMany(CuponUso::class, 'cliente_id');
    }
}
