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
    'email_verificado' => "ADD COLUMN `email_verificado` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = correo verificado'",
    'email_verif_token_hash' => "ADD COLUMN `email_verif_token_hash` VARCHAR(64) NULL DEFAULT NULL COMMENT 'SHA-256 del token de verificación'",
    'email_verif_token_expira' => "ADD COLUMN `email_verif_token_expira` DATETIME NULL DEFAULT NULL COMMENT 'Caducidad del token'",
    'email_verif_enviado_at' => "ADD COLUMN `email_verif_enviado_at` DATETIME NULL DEFAULT NULL COMMENT 'Último envío de correo de verificación'",
];

try {
    $changes = [];
    $after = 'email';

    foreach ($columns as $name => $ddl) {
        if ($colExists($pdo, $name)) {
            continue;
        }
        $afterClause = $colExists($pdo, $after) ? " AFTER `{$after}`" : '';
        $pdo->exec("ALTER TABLE `usuario` {$ddl}{$afterClause}");
        $changes[] = $name;
        $after = $name;
    }

    // Solo en el primer apply que crea la columna: usuarios existentes = verificados
    if (in_array('email_verificado', $changes, true)) {
        $pdo->exec('UPDATE `usuario` SET `email_verificado` = 1');
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Columnas verificación de correo en usuario',
        'changes' => $changes,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
