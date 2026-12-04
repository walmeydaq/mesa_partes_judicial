<?php
declare(strict_types=1);

/**
 * Renumera menús admin de 1..n dentro de cada giro (preserva orden relativo).
 *
 * @return int Cantidad de filas menus_admin_giros actualizadas
 */
function menus_admin_reindex_orden_giro(PDO $pdo, int $idGiro = 0, string $estado = ''): int
{
    if (!menus_admin_giros_tiene_orden($pdo)) {
        return 0;
    }

    $giros = [];
    if ($idGiro > 0) {
        $giros = [$idGiro];
    } else {
        $giros = array_map('intval', $pdo->query('SELECT id_giro FROM giros ORDER BY id_giro ASC')->fetchAll(PDO::FETCH_COLUMN));
    }

    $whereEstado = '';
    if ($estado !== '' && in_array($estado, ['activo', 'inactivo'], true)) {
        $whereEstado = ' AND m.estado = ' . $pdo->quote($estado);
    }

    $total = 0;
    $sqlList = "SELECT mag.id_menu
                FROM menus_admin_giros mag
                INNER JOIN menus_admin m ON m.id_menu = mag.id_menu
                WHERE mag.id_giro = :id_giro{$whereEstado}
                ORDER BY COALESCE(NULLIF(mag.orden, 0), m.orden) ASC, m.id_menu ASC";
    $sqlUpd = 'UPDATE menus_admin_giros SET orden = ? WHERE id_menu = ? AND id_giro = ?';

    foreach ($giros as $gid) {
        $st = $pdo->prepare($sqlList);
        $st->bindValue(':id_giro', $gid, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_COLUMN);

        $orden = 1;
        $upd = $pdo->prepare($sqlUpd);
        foreach ($rows as $idMenu) {
            $upd->execute([$orden, (int) $idMenu, $gid]);
            $orden++;
            $total++;
        }
    }

    return $total;
}

function menus_admin_giros_tiene_orden(PDO $pdo): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = \'menus_admin_giros\'
           AND COLUMN_NAME = \'orden\''
    );
    $st->execute();
    return (int) $st->fetchColumn() > 0;
}

/**
 * Orden efectivo para listado / sidebar según giro.
 */
function menus_admin_orden_expr(PDO $pdo, int $idGiro): string
{
    if ($idGiro > 0 && menus_admin_giros_tiene_orden($pdo)) {
        return 'COALESCE(NULLIF(mag.orden, 0), m.orden)';
    }
    return 'm.orden';
}
