<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
};

if (!$colExists($pdo, 'guia_punto', 'id_usuario')) {
    $pdo->exec(
        'ALTER TABLE `guia_punto`
         ADD COLUMN `id_usuario` bigint(20) UNSIGNED DEFAULT NULL AFTER `estado`,
         ADD KEY `idx_guia_punto_usuario` (`id_usuario`)'
    );
    echo "Columna guia_punto.id_usuario agregada.\n";
} else {
    echo "Columna guia_punto.id_usuario ya existe.\n";
}

$fkExists = static function (PDO $pdo, string $table, string $constraint): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?'
    );
    $st->execute([$table, $constraint]);
    return (int) $st->fetchColumn() > 0;
};

if (!$fkExists($pdo, 'guia_punto', 'fk_guia_punto_usuario')) {
    try {
        $pdo->exec(
            'ALTER TABLE `guia_punto`
             ADD CONSTRAINT `fk_guia_punto_usuario`
             FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
        echo "FK fk_guia_punto_usuario agregada.\n";
    } catch (Throwable $e) {
        echo "FK guia_punto (opcional): " . $e->getMessage() . "\n";
    }
}

$tipoCol = $pdo->query(
    "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'directorio_publicacion' AND COLUMN_NAME = 'tipo_autor'"
)->fetchColumn();
if ($tipoCol && !str_contains((string) $tipoCol, 'guia')) {
    $pdo->exec(
        "ALTER TABLE `directorio_publicacion`
         MODIFY COLUMN `tipo_autor` enum('usuario','afiliado','guia') NOT NULL DEFAULT 'afiliado'"
    );
    echo "tipo_autor ampliado con guia.\n";
} else {
    echo "tipo_autor ya incluye guia.\n";
}

if (!$colExists($pdo, 'directorio_publicacion', 'id_punto')) {
    $pdo->exec(
        'ALTER TABLE `directorio_publicacion`
         ADD COLUMN `id_punto` int(11) DEFAULT NULL AFTER `id_afiliado`,
         ADD KEY `idx_pub_guia_punto` (`tipo_autor`, `id_punto`)'
    );
    echo "Columna directorio_publicacion.id_punto agregada.\n";
} else {
    echo "Columna directorio_publicacion.id_punto ya existe.\n";
}

if (!$fkExists($pdo, 'directorio_publicacion', 'fk_pub_guia_punto')) {
    try {
        $pdo->exec(
            'ALTER TABLE `directorio_publicacion`
             ADD CONSTRAINT `fk_pub_guia_punto`
             FOREIGN KEY (`id_punto`) REFERENCES `guia_punto` (`id_punto`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
        echo "FK fk_pub_guia_punto agregada.\n";
    } catch (Throwable $e) {
        echo "FK publicacion guia (opcional): " . $e->getMessage() . "\n";
    }
}

echo json_encode(['ok' => true, 'msg' => 'Migración guía gestor aplicada'], JSON_UNESCAPED_UNICODE) . "\n";
