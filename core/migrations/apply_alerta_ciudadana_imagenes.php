<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/alerta_ciudadana_helper.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
};

try {
    $sqlFile = __DIR__ . '/2026_07_11_alerta_ciudadana_imagenes.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_11_alerta_ciudadana_imagenes.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if ($tableExists($pdo, 'alerta_ciudadana_imagen') && $tableExists($pdo, 'alerta_ciudadana')) {
        $rows = $pdo->query(
            "SELECT a.id_alerta, a.url_imagen
             FROM alerta_ciudadana a
             LEFT JOIN alerta_ciudadana_imagen i ON i.id_alerta = a.id_alerta
             WHERE i.id_imagen IS NULL AND TRIM(a.url_imagen) <> ''"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if ($rows !== []) {
            $ins = $pdo->prepare(
                "INSERT INTO alerta_ciudadana_imagen (id_alerta, url_imagen, orden, estado)
                 VALUES (?, ?, 1, 'activo')"
            );
            foreach ($rows as $row) {
                $ins->execute([(int) $row['id_alerta'], (string) $row['url_imagen']]);
            }
        }
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Galería de alertas ciudadanas aplicada',
        'tabla' => $tableExists($pdo, 'alerta_ciudadana_imagen'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
