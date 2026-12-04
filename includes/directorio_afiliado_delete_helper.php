<?php
declare(strict_types=1);

/**
 * Elimina en cascada los datos dependientes de un afiliado (orden seguro para FK).
 */
function directorio_afiliado_eliminar_dependencias(PDO $pdo, int $idAfiliado): void
{
    if ($idAfiliado <= 0) {
        return;
    }

    $pubIds = $pdo->prepare('SELECT id_publicacion FROM directorio_publicacion WHERE id_afiliado = ?');
    $pubIds->execute([$idAfiliado]);
    $idsPub = $pubIds->fetchAll(PDO::FETCH_COLUMN);

    if ($idsPub !== []) {
        $ph = implode(',', array_fill(0, count($idsPub), '?'));
        $pdo->prepare("DELETE FROM directorio_publicacion_reporte WHERE id_publicacion IN ({$ph})")->execute($idsPub);
        $pdo->prepare("DELETE FROM directorio_publicacion_like WHERE id_publicacion IN ({$ph})")->execute($idsPub);
        $pdo->prepare("DELETE FROM directorio_publicacion_comentario WHERE id_publicacion IN ({$ph})")->execute($idsPub);
        $pdo->prepare("DELETE FROM directorio_publicacion_compartido WHERE id_publicacion IN ({$ph})")->execute($idsPub);
        $pdo->prepare('DELETE FROM directorio_publicacion WHERE id_afiliado = ?')->execute([$idAfiliado]);
    }

    if ($pdo->query("SHOW TABLES LIKE 'oferta_trabajo_visita_historial'")->fetch()) {
        $stOt = $pdo->prepare(
            'SELECT id_oferta FROM oferta_trabajo WHERE id_afiliado = ?'
        );
        $stOt->execute([$idAfiliado]);
        $ofertaIds = $stOt->fetchAll(PDO::FETCH_COLUMN);
        if ($ofertaIds !== []) {
            $phOt = implode(',', array_fill(0, count($ofertaIds), '?'));
            $pdo->prepare("DELETE FROM oferta_trabajo_visita_historial WHERE id_oferta IN ({$phOt})")->execute($ofertaIds);
        }
        $pdo->prepare('DELETE FROM oferta_trabajo WHERE id_afiliado = ?')->execute([$idAfiliado]);
    }

    $pdo->prepare('DELETE FROM directorio_afiliado_valoracion WHERE id_afiliado = ?')->execute([$idAfiliado]);
    $pdo->prepare('DELETE FROM directorio_afiliado_favorito WHERE id_afiliado = ?')->execute([$idAfiliado]);
    $pdo->prepare('DELETE FROM directorio_afiliado_visita_historial WHERE id_afiliado = ?')->execute([$idAfiliado]);

    if ($pdo->query("SHOW TABLES LIKE 'directorio_afiliado_catalogo_visita_historial'")->fetch()) {
        $pdo->prepare('DELETE FROM directorio_afiliado_catalogo_visita_historial WHERE id_afiliado = ?')->execute([$idAfiliado]);
    }

    $itemIds = [];
    if ($pdo->query("SHOW TABLES LIKE 'directorio_afiliado_catalogo_item'")->fetch()) {
        $stItems = $pdo->prepare('SELECT id_item FROM directorio_afiliado_catalogo_item WHERE id_afiliado = ?');
        $stItems->execute([$idAfiliado]);
        $itemIds = $stItems->fetchAll(PDO::FETCH_COLUMN);
        if ($itemIds !== []) {
            $phItem = implode(',', array_fill(0, count($itemIds), '?'));
            if ($pdo->query("SHOW TABLES LIKE 'directorio_afiliado_catalogo_atributo'")->fetch()) {
                $pdo->prepare("DELETE FROM directorio_afiliado_catalogo_atributo WHERE id_item IN ({$phItem})")->execute($itemIds);
            }
            if ($pdo->query("SHOW TABLES LIKE 'directorio_afiliado_catalogo_imagen'")->fetch()) {
                $pdo->prepare("DELETE FROM directorio_afiliado_catalogo_imagen WHERE id_item IN ({$phItem})")->execute($itemIds);
            }
            $pdo->prepare("DELETE FROM directorio_afiliado_catalogo_item WHERE id_afiliado = ?")->execute([$idAfiliado]);
        }
        if ($pdo->query("SHOW TABLES LIKE 'directorio_afiliado_catalogo_categoria'")->fetch()) {
            $pdo->prepare('DELETE FROM directorio_afiliado_catalogo_categoria WHERE id_afiliado = ?')->execute([$idAfiliado]);
        }
        if ($pdo->query("SHOW TABLES LIKE 'directorio_afiliado_catalogo_config'")->fetch()) {
            $pdo->prepare('DELETE FROM directorio_afiliado_catalogo_config WHERE id_afiliado = ?')->execute([$idAfiliado]);
        }
    }

    $pdo->prepare('DELETE FROM directorio_afiliado_horarios WHERE id_afiliado = ?')->execute([$idAfiliado]);
    $pdo->prepare('DELETE FROM directorio_afiliado_galeria WHERE id_afiliado = ?')->execute([$idAfiliado]);
}
