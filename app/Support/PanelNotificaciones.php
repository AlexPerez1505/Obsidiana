<?php

namespace App\Support;

use App\Models\User;
use App\Notifications;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Datos del panel de notificaciones en vivo (la campana).
 *
 * Cada aviso cae en uno de los tipos del panel según su clase; un aviso
 * puede decidirlo él mismo con `categoria` en sus datos. Las notificaciones
 * NO se borran al leerse: solo quedan como leídas, y desaparecen únicamente
 * cuando el usuario las borra.
 */
class PanelNotificaciones
{
    /** clave => [etiqueta, color, clases que caen aquí] */
    public const TIPOS = [
        'cotizaciones' => ['Cotizaciones', '#7c3aed', [Notifications\SeguimientoRecordatorio::class]],
        'pedidos' => ['Pedidos', '#2563eb', [
            Notifications\OrdenSalidaAsignada::class, Notifications\EtapaSalidaAsignada::class,
            Notifications\EtapaSalidaActualizada::class, Notifications\VentaCancelada::class,
            Notifications\MaterialRequestSubmitted::class,
        ]],
        'whatsapp' => ['WhatsApp', '#16a34a', []],
        'mantenimientos' => ['Mantenimientos', '#ea580c', [
            Notifications\OrdenServicioAsignada::class, Notifications\OrdenServicioAviso::class,
            Notifications\ProcesoAsignado::class, Notifications\AvisoDeGarantia::class,
        ]],
        'pagos' => ['Pagos', '#0891b2', [Notifications\PagoPorAprobar::class]],
        'stock' => ['Stock bajo', '#dc2626', [Notifications\CongresoPiezasSinRegresar::class]],
    ];

    public const OTROS = ['Avisos', '#64748b'];

    /** Cuántas se mandan al panel (las más recientes, leídas o no). */
    public const LIMITE = 60;

    public static function tipoDe(DatabaseNotification $n): string
    {
        $propia = $n->data['categoria'] ?? null;
        if (is_string($propia) && isset(self::TIPOS[$propia])) {
            return $propia;
        }

        foreach (self::TIPOS as $clave => [, , $clases]) {
            if (in_array($n->type, $clases, true)) {
                return $clave;
            }
        }

        return 'otros';
    }

    public static function datos(User $u): array
    {
        $lista = $u->notifications()->latest()->limit(self::LIMITE)->get();
        $sinLeer = $u->unreadNotifications()->get(['id', 'type', 'data', 'created_at']);

        $porTipo = array_fill_keys(array_keys(self::TIPOS), 0);
        foreach ($sinLeer as $n) {
            $t = self::tipoDe($n);
            if (isset($porTipo[$t])) {
                $porTipo[$t]++;
            }
        }

        return [
            'sin_leer' => $sinLeer->count(),
            'hoy' => $u->notifications()->where('created_at', '>=', now()->startOfDay())->count(),
            'total' => $u->notifications()->count(),
            'por_tipo' => $porTipo,
            'tipos' => collect(self::TIPOS)->map(fn ($t) => ['nombre' => $t[0], 'color' => $t[1]])
                ->put('otros', ['nombre' => self::OTROS[0], 'color' => self::OTROS[1]]),
            'items' => $lista->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'tipo' => self::tipoDe($n),
                'titulo' => (string) ($n->data['titulo'] ?? 'Notificación'),
                'texto' => (string) ($n->data['texto'] ?? ''),
                'abrir' => route('notificaciones.abrir', $n->id),
                'leida' => $n->read_at !== null,
                'fecha' => $n->created_at?->toIso8601String(),
            ])->values(),
            'ahora' => now()->toIso8601String(),
        ];
    }
}
