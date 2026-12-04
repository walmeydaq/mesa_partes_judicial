<?php
declare(strict_types=1);

/**
 * Redes sociales globales del sitio (tabla configuracion).
 */

if (!function_exists('config_redes_sociales_header')) {
    /**
     * Orden cabecera: WhatsApp, TikTok, YouTube, X, Instagram, Facebook.
     *
     * @param array<string, mixed> $webConfig
     * @return list<array{key:string, url:string, icon:string, label:string, tone:string}>
     */
    function config_redes_sociales_header(array $webConfig): array
    {
        require_once __DIR__ . '/directorio_social_helper.php';

        $items = [];
        $waDigits = preg_replace('/\D+/', '', trim((string) ($webConfig['Whatsapp_Central'] ?? '')));
        if ($waDigits !== '') {
            $items[] = [
                'key' => 'whatsapp',
                'url' => 'https://api.whatsapp.com/send?phone=' . rawurlencode($waDigits),
                'icon' => 'fa-whatsapp',
                'label' => 'WhatsApp',
                'tone' => 'wa',
            ];
        }

        $orden = [
            ['key' => 'tiktok', 'field' => 'link_tiktok'],
            ['key' => 'youtube', 'field' => 'link_youtube'],
            ['key' => 'x', 'field' => 'link_x'],
            ['key' => 'instagram', 'field' => 'link_instagram'],
            ['key' => 'facebook', 'field' => 'link_facebook'],
        ];

        $catalogo = directorio_redes_catalogo();
        foreach ($orden as $def) {
            $key = (string) $def['key'];
            $raw = trim((string) ($webConfig[$def['field']] ?? ''));
            if ($raw === '' || $raw === '#') {
                continue;
            }

            $meta = $catalogo[$key] ?? null;
            if ($meta === null) {
                continue;
            }

            $url = directorio_normalizar_url_social($key, $raw);
            if ($url === '') {
                continue;
            }

            $items[] = [
                'key' => $key,
                'url' => $url,
                'icon' => (string) ($meta['icon'] ?? 'fa-link'),
                'label' => (string) ($meta['label'] ?? ucfirst($key)),
                'tone' => $key,
            ];
        }

        return $items;
    }
}
