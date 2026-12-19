<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea notificaciones de prueba para UN usuario, para probar el panel en
 * vivo (scroll apilado, contadores, aviso de nuevas). Se pueden quitar con
 * --borrar o desde el mismo panel.
 */
class NotificacionesPrueba extends Command
{
    protected $signature = 'notificaciones:prueba {usuario : id o correo} {--n=12} {--borrar : Quita las de prueba de ese usuario}';

    protected $description = 'Crea (o quita) notificaciones de prueba para un usuario';

    private const TIPO = 'App\\Notifications\\Prueba';

    private const EJEMPLOS = [
        ['cotizaciones', 'Seguimiento de cotización', 'COT-2026-0142 de Hospital Ángeles: el cliente pidió llamarle hoy para cerrar.'],
        ['pedidos', 'Orden de salida asignada', 'OS-2026-0088 · 3 equipos para Clínica San Rafael. Te toca preparar.'],
        ['whatsapp', 'Mensaje nuevo de WhatsApp', 'Dra. Patricia Ruiz: "¿Ya quedó el endoscopio? Lo necesito el lunes."'],
        ['mantenimientos', 'Servicio asignado', 'ST-2026-0031 · OLYMPUS GIF-H190. Revisa la falla reportada.'],
        ['pagos', 'Pago por aprobar', 'VEN-2026-0212 · $18,560.00 por transferencia. Revisa el comprobante.'],
        ['stock', 'Stock bajo', 'Válvula de aire/agua MAJ-1444: quedan 2 piezas.'],
        ['mantenimientos', 'Proceso en espera', 'MB-001668 · Ingeniería lleva 3 días sin avance.'],
        ['pedidos', 'Venta cancelada', 'VEN-2026-0198 se canceló. Las piezas regresaron a inventario.'],
        ['pagos', 'Pago recibido', 'Se registró un cobro de $4,200.00 en VEN-2026-0187.'],
        ['cotizaciones', 'Cotización por vencer', 'COT-2026-0130 vence mañana y no tiene respuesta del cliente.'],
        ['whatsapp', 'Mensaje nuevo de WhatsApp', 'Ing. Luis Méndez envió 2 fotos del equipo.'],
        ['stock', 'Stock bajo', 'Kit de lente objetivo GIF-H190: sin existencias.'],
    ];

    public function handle(): int
    {
        $arg = $this->argument('usuario');
        $u = is_numeric($arg) ? User::find($arg) : User::where('email', $arg)->first();
        if (! $u) {
            $this->error('No encontré a ese usuario.');

            return self::FAILURE;
        }

        if ($this->option('borrar')) {
            $n = DB::table('notifications')->where('notifiable_id', $u->id)->where('notifiable_type', $u->getMorphClass())->where('type', self::TIPO)->delete();
            $this->info("Se quitaron {$n} notificaciones de prueba de {$u->name}.");

            return self::SUCCESS;
        }

        $total = max(1, (int) $this->option('n'));
        for ($i = 0; $i < $total; $i++) {
            [$cat, $titulo, $texto] = self::EJEMPLOS[$i % count(self::EJEMPLOS)];
            $fecha = now()->subMinutes($i * 37 + 1);
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => self::TIPO,
                'notifiable_type' => $u->getMorphClass(),
                'notifiable_id' => $u->id,
                'data' => json_encode(['titulo' => $titulo, 'texto' => $texto, 'url' => route('dashboard'), 'categoria' => $cat], JSON_UNESCAPED_UNICODE),
                'read_at' => $i >= 8 ? $fecha : null,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ]);
        }

        $this->info("Se crearon {$total} notificaciones de prueba para {$u->name}. Quítalas con --borrar.");

        return self::SUCCESS;
    }
}
