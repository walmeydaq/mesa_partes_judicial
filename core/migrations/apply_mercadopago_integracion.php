<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function mp_mig_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

function mp_mig_enum_has_value(PDO $pdo, string $table, string $column, string $value): bool
{
    $st = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    $type = (string) ($st->fetchColumn() ?: '');
    return stripos($type, "'" . $value . "'") !== false;
}

$changes = [];

if (mp_mig_column_exists($pdo, 'pedido', 'pago_metodo')
    && !mp_mig_enum_has_value($pdo, 'pedido', 'pago_metodo', 'mercadopago')) {
    $pdo->exec(
        "ALTER TABLE `pedido`
         MODIFY COLUMN `pago_metodo`
         ENUM('culqi','yape','plin','transferencia','efectivo','credito','mercadopago') NULL"
    );
    $changes[] = 'pedido.pago_metodo + mercadopago';
}

if (mp_mig_column_exists($pdo, 'pedido', 'culqi_token') && !mp_mig_column_exists($pdo, 'pedido', 'mp_preference_id')) {
    $pdo->exec(
        'ALTER TABLE `pedido`
         ADD COLUMN `mp_preference_id` VARCHAR(120) NULL AFTER `culqi_token`,
         ADD COLUMN `mp_payment_id` VARCHAR(120) NULL AFTER `mp_preference_id`'
    );
    $changes[] = 'pedido.mp_preference_id / mp_payment_id';
}

if (mp_mig_column_exists($pdo, 'credito_recarga', 'pago_metodo')
    && !mp_mig_enum_has_value($pdo, 'credito_recarga', 'pago_metodo', 'mercadopago')) {
    $pdo->exec(
        "ALTER TABLE `credito_recarga`
         MODIFY COLUMN `pago_metodo` ENUM('culqi','yape','plin','mercadopago') NOT NULL"
    );
    $changes[] = 'credito_recarga.pago_metodo + mercadopago';
}

if (mp_mig_column_exists($pdo, 'credito_recarga', 'culqi_charge_id')
    && !mp_mig_column_exists($pdo, 'credito_recarga', 'mp_preference_id')) {
    $pdo->exec(
        'ALTER TABLE `credito_recarga`
         ADD COLUMN `mp_preference_id` VARCHAR(120) NULL AFTER `culqi_charge_id`,
         ADD COLUMN `mp_payment_id` VARCHAR(120) NULL AFTER `mp_preference_id`'
    );
    $changes[] = 'credito_recarga.mp_preference_id / mp_payment_id';
}

echo json_encode(['ok' => true, 'msg' => 'Mercado Pago columnas listas', 'changes' => $changes], JSON_UNESCAPED_UNICODE);
