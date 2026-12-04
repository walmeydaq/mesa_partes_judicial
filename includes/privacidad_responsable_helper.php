<?php
declare(strict_types=1);

/**
 * Datos del responsable del tratamiento (Ley 29733) desde configuracion.
 */

if (!function_exists('privacidad_responsable_desde_config')) {
    /**
     * @param array<string, mixed>|null $cfg
     * @return array{
     *   razon_social: string,
     *   ruc: string,
     *   domicilio: string,
     *   distrito: string,
     *   provincia: string,
     *   departamento: string,
     *   domicilio_completo: string,
     *   correo_arco: string,
     *   telefono_arco: string,
     *   plazo_arco_dias: int,
     *   encargados: string,
     *   transferencias: string,
     *   completo_identidad: bool,
     *   tiene_canal_arco: bool
     * }
     */
    function privacidad_responsable_desde_config(?array $cfg = null): array
    {
        if ($cfg === null) {
            global $webConfig;
            $cfg = is_array($webConfig ?? null) ? $webConfig : [];
        }

        $razon = trim((string) ($cfg['privacidad_razon_social'] ?? ''));
        $ruc = preg_replace('/\D+/', '', (string) ($cfg['privacidad_ruc'] ?? '')) ?? '';
        $domicilio = trim((string) ($cfg['privacidad_domicilio'] ?? ''));
        $distrito = trim((string) ($cfg['privacidad_distrito'] ?? ''));
        $provincia = trim((string) ($cfg['privacidad_provincia'] ?? ''));
        $departamento = trim((string) ($cfg['privacidad_departamento'] ?? ''));
        $correo = trim((string) ($cfg['privacidad_correo_arco'] ?? ''));
        $telefono = trim((string) ($cfg['privacidad_telefono_arco'] ?? ''));
        $plazo = (int) ($cfg['privacidad_plazo_arco_dias'] ?? 10);
        if ($plazo <= 0) {
            $plazo = 10;
        }
        $encargados = trim((string) ($cfg['privacidad_encargados'] ?? ''));
        $transferencias = trim((string) ($cfg['privacidad_transferencias'] ?? ''));

        $parts = array_values(array_filter([$domicilio, $distrito, $provincia, $departamento], static fn ($p) => $p !== ''));
        $domicilioCompleto = implode(', ', $parts);

        return [
            'razon_social' => $razon,
            'ruc' => $ruc,
            'domicilio' => $domicilio,
            'distrito' => $distrito,
            'provincia' => $provincia,
            'departamento' => $departamento,
            'domicilio_completo' => $domicilioCompleto,
            'correo_arco' => $correo,
            'telefono_arco' => $telefono,
            'plazo_arco_dias' => $plazo,
            'encargados' => $encargados,
            'transferencias' => $transferencias,
            'completo_identidad' => ($razon !== '' && strlen($ruc) === 11 && $domicilioCompleto !== ''),
            'tiene_canal_arco' => ($correo !== '' || $telefono !== ''),
        ];
    }
}

if (!function_exists('privacidad_normalizar_ruc')) {
    function privacidad_normalizar_ruc(?string $ruc): string
    {
        $digits = preg_replace('/\D+/', '', trim((string) $ruc));
        return is_string($digits) ? $digits : '';
    }
}

if (!function_exists('privacidad_normalizar_plazo_arco')) {
    function privacidad_normalizar_plazo_arco($valor): int
    {
        $n = (int) $valor;
        if ($n < 1) {
            return 10;
        }
        if ($n > 90) {
            return 90;
        }
        return $n;
    }
}
