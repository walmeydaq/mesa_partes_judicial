<?php
declare(strict_types=1);

/**
 * Agrega el tipo de alerta «Postes en mal estado» (idempotente por slug).
 * Uso: php core/migrations/apply_alerta_tipo_postes_mal_estado.php
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/alerta_ciudadana_helper.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

try {
    if (!alerta_ciudadana_tipos_tabla_existe($pdo)) {
        echo json_encode([
            'ok' => false,
            'msg' => 'Tabla alerta_ciudadana_tipo no existe. Ejecute apply_alerta_ciudadana_tipos.php primero.',
        ], JSON_UNESCAPED_UNICODE) . "\n";
        exit(1);
    }

    alerta_ciudadana_tipos_ensure_defaults($pdo);

    $st = $pdo->prepare(
        'SELECT id_tipo, slug, label, estado FROM alerta_ciudadana_tipo WHERE slug = ? LIMIT 1'
    );
    $st->execute(['postes_mal_estado']);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true,
        'msg' => $row
            ? 'Tipo Postes en mal estado disponible'
            : 'No se pudo verificar el tipo',
        'tipo' => $row ?: null,
    ], JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    exit(1);
}
