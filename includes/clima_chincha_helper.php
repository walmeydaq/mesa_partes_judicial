<?php
declare(strict_types=1);

/**
 * Clima actual de Lima, Lima, Lima (Open-Meteo, API gratuita sin clave).
 * Caché en servidor; si falla la API no bloquea ni rompe la cabecera.
 */

if (!function_exists('clima_chincha_lugar_nombre')) {
    /** Distrito, provincia y departamento. */
    function clima_chincha_lugar_nombre(): string
    {
        return 'Lima, Lima, Lima';
    }
}

if (!function_exists('clima_chincha_coords')) {
    /**
     * Cercado de Lima (distrito Lima, provincia Lima, departamento Lima).
     *
     * @return array{lat: float, lon: float}
     */
    function clima_chincha_coords(): array
    {
        return [
            'lat' => -12.0464,
            'lon' => -77.0428,
        ];
    }
}

if (!function_exists('clima_chincha_slug')) {
    function clima_chincha_slug(): string
    {
        return 'clima-chincha-alta';
    }
}

if (!function_exists('clima_chincha_public_url')) {
    function clima_chincha_public_url(): string
    {
        if (!function_exists('site_url')) {
            require_once __DIR__ . '/url_helper.php';
        }

        return site_url('clima_chincha');
    }
}

if (!function_exists('clima_chincha_obtener')) {
    /**
     * @return array{
     *   temp: int,
     *   temp_label: string,
     *   icon: string,
     *   descripcion: string,
     *   lugar: string,
     *   fecha_texto: string,
     *   fecha_iso: string
     * }|null
     */
    function clima_chincha_obtener(): ?array
    {
        require_once dirname(__DIR__) . '/core/timezone.php';

        $detalle = clima_chincha_obtener_detalle();
        if (is_array($detalle) && !empty($detalle['actual']) && is_array($detalle['actual'])) {
            $actual = $detalle['actual'];

            return clima_chincha_con_fecha_actual([
                'temp' => (int) ($actual['temp'] ?? 0),
                'temp_label' => (string) ($actual['temp_label'] ?? ((int) ($actual['temp'] ?? 0) . '°C')),
                'icon' => (string) ($actual['icon'] ?? 'fa-cloud'),
                'descripcion' => (string) ($actual['descripcion'] ?? ''),
            ]);
        }

        // Fallback si falla el detalle (misma API básica histórica).
        require_once __DIR__ . '/cache_helper.php';
        $fetched = clima_chincha_fetch_api();
        if ($fetched === null) {
            return null;
        }

        return clima_chincha_con_fecha_actual($fetched);
    }
}

if (!function_exists('clima_chincha_con_fecha_actual')) {
    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    function clima_chincha_con_fecha_actual(array $data): array
    {
        $fecha = clima_chincha_fecha_actual();
        $data['fecha_texto'] = $fecha['texto'];
        $data['fecha_iso'] = $fecha['iso'];
        $data['lugar'] = clima_chincha_lugar_nombre();

        return $data;
    }
}

if (!function_exists('clima_chincha_fecha_actual')) {
    /**
     * @return array{texto: string, iso: string}
     */
    function clima_chincha_fecha_actual(): array
    {
        $dt = new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE));

        $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $meses = [
            'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
            'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
        ];

        $diaSemana = $dias[(int) $dt->format('w')];
        $dia = (int) $dt->format('j');
        $mes = $meses[(int) $dt->format('n') - 1];
        $anio = $dt->format('Y');

        return [
            'texto' => ucfirst($diaSemana) . ', ' . $dia . ' de ' . $mes . ' de ' . $anio,
            'iso' => $dt->format('Y-m-d'),
        ];
    }
}

if (!function_exists('clima_chincha_fetch_api')) {
    /**
     * @return array{
     *   temp: int,
     *   temp_label: string,
     *   icon: string,
     *   descripcion: string
     * }|null
     */
    function clima_chincha_fetch_api(): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $coords = clima_chincha_coords();
        $url = 'https://api.open-meteo.com/v1/forecast'
            . '?latitude=' . rawurlencode((string) $coords['lat'])
            . '&longitude=' . rawurlencode((string) $coords['lon'])
            . '&current=temperature_2m,weather_code'
            . '&timezone=America%2FLima'
            . '&forecast_days=1';

        $json = clima_chincha_api_request($url, 3);
        if (!is_array($json)) {
            return null;
        }

        if (!isset($json['current']) || !is_array($json['current'])) {
            return null;
        }

        $current = $json['current'];
        if (!isset($current['temperature_2m'], $current['weather_code'])) {
            return null;
        }

        $temp = (int) round((float) $current['temperature_2m']);
        $code = (int) $current['weather_code'];
        $meta = clima_chincha_weather_meta($code);

        return [
            'temp' => $temp,
            'temp_label' => $temp . '°C',
            'icon' => $meta['icon'],
            'descripcion' => $meta['descripcion'],
        ];
    }
}

if (!function_exists('clima_chincha_weather_meta')) {
    /**
     * Códigos WMO (Open-Meteo) → icono Font Awesome y etiqueta en español.
     *
     * @return array{icon: string, descripcion: string}
     */
    function clima_chincha_weather_meta(int $code): array
    {
        $map = [
            0 => ['icon' => 'fa-sun', 'descripcion' => 'Despejado'],
            1 => ['icon' => 'fa-cloud-sun', 'descripcion' => 'Mayormente despejado'],
            2 => ['icon' => 'fa-cloud-sun', 'descripcion' => 'Parcialmente nublado'],
            3 => ['icon' => 'fa-cloud', 'descripcion' => 'Nublado'],
            45 => ['icon' => 'fa-smog', 'descripcion' => 'Niebla'],
            48 => ['icon' => 'fa-smog', 'descripcion' => 'Niebla con escarcha'],
            51 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Llovizna ligera'],
            53 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Llovizna'],
            55 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Llovizna intensa'],
            56 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Llovizna helada'],
            57 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Llovizna helada intensa'],
            61 => ['icon' => 'fa-cloud-showers-heavy', 'descripcion' => 'Lluvia ligera'],
            63 => ['icon' => 'fa-cloud-showers-heavy', 'descripcion' => 'Lluvia moderada'],
            65 => ['icon' => 'fa-cloud-showers-heavy', 'descripcion' => 'Lluvia fuerte'],
            66 => ['icon' => 'fa-cloud-showers-heavy', 'descripcion' => 'Lluvia helada ligera'],
            67 => ['icon' => 'fa-cloud-showers-heavy', 'descripcion' => 'Lluvia helada fuerte'],
            71 => ['icon' => 'fa-snowflake', 'descripcion' => 'Nieve ligera'],
            73 => ['icon' => 'fa-snowflake', 'descripcion' => 'Nieve moderada'],
            75 => ['icon' => 'fa-snowflake', 'descripcion' => 'Nieve intensa'],
            77 => ['icon' => 'fa-snowflake', 'descripcion' => 'Granizo de nieve'],
            80 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Chubascos ligeros'],
            81 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Chubascos'],
            82 => ['icon' => 'fa-cloud-rain', 'descripcion' => 'Chubascos fuertes'],
            85 => ['icon' => 'fa-snowflake', 'descripcion' => 'Chubascos de nieve'],
            86 => ['icon' => 'fa-snowflake', 'descripcion' => 'Chubascos de nieve fuertes'],
            95 => ['icon' => 'fa-bolt', 'descripcion' => 'Tormenta'],
            96 => ['icon' => 'fa-cloud-bolt', 'descripcion' => 'Tormenta con granizo'],
            99 => ['icon' => 'fa-cloud-bolt', 'descripcion' => 'Tormenta con granizo fuerte'],
        ];

        return $map[$code] ?? ['icon' => 'fa-cloud', 'descripcion' => 'Condición actual'];
    }
}

if (!function_exists('clima_chincha_obtener_resumen_portada')) {
    /**
     * Resumen compacto para portada (usa caché de detalle o actual).
     *
     * @return array<string, mixed>|null
     */
    function clima_chincha_obtener_resumen_portada(): ?array
    {
        $detalle = clima_chincha_obtener_detalle();
        if (is_array($detalle) && !empty($detalle['actual']) && is_array($detalle['actual'])) {
            $actual = $detalle['actual'];

            return [
                'temp' => (int) ($actual['temp'] ?? 0),
                'icon' => (string) ($actual['icon'] ?? 'fa-cloud'),
                'descripcion' => (string) ($actual['descripcion'] ?? ''),
                'fecha_texto' => (string) ($detalle['fecha_texto'] ?? ''),
                'lugar' => (string) ($detalle['lugar'] ?? clima_chincha_lugar_nombre()),
                'humedad' => $actual['humedad'] ?? null,
                'sensacion' => $actual['sensacion'] ?? null,
                'viento_kmh' => $actual['viento_kmh'] ?? null,
                'viento_dir' => (string) ($actual['viento_dir'] ?? ''),
                'daily_preview' => array_slice(is_array($detalle['daily'] ?? null) ? $detalle['daily'] : [], 0, 3),
                'url' => clima_chincha_public_url(),
            ];
        }

        $basico = clima_chincha_obtener();
        if (!is_array($basico)) {
            return null;
        }

        return [
            'temp' => (int) ($basico['temp'] ?? 0),
            'icon' => (string) ($basico['icon'] ?? 'fa-cloud'),
            'descripcion' => (string) ($basico['descripcion'] ?? ''),
            'fecha_texto' => (string) ($basico['fecha_texto'] ?? ''),
            'lugar' => (string) ($basico['lugar'] ?? clima_chincha_lugar_nombre()),
            'humedad' => null,
            'sensacion' => null,
            'viento_kmh' => null,
            'viento_dir' => '',
            'daily_preview' => [],
            'url' => clima_chincha_public_url(),
        ];
    }
}

if (!function_exists('clima_chincha_obtener_detalle')) {
    /**
     * @return array<string, mixed>|null
     */
    function clima_chincha_obtener_detalle(): ?array
    {
        require_once __DIR__ . '/cache_helper.php';
        require_once dirname(__DIR__) . '/core/timezone.php';

        $cacheKey = 'clima_lima_detalle';
        $cached = cache_get($cacheKey);

        if (is_array($cached) && !empty($cached['actual'])) {
            return clima_chincha_detalle_con_fecha($cached);
        }

        $fetched = clima_chincha_fetch_detalle_api();
        if ($fetched === null) {
            return null;
        }

        cache_set($cacheKey, $fetched, 2700);

        return clima_chincha_detalle_con_fecha($fetched);
    }
}

if (!function_exists('clima_chincha_detalle_con_fecha')) {
    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    function clima_chincha_detalle_con_fecha(array $data): array
    {
        $fecha = clima_chincha_fecha_actual();
        $data['fecha_texto'] = $fecha['texto'];
        $data['fecha_iso'] = $fecha['iso'];
        $data['lugar'] = clima_chincha_lugar_nombre();
        $data['pais'] = 'Perú';

        return $data;
    }
}

if (!function_exists('clima_chincha_fetch_detalle_api')) {
    /**
     * @return array<string, mixed>|null
     */
    function clima_chincha_fetch_detalle_api(): ?array
    {
        $coords = clima_chincha_coords();
        $url = 'https://api.open-meteo.com/v1/forecast'
            . '?latitude=' . rawurlencode((string) $coords['lat'])
            . '&longitude=' . rawurlencode((string) $coords['lon'])
            . '&current=temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,weather_code,wind_speed_10m,wind_direction_10m'
            . '&hourly=temperature_2m,weather_code,precipitation_probability'
            . '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max'
            . '&timezone=America%2FLima'
            . '&forecast_days=7';

        $json = clima_chincha_api_request($url, 5);
        if (!is_array($json)) {
            return null;
        }

        $current = $json['current'] ?? null;
        if (!is_array($current) || !isset($current['temperature_2m'], $current['weather_code'])) {
            return null;
        }

        $code = (int) $current['weather_code'];
        $meta = clima_chincha_weather_meta($code);
        $actualizado = '';
        if (!empty($current['time'])) {
            try {
                $dt = new DateTimeImmutable((string) $current['time'], new DateTimeZone(APP_TIMEZONE));
                $actualizado = $dt->format('H:i');
            } catch (Throwable) {
                $actualizado = '';
            }
        }

        $actual = [
            'temp' => (int) round((float) $current['temperature_2m']),
            'temp_label' => (int) round((float) $current['temperature_2m']) . '°C',
            'icon' => $meta['icon'],
            'descripcion' => $meta['descripcion'],
            'weather_code' => $code,
            'humedad' => isset($current['relative_humidity_2m']) ? (int) round((float) $current['relative_humidity_2m']) : null,
            'sensacion' => isset($current['apparent_temperature']) ? (int) round((float) $current['apparent_temperature']) : null,
            'precipitacion_mm' => isset($current['precipitation']) ? round((float) $current['precipitation'], 1) : null,
            'viento_kmh' => isset($current['wind_speed_10m']) ? (int) round((float) $current['wind_speed_10m']) : null,
            'viento_dir' => clima_chincha_wind_direction_label(
                isset($current['wind_direction_10m']) ? (float) $current['wind_direction_10m'] : null
            ),
            'actualizado' => $actualizado,
        ];

        return [
            'actual' => $actual,
            'hourly' => clima_chincha_parse_hourly($json['hourly'] ?? null),
            'daily' => clima_chincha_parse_daily($json['daily'] ?? null),
            'fuente' => 'Open-Meteo',
        ];
    }
}

if (!function_exists('clima_chincha_api_request')) {
    function clima_chincha_api_request(string $url, int $timeoutSeconds = 3): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init();
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => min(2, $timeoutSeconds),
            CURLOPT_TIMEOUT => max(1, $timeoutSeconds),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'SISMYPE-Chincha/1.0',
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError !== '' || $httpCode < 200 || $httpCode >= 300) {
            return null;
        }

        try {
            $json = json_decode((string) $response, true, 16, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        return is_array($json) ? $json : null;
    }
}

if (!function_exists('clima_chincha_parse_hourly')) {
    /**
     * @param mixed $hourly
     * @return list<array<string, mixed>>
     */
    function clima_chincha_parse_hourly(mixed $hourly): array
    {
        if (!is_array($hourly)) {
            return [];
        }

        $times = $hourly['time'] ?? [];
        $temps = $hourly['temperature_2m'] ?? [];
        $codes = $hourly['weather_code'] ?? [];
        $probs = $hourly['precipitation_probability'] ?? [];
        if (!is_array($times)) {
            return [];
        }

        $now = new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE));
        $items = [];

        foreach ($times as $i => $timeRaw) {
            try {
                $dt = new DateTimeImmutable((string) $timeRaw, new DateTimeZone(APP_TIMEZONE));
            } catch (Throwable) {
                continue;
            }

            if ($dt < $now->setTime((int) $now->format('H'), 0, 0)) {
                continue;
            }

            $code = (int) ($codes[$i] ?? 0);
            $meta = clima_chincha_weather_meta($code);
            $items[] = [
                'hora' => $dt->format('H:i'),
                'dia' => clima_chincha_dia_corto($dt),
                'temp' => isset($temps[$i]) ? (int) round((float) $temps[$i]) : null,
                'icon' => $meta['icon'],
                'descripcion' => $meta['descripcion'],
                'precip_prob' => isset($probs[$i]) ? (int) round((float) $probs[$i]) : null,
            ];

            if (count($items) >= 24) {
                break;
            }
        }

        return $items;
    }
}

if (!function_exists('clima_chincha_parse_daily')) {
    /**
     * @param mixed $daily
     * @return list<array<string, mixed>>
     */
    function clima_chincha_parse_daily(mixed $daily): array
    {
        if (!is_array($daily)) {
            return [];
        }

        $times = $daily['time'] ?? [];
        $maxTemps = $daily['temperature_2m_max'] ?? [];
        $minTemps = $daily['temperature_2m_min'] ?? [];
        $codes = $daily['weather_code'] ?? [];
        $precipSums = $daily['precipitation_sum'] ?? [];
        $precipProbs = $daily['precipitation_probability_max'] ?? [];
        if (!is_array($times)) {
            return [];
        }

        $items = [];
        foreach ($times as $i => $dateRaw) {
            try {
                $dt = new DateTimeImmutable((string) $dateRaw, new DateTimeZone(APP_TIMEZONE));
            } catch (Throwable) {
                continue;
            }

            $code = (int) ($codes[$i] ?? 0);
            $meta = clima_chincha_weather_meta($code);
            $items[] = [
                'fecha_iso' => $dt->format('Y-m-d'),
                'fecha_texto' => clima_chincha_fecha_dia($dt),
                'dia_corto' => clima_chincha_dia_corto($dt),
                'temp_max' => isset($maxTemps[$i]) ? (int) round((float) $maxTemps[$i]) : null,
                'temp_min' => isset($minTemps[$i]) ? (int) round((float) $minTemps[$i]) : null,
                'icon' => $meta['icon'],
                'descripcion' => $meta['descripcion'],
                'precip_mm' => isset($precipSums[$i]) ? round((float) $precipSums[$i], 1) : null,
                'precip_prob' => isset($precipProbs[$i]) ? (int) round((float) $precipProbs[$i]) : null,
            ];
        }

        return $items;
    }
}

if (!function_exists('clima_chincha_dia_corto')) {
    function clima_chincha_dia_corto(DateTimeImmutable $dt): string
    {
        $dias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];

        return $dias[(int) $dt->format('w')];
    }
}

if (!function_exists('clima_chincha_fecha_dia')) {
    function clima_chincha_fecha_dia(DateTimeImmutable $dt): string
    {
        $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $meses = [
            'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
            'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
        ];

        $diaSemana = $dias[(int) $dt->format('w')];
        $dia = (int) $dt->format('j');
        $mes = $meses[(int) $dt->format('n') - 1];

        return ucfirst($diaSemana) . ' ' . $dia . ' de ' . $mes;
    }
}

if (!function_exists('clima_chincha_wind_direction_label')) {
    function clima_chincha_wind_direction_label(?float $degrees): string
    {
        if ($degrees === null) {
            return '—';
        }

        $dirs = ['N', 'NE', 'E', 'SE', 'S', 'SO', 'O', 'NO'];
        $idx = (int) round($degrees / 45) % 8;

        return $dirs[$idx];
    }
}
