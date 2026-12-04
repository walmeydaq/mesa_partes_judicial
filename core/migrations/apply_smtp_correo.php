<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'configuracion\' AND COLUMN_NAME = ?'
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
};

$columns = [
    'smtp_activo' => "ADD COLUMN `smtp_activo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = envíos SMTP habilitados'",
    'smtp_host' => "ADD COLUMN `smtp_host` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Servidor SMTP'",
    'smtp_puerto' => "ADD COLUMN `smtp_puerto` SMALLINT UNSIGNED NOT NULL DEFAULT 587 COMMENT 'Puerto SMTP (587 TLS / 465 SSL)'",
    'smtp_encriptacion' => "ADD COLUMN `smtp_encriptacion` VARCHAR(16) NOT NULL DEFAULT 'tls' COMMENT 'tls | ssl | none'",
    'smtp_usuario' => "ADD COLUMN `smtp_usuario` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Usuario SMTP'",
    'smtp_clave' => "ADD COLUMN `smtp_clave` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Clave SMTP o app password'",
    'smtp_from_email' => "ADD COLUMN `smtp_from_email` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Remitente From'",
    'smtp_from_nombre' => "ADD COLUMN `smtp_from_nombre` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Nombre visible From'",
    'smtp_reply_to' => "ADD COLUMN `smtp_reply_to` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Reply-To opcional'",
];

try {
    $changes = [];
    $after = 'google_maps_api_key';

    foreach ($columns as $name => $ddl) {
        if ($colExists($pdo, $name)) {
            continue;
        }
        $afterClause = $colExists($pdo, $after) ? " AFTER `{$after}`" : '';
        $pdo->exec("ALTER TABLE `configuracion` {$ddl}{$afterClause}");
        $changes[] = $name;
        $after = $name;
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Columnas SMTP en configuracion',
        'changes' => $changes,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
