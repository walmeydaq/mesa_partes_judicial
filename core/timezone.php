<?php
declare(strict_types=1);

/**
 * Zona horaria única del proyecto (Perú, sin horario de verano).
 * Se carga desde core/db.php y includes/security_helper.php.
 * Respaldo recomendado en php.ini: date.timezone = America/Lima
 */
if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', 'America/Lima');
    date_default_timezone_set(APP_TIMEZONE);
}

if (!function_exists('portal_format_fecha_actualizacion')) {
    /**
     * Formato legible para última actualización (zona America/Lima).
     */
    function portal_format_fecha_actualizacion(?string $datetime, bool $conHora = false): string
    {
        $raw = trim((string) $datetime);
        if ($raw === '') {
            return '';
        }
        try {
            $dt = new DateTimeImmutable($raw, new DateTimeZone(APP_TIMEZONE));
        } catch (Throwable) {
            return '';
        }

        return $dt->format($conHora ? 'd/m/Y H:i' : 'd/m/Y');
    }
}
