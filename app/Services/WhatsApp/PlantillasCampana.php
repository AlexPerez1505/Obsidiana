<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Plantillas de WhatsApp que sirven para una campaña, tal como están
 * APROBADAS en Meta: categoría Marketing, 4 variables en el cuerpo
 * ({{1}} nombre, {{2}} oferta, {{3}} código, {{4}} vence) y un botón con
 * enlace dinámico (la oferta personal del cliente).
 *
 * Se leen de Meta y se guardan 10 minutos. Así la campaña manda con el
 * idioma, la imagen y los botones de la plantilla elegida, y la vista
 * previa enseña el texto exacto que se aprobó. Sin conexión con Meta (o en
 * modo "log") se usa la plantilla configurada en el .env.
 */
class PlantillasCampana
{
    private const CACHE = 'whatsapp.plantillas_campana';

    /**
     * @return array<string, array{nombre: string, idioma: string, texto: string, imagen: bool, boton: string, baja: bool, verificada: bool}>
     */
    public function disponibles(): array
    {
        $deMeta = $this->deMeta();

        return $deMeta ?: [$this->configurada()['nombre'] => $this->configurada()];
    }

    /** La plantilla con ese nombre, o la configurada si ya no está aprobada. */
    public function de(?string $nombre): array
    {
        $todas = $this->disponibles();

        return $todas[$nombre ?? ''] ?? $todas[config('promociones.whatsapp.plantilla')] ?? $this->configurada();
    }

    /** ¿Se pudo leer la lista real de Meta? (para validar el nombre elegido). */
    public function verificadas(): bool
    {
        return $this->deMeta() !== [];
    }

    public function olvidar(): void
    {
        Cache::forget(self::CACHE);
    }

    /** @return array<string, array> solo las aprobadas y compatibles */
    private function deMeta(): array
    {
        $cfg = config('promociones.whatsapp');
        if (($cfg['driver'] ?? 'log') !== 'meta' || blank($cfg['token']) || blank($cfg['business_account_id'])) {
            return [];
        }

        return Cache::remember(self::CACHE, now()->addMinutes(10), function () use ($cfg) {
            try {
                $r = Http::withToken($cfg['token'])->acceptJson()->timeout(10)
                    ->get('https://graph.facebook.com/'.$cfg['api_version'].'/'.$cfg['business_account_id'].'/message_templates', [
                        'fields' => 'name,status,category,language,components',
                        'limit' => 200,
                    ]);
            } catch (ConnectionException) {
                return [];
            }
            if (! $r->successful()) {
                return [];
            }

            $lista = [];
            foreach ((array) $r->json('data', []) as $t) {
                $p = $this->compatible($t);
                if ($p) {
                    $lista[$p['nombre']] = $p;
                }
            }
            ksort($lista);

            return $lista;
        }) ?: [];
    }

    /** La convierte a lo que usa la campaña, o null si no sirve para campañas. */
    private function compatible(array $t): ?array
    {
        if (($t['status'] ?? '') !== 'APPROVED' || ($t['category'] ?? '') !== 'MARKETING') {
            return null;
        }

        $comp = collect($t['components'] ?? []);
        $cuerpo = (string) ($comp->firstWhere('type', 'BODY')['text'] ?? '');
        preg_match_all('/\{\{(\d+)\}\}/', $cuerpo, $m);
        $variables = array_unique($m[1]);
        sort($variables);
        if ($variables !== ['1', '2', '3', '4']) {
            return null;
        }

        $botones = collect($comp->firstWhere('type', 'BUTTONS')['buttons'] ?? []);
        $enlace = $botones->first(fn ($b) => ($b['type'] ?? '') === 'URL' && str_contains((string) ($b['url'] ?? ''), '{{1}}'));
        if (! $enlace) {
            return null;
        }

        return [
            'nombre' => (string) $t['name'],
            'idioma' => (string) ($t['language'] ?? config('promociones.whatsapp.idioma')),
            'texto' => $cuerpo,
            'imagen' => strtoupper((string) ($comp->firstWhere('type', 'HEADER')['format'] ?? '')) === 'IMAGE',
            'boton' => (string) ($enlace['text'] ?? 'Ver oferta'),
            'baja' => $botones->contains(fn ($b) => ($b['type'] ?? '') === 'QUICK_REPLY'),
            'verificada' => true,
        ];
    }

    private function configurada(): array
    {
        $c = config('promociones.whatsapp');

        return [
            'nombre' => (string) $c['plantilla'],
            'idioma' => (string) $c['idioma'],
            'texto' => (string) $c['plantilla_texto'],
            'imagen' => (bool) $c['plantilla_con_imagen'],
            'boton' => (string) $c['plantilla_boton_texto'],
            'baja' => (bool) $c['plantilla_boton_baja'],
            'verificada' => false,
        ];
    }
}
