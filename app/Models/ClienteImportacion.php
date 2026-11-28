<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una importación de clientes desde Excel. Es a la vez la bitácora (quién,
 * cuándo, qué archivo, cuántos) y el lugar donde vive la vista previa hasta
 * que alguien la confirma.
 */
class ClienteImportacion extends Model
{
    public const REVISADA = 'revisada';
    public const IMPORTADA = 'importada';
    public const FALLIDA = 'fallida';

    protected $table = 'cliente_importaciones';

    protected $fillable = [
        'user_id', 'archivo_nombre', 'archivo_path', 'estado', 'total_filas', 'creados',
        'duplicados', 'errores', 'incompletos', 'detalle', 'error', 'importada_en',
    ];

    protected $casts = [
        'detalle' => 'array',
        'importada_en' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Customer::class, 'importacion_id');
    }

    public function revisada(): bool
    {
        return $this->estado === self::REVISADA;
    }

    public function importada(): bool
    {
        return $this->estado === self::IMPORTADA;
    }

    public function estadoLabel(): string
    {
        return match ($this->estado) {
            self::IMPORTADA => 'Importada',
            self::FALLIDA => 'No se guardó',
            default => 'Sin confirmar',
        };
    }

    /** Filas omitidas o con error (lo que va al Excel de descarga). */
    public function problemas(): array
    {
        return $this->detalle['problemas'] ?? [];
    }

    /** Filas que sí se importan pero con algo que revisar. */
    public function avisos(): array
    {
        return $this->detalle['avisos'] ?? [];
    }

    /** Las primeras 50 filas, para la tabla de la vista previa. */
    public function muestra(): array
    {
        return $this->detalle['muestra'] ?? [];
    }

    /** Cuántas filas se crearían en la vista previa (o se crearon). */
    public function porCrear(): int
    {
        return (int) ($this->detalle['por_crear'] ?? $this->creados);
    }
}
