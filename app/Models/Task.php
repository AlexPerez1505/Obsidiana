<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory;

    protected $table = 'tasks';

    protected $fillable = [
        'espacio_id',
        'publicacion_id',
        'entregado_at',
        'entrega_archivos',
        'calificacion',
        'respuesta',
        'title',
        'description',
        'task_description',
        'delivery_link',
        'status',
        'priority',
        'tags',
        'category',
        'reviewer_id',
        'platform',
        'has_video',
        'due_date',
        'review_date',
        'progress',
        'user_id',
        'linked_piece',
        'rejection_comment',
        'project_image',
        'created_by',
        'approval_checklist',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'platform' => 'array',
            'has_video' => 'boolean',
            'due_date' => 'date',
            'review_date' => 'date',
            'progress' => 'integer',
            'approval_checklist' => 'array',
            'entregado_at' => 'datetime',
            'entrega_archivos' => 'array',
            'calificacion' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // Lo que se da de alta desde la pantalla de Tareas cae en «General».
        static::creating(function (Task $t) {
            if (! $t->espacio_id) {
                $t->espacio_id = MkEspacio::general()?->id;
            }
        });
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(MkEspacio::class, 'espacio_id');
    }

    public function publicacion(): BelongsTo
    {
        return $this->belongsTo(MkPublicacion::class, 'publicacion_id');
    }

    public function comentariosPrivados(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MkComentario::class, 'task_id')->orderBy('id');
    }

    /**
     * Estado de la entrega como lo ve la persona: asignada, en curso,
     * entregada, devuelta o aprobada (y si va tarde).
     */
    public function estadoEntrega(): string
    {
        return match (true) {
            filled($this->respuesta) => 'respondida',
            $this->status === 'completada' => 'aprobada',
            $this->status === 'revision' => 'entregada',
            $this->status === 'pendiente' && filled($this->rejection_comment) => 'devuelta',
            $this->status === 'en_proceso' => 'en_curso',
            default => 'asignada',
        };
    }

    public function atrasada(): bool
    {
        $vence = $this->publicacion?->vence_en ?? $this->due_date?->endOfDay();

        return $vence !== null && in_array($this->estadoEntrega(), ['asignada', 'en_curso', 'devuelta'], true) && $vence->isPast();
    }

    public const ESTADOS_ENTREGA = [
        'asignada' => 'Asignada',
        'en_curso' => 'En curso',
        'entregada' => 'Entregada',
        'devuelta' => 'Devuelta',
        'aprobada' => 'Aprobada',
        'respondida' => 'Respondida',
    ];

    /** Entregada (o respondida) después de la fecha límite: «Entregado con retraso». */
    public function entregadaTarde(): bool
    {
        $vence = $this->publicacion?->vence_en;

        return $vence !== null && $this->entregado_at !== null && $this->entregado_at->gt($vence);
    }

    /** «9 / 10», «9» o null. */
    public function calificacionTexto(): ?string
    {
        if ($this->calificacion === null) {
            return null;
        }
        $n = rtrim(rtrim(number_format($this->calificacion, 1, '.', ''), '0'), '.');
        $max = $this->publicacion?->puntos;

        return $max ? $n.'/'.$max : $n;
    }

    /**
     * Responsable asignado.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Usuario que creó la tarea.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Revisor asignado.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
