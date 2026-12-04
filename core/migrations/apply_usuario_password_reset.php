<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'usuario\' AND COLUMN_NAME = ?'
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
};

$columns = [
    'password_reset_token_hash' => "ADD COLUMN `password_reset_token_hash` VARCHAR(64) NULL DEFAULT NULL COMMENT 'SHA-256 del token de recuperación de clave'",
    'password_reset_token_expira' => "ADD COLUMN `password_reset_token_expira` DATETIME NULL DEFAULT NULL COMMENT 'Caducidad del token de recuperación (1 hora)'",
    'password_reset_enviado_at' => "ADD COLUMN `password_reset_enviado_at` DATETIME NULL DEFAULT NULL COMMENT 'Último envío de correo de recuperación'",
];

try {
    $changes = [];
    $after = 'email_verif_enviado_at';
    if (!$colExists($pdo, $after)) {
        $after = 'email';
    }

    foreach ($columns as $name => $ddl) {
        if ($colExists($pdo, $name)) {
            continue;
        }
        $afterClause = $colExists($pdo, $after) ? " AFTER `{$after}`" : '';
        $pdo->exec("ALTER TABLE `usuario` {$ddl}{$afterClause}");
        $changes[] = $name;
        $after = $name;
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Columnas recuperación de clave en usuario',
        'changes' => $changes,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
