<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

function evento_local_publicador_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

function evento_local_publicador_index_exists(PDO $pdo, string $table, string $index): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute([$table, $index]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!evento_local_publicador_column_exists($pdo, 'evento_local', 'id_usuario')) {
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `organizador`'
        );
    }
    if (!evento_local_publicador_index_exists($pdo, 'evento_local', 'idx_evento_local_usuario')) {
        $pdo->exec('ALTER TABLE `evento_local` ADD KEY `idx_evento_local_usuario` (`id_usuario`)');
    }

    if (!evento_local_publicador_column_exists($pdo, 'evento_local_solicitud', 'id_usuario')) {
        $pdo->exec(
            'ALTER TABLE `evento_local_solicitud`
             ADD COLUMN `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `organizador`'
        );
    }
    if (!evento_local_publicador_index_exists($pdo, 'evento_local_solicitud', 'idx_evento_solicitud_usuario')) {
        $pdo->exec('ALTER TABLE `evento_local_solicitud` ADD KEY `idx_evento_solicitud_usuario` (`id_usuario`)');
    }

    $pdo->exec(
        "UPDATE `evento_local_solicitud` s
         INNER JOIN `usuario` u
           ON LOWER(TRIM(u.email)) COLLATE utf8mb4_general_ci = LOWER(TRIM(s.contacto_email)) COLLATE utf8mb4_general_ci
         SET s.id_usuario = u.id_usuario
         WHERE s.id_usuario IS NULL AND TRIM(s.contacto_email) <> ''"
    );

    $pdo->exec(
        "UPDATE `evento_local` e
         INNER JOIN `evento_local_solicitud` s
           ON s.titulo = e.titulo AND s.fecha_inicio = e.fecha_inicio AND s.estado = 'aprobada'
         SET e.id_usuario = s.id_usuario
         WHERE e.id_usuario IS NULL AND s.id_usuario IS NOT NULL"
    );

    echo json_encode(['ok' => true, 'msg' => 'Publicador evento_local configurado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
