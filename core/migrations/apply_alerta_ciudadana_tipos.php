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
    $sqlFile = __DIR__ . '/2026_07_11_alerta_ciudadana_tipos.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_11_alerta_ciudadana_tipos.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if ($tableExists($pdo, 'alerta_ciudadana_tipo')) {
        alerta_ciudadana_tipos_seed($pdo);
    }

    if ($tableExists($pdo, 'alerta_ciudadana')) {
        $stCol = $pdo->query("SHOW COLUMNS FROM alerta_ciudadana LIKE 'tipo'");
        $col = $stCol ? $stCol->fetch(PDO::FETCH_ASSOC) : false;
        $type = strtolower((string) ($col['Type'] ?? ''));
        if ($type !== '' && str_contains($type, 'enum')) {
            $pdo->exec('ALTER TABLE alerta_ciudadana MODIFY COLUMN tipo VARCHAR(50) NOT NULL');
        }
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Tipos de alerta ciudadana: tabla y datos iniciales aplicados',
        'tabla' => $tableExists($pdo, 'alerta_ciudadana_tipo'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
