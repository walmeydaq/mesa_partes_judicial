<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/usuario_rol_helper.php';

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
    $sqlFile = __DIR__ . '/2026_07_11_usuario_rol_catalogo.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_11_usuario_rol_catalogo.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if ($tableExists($pdo, 'usuario_rol_catalogo')) {
        usuario_roles_catalogo_seed($pdo);
    }

    if ($tableExists($pdo, 'usuario')) {
        $stCol = $pdo->query("SHOW COLUMNS FROM usuario LIKE 'rol'");
        $col = $stCol ? $stCol->fetch(PDO::FETCH_ASSOC) : false;
        $type = strtolower((string) ($col['Type'] ?? ''));
        if ($type !== '' && str_contains($type, 'enum')) {
            $pdo->exec("ALTER TABLE usuario MODIFY COLUMN rol VARCHAR(32) NOT NULL DEFAULT 'usuario'");
        }
    }

    usuario_roles_catalogo_reset_cache();

    echo json_encode([
        'ok' => true,
        'msg' => 'Catálogo de roles de usuario aplicado',
        'tabla' => $tableExists($pdo, 'usuario_rol_catalogo'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
