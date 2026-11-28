<?php

namespace App\Support;

use App\Models\Cobro;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pago dividido en varias formas (ej. $5,000 en efectivo + $5,000 por
 * transferencia). Es UN solo pago: un cobro, un recibo, una aprobación.
 *
 * El formulario manda formas[i][metodo|monto|referencia]. Con dos o más
 * renglones el pago queda con metodo "combinado", el monto es la suma y el
 * detalle va en "desglose". Con uno solo se trata como pago normal.
 */
class FormasDePago
{
    public const COMBINADO = 'combinado';

    public const MAX = 4;

    /** Reglas extra: se suman a las del formulario de pago. */
    public static function reglas(): array
    {
        return [
            'formas' => ['nullable', 'array', 'max:'.self::MAX],
            'formas.*.metodo' => ['required_with:formas', Rule::in(array_keys(Cobro::METODOS))],
            'formas.*.monto' => ['required_with:formas', 'numeric', 'min:0.01'],
            'formas.*.referencia' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** La regla de "metodo" cuando el pago puede venir dividido. */
    public static function reglaMetodo(): array
    {
        return ['required_without:formas', 'nullable', Rule::in([...array_keys(Cobro::METODOS), self::COMBINADO])];
    }

    public const MENSAJES = [
        'formas.max' => 'Se puede dividir el pago en máximo 4 formas.',
        'formas.*.monto.required_with' => 'Escribe cuánto se pagó con cada forma.',
        'formas.*.monto.min' => 'Cada forma de pago debe ser mayor a $0.',
        'formas.*.metodo.in' => 'Elige una forma de pago válida.',
    ];

    /**
     * Deja los datos listos para guardar: si vino dividido, metodo =
     * combinado, monto = la suma, referencia = las referencias juntas y
     * desglose = cada forma. Si no, los deja como estaban.
     */
    public static function normalizar(array $data): array
    {
        $formas = collect($data['formas'] ?? [])
            ->filter(fn ($f) => filled($f['metodo'] ?? null) && (float) ($f['monto'] ?? 0) > 0)
            ->map(fn ($f) => [
                'metodo' => $f['metodo'],
                'monto' => round((float) $f['monto'], 2),
                'referencia' => filled($f['referencia'] ?? null) ? trim($f['referencia']) : null,
            ])
            ->values();
        unset($data['formas']);

        // Ya venía normalizado (ej. al aprobar un pago subido): se respeta.
        if ($formas->isEmpty() && ($data['metodo'] ?? null) === self::COMBINADO && ! empty($data['desglose'])) {
            return $data;
        }

        if ($formas->count() < 2) {
            // Un solo renglón: es un pago normal.
            if ($formas->count() === 1) {
                $data['metodo'] = $formas[0]['metodo'];
                $data['monto'] = $formas[0]['monto'];
                $data['referencia'] = $formas[0]['referencia'] ?? ($data['referencia'] ?? null);
            }
            if (($data['metodo'] ?? null) === self::COMBINADO || blank($data['metodo'] ?? null)) {
                throw ValidationException::withMessages(['metodo' => 'Elige la forma de pago.']);
            }
            $data['desglose'] = $data['desglose'] ?? null;

            return $data;
        }

        $data['metodo'] = self::COMBINADO;
        $data['monto'] = round($formas->sum('monto'), 2);
        $data['desglose'] = $formas->all();
        $refs = $formas->filter(fn ($f) => $f['referencia'])
            ->map(fn ($f) => (Cobro::METODOS[$f['metodo']] ?? $f['metodo']).': '.$f['referencia']);
        $data['referencia'] = $refs->isNotEmpty() ? mb_substr($refs->implode(' · '), 0, 255) : ($data['referencia'] ?? null);

        return $data;
    }

    /** "Efectivo $5,000.00 + Transferencia $5,000.00" */
    public static function texto(?array $desglose): string
    {
        return collect($desglose ?? [])
            ->map(fn ($f) => (Cobro::METODOS[$f['metodo']] ?? ucfirst($f['metodo'])).' $'.number_format((float) $f['monto'], 2))
            ->implode(' + ');
    }
}
