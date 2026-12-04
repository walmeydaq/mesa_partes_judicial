<?php
declare(strict_types=1);

/**
 * Visita diaria del portal (web_visita_diaria).
 * Separado de visita_helper.php para no parsear ~47 KB en páginas que solo registran la visita web.
 */

if (!function_exists('visita_cliente_ip')) {
    function visita_cliente_ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $candidate = trim($parts[0]);
            if ($candidate !== '') {
                $ip = $candidate;
            }
        }
        $ip = trim($ip);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return substr($ip, 0, 45);
        }
        return '0.0.0.0';
    }
}

if (!function_exists('visita_registrar_web')) {
    function visita_registrar_web(PDO $pdo, ?int $idUsuario): void
    {
        $ip = visita_cliente_ip();
        if ($ip === '0.0.0.0') {
            return;
        }

        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO web_visita_diaria (ip, fecha, id_usuario) VALUES (?, CURDATE(), ?)'
        );
        $stmt->execute([$ip, $idUsuario]);

        if ($idUsuario !== null && $idUsuario > 0) {
            $stmtUp = $pdo->prepare(
                'UPDATE web_visita_diaria
                 SET id_usuario = ?
                 WHERE ip = ? AND fecha = CURDATE() AND id_usuario IS NULL'
            );
            $stmtUp->execute([$idUsuario, $ip]);
        }
    }
}
