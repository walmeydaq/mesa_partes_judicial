<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$col = 'acepta_comunicaciones_comerciales';
$st = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuario'
       AND COLUMN_NAME = :c"
);
$st->execute([':c' => $col]);
if ((int) $st->fetchColumn() === 0) {
    $pdo->exec(
        "ALTER TABLE `usuario`
         ADD COLUMN `acepta_comunicaciones_comerciales` tinyint(1) DEFAULT NULL
           COMMENT '1=autoriza, 0=no autoriza, NULL=pendiente'
           AFTER `id_distrito`"
    );
    echo "Columna {$col} agregada.\n";
} else {
    echo "Columna {$col} ya existe.\n";
}

// Cuentas que ya tenían perfil básico: por defecto "No autorizo" para no bloquear el acceso.
$upd = $pdo->exec(
    "UPDATE usuario
     SET acepta_comunicaciones_comerciales = 0
     WHERE acepta_comunicaciones_comerciales IS NULL
       AND id_sexo IS NOT NULL
       AND id_sexo <> ''
       AND fecha_nacimiento IS NOT NULL"
);
echo "Usuarios existentes con perfil básico: preferencia por defecto No autorizo (" . (int) $upd . ").\n";
echo "OK usuario acepta_comunicaciones_comerciales.\n";
