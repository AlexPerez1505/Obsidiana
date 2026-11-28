<?php

namespace App\Support;

use App\Models\Venta;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Documentos que viajan junto a la venta cuando se descarga su PDF.
 *
 * La regla vive aquí y no en cada controlador: el PDF que baja el asesor y el
 * que baja el cliente desde su liga pública deben traer exactamente lo mismo.
 */
class AnexosVenta
{
    /**
     * @return array<int, array{titulo: string, contenido: string}>
     */
    public static function para(Venta $venta): array
    {
        $venta->loadMissing(['customer', 'seller', 'items', 'pagos']);

        $anexos = [];

        // El contrato solo existe cuando se paga a plazos.
        if ($venta->requiereContrato()) {
            $anexos[] = [
                'titulo' => 'Contrato de compraventa',
                'contenido' => self::render('contrato', $venta),
            ];
        }

        // La carta garantía solo va cuando el equipo la tiene: hay ventas
        // (usado, refacciones, consumibles) que se cierran sin garantía.
        if ($venta->tieneGarantia()) {
            $anexos[] = [
                'titulo' => 'Carta garantía',
                'contenido' => self::render('garantia', $venta),
            ];
        }

        return $anexos;
    }

    /** Anexos permitidos para almacén, sin contrato ni importes. */
    public static function paraAlmacen(Venta $venta): array
    {
        $venta->loadMissing(['customer', 'seller', 'items', 'pagos']);

        if (! $venta->tieneGarantia()) {
            return [];
        }

        return [[
            'titulo' => 'Carta garantia',
            'contenido' => self::render('garantia', $venta),
        ]];
    }

    private static function render(string $vista, Venta $venta): string
    {
        return Pdf::loadView("structure.commercial_management.ventas.{$vista}", ['venta' => $venta])
            ->setPaper('letter')
            ->output();
    }
}
