<?php
declare(strict_types=1);

require_once __DIR__ . '/visita_web_diaria_helper.php';
require_once __DIR__ . '/client_ip.php';

/**
 * Registra visita web del portal directorio (páginas públicas del ecosistema).
 */
function directorio_portal_visita_web(PDO $pdo): void
{
    $idUsuario = null;
    if (session_status() !== PHP_SESSION_ACTIVE) {
        require_once __DIR__ . '/security_helper.php';
        security_session_start();
    }
    if (!empty($_SESSION['usuario']['id'])) {
        $idUsuario = (int) $_SESSION['usuario']['id'];
        if ($idUsuario <= 0) {
            $idUsuario = null;
        }
    }

    try {
        visita_registrar_web($pdo, $idUsuario);
    } catch (Throwable $e) {
        error_log('directorio_portal_visita_web: ' . $e->getMessage());
    }
}

/**
 * Registra una búsqueda del directorio para analytics.
 */
function directorio_busqueda_registrar(
    PDO $pdo,
    string $termino,
    int $resultados,
    string $origen,
    ?int $idRubro = null,
    ?int $idDistrito = null,
    ?int $idUsuario = null
): void {
    $termino = trim($termino);
    if (mb_strlen($termino) < 2) {
        return;
    }
    if (mb_strlen($termino) > 255) {
        $termino = mb_substr($termino, 0, 255);
    }

    $origen = $origen === 'autocomplete' ? 'autocomplete' : 'listado';
    $ip = client_ip();
    if ($ip === '') {
        $ip = '0.0.0.0';
    }

    if ($idRubro !== null && $idRubro <= 0) {
        $idRubro = null;
    }
    if ($idDistrito !== null && $idDistrito <= 0) {
        $idDistrito = null;
    }
    if ($idUsuario !== null && $idUsuario <= 0) {
        $idUsuario = null;
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO directorio_busqueda_log
                (termino, resultados, id_usuario, ip, id_rubro, id_distrito, origen, fecha_busqueda)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $termino,
            max(0, $resultados),
            $idUsuario,
            $ip,
            $idRubro,
            $idDistrito,
            $origen,
        ]);
    } catch (Throwable $e) {
        error_log('directorio_busqueda_registrar: ' . $e->getMessage());
    }
}
