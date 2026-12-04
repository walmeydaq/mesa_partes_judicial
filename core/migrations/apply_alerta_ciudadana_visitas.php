<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare('SHOW TABLES LIKE ?');
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
};

$colExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
    $st->execute([$column]);
    return (bool) $st->fetchColumn();
};

if ($tableExists($pdo, 'alerta_ciudadana') && !$colExists($pdo, 'alerta_ciudadana', 'visitas')) {
    $pdo->exec(
        'ALTER TABLE `alerta_ciudadana` ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`'
    );
}

if (!$tableExists($pdo, 'alerta_ciudadana_visita_historial')) {
    $sqlFile = __DIR__ . '/2026_07_13_alerta_ciudadana_visitas.sql';
    if (!is_file($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_13_alerta_ciudadana_visitas.sql');
    }
    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new RuntimeException('No se pudo leer 2026_07_13_alerta_ciudadana_visitas.sql');
    }
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if ($stmt === '' || stripos($stmt, 'ALTER TABLE') === 0) {
            continue;
        }
        $pdo->exec($stmt);
    }
}

$fkAlerta = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.table_constraints
     WHERE table_schema = DATABASE()
       AND table_name = 'alerta_ciudadana_visita_historial'
       AND constraint_name = 'fk_avh_alerta'"
)->fetchColumn();
if (!(int) $fkAlerta && $tableExists($pdo, 'alerta_ciudadana_visita_historial')) {
    try {
        $pdo->exec(
            'ALTER TABLE `alerta_ciudadana_visita_historial`
             ADD CONSTRAINT `fk_avh_alerta`
             FOREIGN KEY (`id_alerta`) REFERENCES `alerta_ciudadana`(`id_alerta`)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
    } catch (Throwable $e) {
        error_log('apply_alerta_ciudadana_visitas fk_avh_alerta: ' . $e->getMessage());
    }
}

$fkUsuario = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.table_constraints
     WHERE table_schema = DATABASE()
       AND table_name = 'alerta_ciudadana_visita_historial'
       AND constraint_name = 'fk_avh_usuario'"
)->fetchColumn();
if (!(int) $fkUsuario && $tableExists($pdo, 'alerta_ciudadana_visita_historial')) {
    try {
        $pdo->exec(
            'ALTER TABLE `alerta_ciudadana_visita_historial`
             ADD CONSTRAINT `fk_avh_usuario`
             FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    } catch (Throwable $e) {
        error_log('apply_alerta_ciudadana_visitas fk_avh_usuario: ' . $e->getMessage());
    }
}

echo json_encode([
    'ok' => true,
    'msg' => 'Visitas alerta_ciudadana listas',
    'columna_visitas' => $colExists($pdo, 'alerta_ciudadana', 'visitas'),
    'tabla_historial' => $tableExists($pdo, 'alerta_ciudadana_visita_historial'),
], JSON_UNESCAPED_UNICODE);
