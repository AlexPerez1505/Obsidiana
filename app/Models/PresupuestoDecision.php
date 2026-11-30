<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** La respuesta del cliente a un presupuesto: quién, cuándo, por dónde y con qué evidencia. */
class PresupuestoDecision extends Model
{
    public const UPDATED_AT = null;

    public const CANALES = [
        'portal' => 'Desde su liga de seguimiento',
        'telefono' => 'Por teléfono',
        'correo' => 'Por correo',
        'whatsapp' => 'Por WhatsApp',
        'presencial' => 'En persona',
    ];

    protected $table = 'presupuesto_decisiones';

    protected $fillable = ['presupuesto_id', 'decision', 'motivo', 'canal', 'nombre', 'capturado_por', 'evidencia_path', 'ip', 'user_agent', 'total'];

    protected $casts = ['total' => 'decimal:2', 'created_at' => 'datetime'];

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(PresupuestoServicio::class, 'presupuesto_id');
    }

    public function capturista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'capturado_por');
    }

    public function canalLabel(): string
    {
        return self::CANALES[$this->canal] ?? $this->canal;
    }
}
