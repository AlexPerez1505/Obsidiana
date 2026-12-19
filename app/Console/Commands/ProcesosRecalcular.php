<?php

namespace App\Console\Commands;

use App\Models\ProductoSerial;
use App\Services\RutaDeProcesos;
use Illuminate\Console\Command;

/**
 * Vuelve a calcular en qué proceso está cada pieza que todavía tiene
 * procesos abiertos. Sirve para acomodar las que quedaron en el proceso
 * equivocado (p. ej. un proceso ya empezado que no salía en la cola).
 * Solo cambia el estado de la pieza; no toca los procesos ni su avance.
 */
class ProcesosRecalcular extends Command
{
    protected $signature = 'procesos:recalcular {--simular : Solo dice qué cambiaría}';

    protected $description = 'Acomoda cada pieza en el proceso que le toca según su ruta';

    public function handle(RutaDeProcesos $ruta): int
    {
        $piezas = ProductoSerial::query()
            ->where('vendido', false)
            ->where('estado', '!=', 'baja')
            ->whereHas('procesos', fn ($q) => $q->whereIn('estado', ['pendiente', 'en_curso']))
            ->get();

        $cambios = 0;
        foreach ($piezas as $pieza) {
            $antes = $pieza->estado;

            if ($this->option('simular')) {
                $siguiente = $pieza->procesos()->whereIn('estado', ['pendiente', 'en_curso'])->get()
                    ->sortBy(fn ($p) => [$p->estado === 'en_curso' ? 0 : 1, \App\Models\PiezaProceso::ordenDe($p->proceso), $p->id])
                    ->first();
                $despues = $siguiente?->proceso ?? 'disponible';
            } else {
                $ruta->sincronizarEstado($pieza);
                $despues = $pieza->fresh()->estado;
            }

            if ($antes !== $despues) {
                $cambios++;
                $this->line("{$pieza->codigo}: {$antes} → {$despues}");
            }
        }

        $this->info("Piezas revisadas: {$piezas->count()} · acomodadas: {$cambios}".($this->option('simular') ? ' (simulado)' : ''));

        return self::SUCCESS;
    }
}
