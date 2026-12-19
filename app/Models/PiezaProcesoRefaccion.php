<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Refacción que un ingeniero tomó, agregó o pidió comprar para una pieza en proceso. */
class PiezaProcesoRefaccion extends Model
{
    protected $table = 'pieza_proceso_refacciones';

    protected $fillable = ['pieza_proceso_id', 'refaccion_id', 'descripcion', 'cantidad', 'origen', 'llego_en', 'user_id'];

    protected $casts = ['cantidad' => 'integer', 'llego_en' => 'datetime'];

    public function paso(): BelongsTo
    {
        return $this->belongsTo(PiezaProceso::class, 'pieza_proceso_id');
    }

    public function refaccion(): BelongsTo
    {
        return $this->belongsTo(Refaccion::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
