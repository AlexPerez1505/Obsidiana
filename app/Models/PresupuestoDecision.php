<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** La respuesta del cliente a un presupuesto: quién, cuándo, por dónde y con qué evidencia. */
class PresupuestoDecision extends Model
{
    public const UPDATED_AT = null;

    /** Había aprobado y pidió cambios: la aprobación quedó sin efecto. */
    public const CAMBIOS = 'cambios';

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

    /** Canales donde sí hay algo que adjuntar (captura o correo); es opcional. De una llamada o en persona no se ofrece. */
    public const CON_EVIDENCIA = ['whatsapp', 'correo'];

    public function decisionLabel(): string
    {
        return ['aprobado' => 'Aprobado', 'rechazado' => 'Rechazado', self::CAMBIOS => 'Cambios pedidos'][$this->decision] ?? $this->decision;
    }

    public function canalLabel(): string
    {
        return self::CANALES[$this->canal] ?? $this->canal;
    }
}
