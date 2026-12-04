<?php
declare(strict_types=1);

/**
 * FOREIGN KEY — módulo portal (idempotente).
 * Ejecutar después de tipos, índices y cleanup.
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function db_fk_exists(PDO $pdo, string $table, string $constraint): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.table_constraints
         WHERE table_schema = DATABASE()
           AND table_name = ?
           AND constraint_name = ?
           AND constraint_type = 'FOREIGN KEY'"
    );
    $st->execute([$table, $constraint]);
    return (int) $st->fetchColumn() > 0;
}

function db_fk_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function db_fk_add(PDO $pdo, string $table, string $constraint, string $sql): array
{
    if (!db_fk_table_exists($pdo, $table)) {
        return ['constraint' => $constraint, 'status' => 'skip_table'];
    }
    if (db_fk_exists($pdo, $table, $constraint)) {
        return ['constraint' => $constraint, 'status' => 'exists'];
    }
    try {
        $pdo->exec($sql);
        return ['constraint' => $constraint, 'status' => 'added'];
    } catch (Throwable $e) {
        error_log("db_fk_add {$constraint}: " . $e->getMessage());
        return ['constraint' => $constraint, 'status' => 'error', 'msg' => $e->getMessage()];
    }
}

/** @var list<array{table:string,constraint:string,sql:string}> */
$constraints = [
    [
        'table' => 'directorio_afiliado_horarios',
        'constraint' => 'fk_dah_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_horarios`
            ADD CONSTRAINT `fk_dah_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_galeria',
        'constraint' => 'fk_dag_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_galeria`
            ADD CONSTRAINT `fk_dag_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_valoracion',
        'constraint' => 'fk_dav_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_valoracion`
            ADD CONSTRAINT `fk_dav_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_valoracion',
        'constraint' => 'fk_dav_usuario',
        'sql' => 'ALTER TABLE `directorio_afiliado_valoracion`
            ADD CONSTRAINT `fk_dav_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_favorito',
        'constraint' => 'fk_daf_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_favorito`
            ADD CONSTRAINT `fk_daf_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_favorito',
        'constraint' => 'fk_daf_usuario',
        'sql' => 'ALTER TABLE `directorio_afiliado_favorito`
            ADD CONSTRAINT `fk_daf_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_visita_historial',
        'constraint' => 'fk_avh_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_visita_historial`
            ADD CONSTRAINT `fk_avh_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_visita_historial',
        'constraint' => 'fk_avh_usuario',
        'sql' => 'ALTER TABLE `directorio_afiliado_visita_historial`
            ADD CONSTRAINT `fk_avh_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliados',
        'constraint' => 'fk_da_rubro',
        'sql' => 'ALTER TABLE `directorio_afiliados`
            ADD CONSTRAINT `fk_da_rubro`
            FOREIGN KEY (`id_rubro`) REFERENCES `directorio_rubro`(`id_rubro`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliados',
        'constraint' => 'fk_da_plan',
        'sql' => 'ALTER TABLE `directorio_afiliados`
            ADD CONSTRAINT `fk_da_plan`
            FOREIGN KEY (`id_plan`) REFERENCES `directorio_plan`(`id_plan`)
            ON DELETE RESTRICT ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliados',
        'constraint' => 'fk_da_usuario',
        'sql' => 'ALTER TABLE `directorio_afiliados`
            ADD CONSTRAINT `fk_da_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliados',
        'constraint' => 'fk_da_distrito',
        'sql' => 'ALTER TABLE `directorio_afiliados`
            ADD CONSTRAINT `fk_da_distrito`
            FOREIGN KEY (`id_distrito`) REFERENCES `distritos`(`id_distrito`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_rubro',
        'constraint' => 'fk_dr_grupo',
        'sql' => 'ALTER TABLE `directorio_rubro`
            ADD CONSTRAINT `fk_dr_grupo`
            FOREIGN KEY (`id_grupo`) REFERENCES `directorio_rubro_grupo`(`id_grupo`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion',
        'constraint' => 'fk_dp_afiliado',
        'sql' => 'ALTER TABLE `directorio_publicacion`
            ADD CONSTRAINT `fk_dp_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion',
        'constraint' => 'fk_dp_punto',
        'sql' => 'ALTER TABLE `directorio_publicacion`
            ADD CONSTRAINT `fk_dp_punto`
            FOREIGN KEY (`id_punto`) REFERENCES `guia_punto`(`id_punto`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_like',
        'constraint' => 'fk_dpl_publicacion',
        'sql' => 'ALTER TABLE `directorio_publicacion_like`
            ADD CONSTRAINT `fk_dpl_publicacion`
            FOREIGN KEY (`id_publicacion`) REFERENCES `directorio_publicacion`(`id_publicacion`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_like',
        'constraint' => 'fk_dpl_usuario',
        'sql' => 'ALTER TABLE `directorio_publicacion_like`
            ADD CONSTRAINT `fk_dpl_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_comentario',
        'constraint' => 'fk_dpc_publicacion',
        'sql' => 'ALTER TABLE `directorio_publicacion_comentario`
            ADD CONSTRAINT `fk_dpc_publicacion`
            FOREIGN KEY (`id_publicacion`) REFERENCES `directorio_publicacion`(`id_publicacion`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_comentario',
        'constraint' => 'fk_dpc_usuario',
        'sql' => 'ALTER TABLE `directorio_publicacion_comentario`
            ADD CONSTRAINT `fk_dpc_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_compartido',
        'constraint' => 'fk_dps_publicacion',
        'sql' => 'ALTER TABLE `directorio_publicacion_compartido`
            ADD CONSTRAINT `fk_dps_publicacion`
            FOREIGN KEY (`id_publicacion`) REFERENCES `directorio_publicacion`(`id_publicacion`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_compartido',
        'constraint' => 'fk_dps_usuario',
        'sql' => 'ALTER TABLE `directorio_publicacion_compartido`
            ADD CONSTRAINT `fk_dps_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_reporte',
        'constraint' => 'fk_dpr_publicacion',
        'sql' => 'ALTER TABLE `directorio_publicacion_reporte`
            ADD CONSTRAINT `fk_dpr_publicacion`
            FOREIGN KEY (`id_publicacion`) REFERENCES `directorio_publicacion`(`id_publicacion`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_publicacion_reporte',
        'constraint' => 'fk_dpr_usuario',
        'sql' => 'ALTER TABLE `directorio_publicacion_reporte`
            ADD CONSTRAINT `fk_dpr_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'guia_punto',
        'constraint' => 'fk_gp_usuario',
        'sql' => 'ALTER TABLE `guia_punto`
            ADD CONSTRAINT `fk_gp_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'guia_punto_visita_historial',
        'constraint' => 'fk_gpv_punto',
        'sql' => 'ALTER TABLE `guia_punto_visita_historial`
            ADD CONSTRAINT `fk_gpv_punto`
            FOREIGN KEY (`id_punto`) REFERENCES `guia_punto`(`id_punto`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'guia_punto_visita_historial',
        'constraint' => 'fk_gpv_usuario',
        'sql' => 'ALTER TABLE `guia_punto_visita_historial`
            ADD CONSTRAINT `fk_gpv_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'evento_local',
        'constraint' => 'fk_el_categoria',
        'sql' => 'ALTER TABLE `evento_local`
            ADD CONSTRAINT `fk_el_categoria`
            FOREIGN KEY (`id_categoria`) REFERENCES `evento_local_categoria`(`id_categoria`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_catalogo_config',
        'constraint' => 'fk_catalogo_cfg_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_catalogo_config`
            ADD CONSTRAINT `fk_catalogo_cfg_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_catalogo_categoria',
        'constraint' => 'fk_cat_categoria_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_catalogo_categoria`
            ADD CONSTRAINT `fk_cat_categoria_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_catalogo_item',
        'constraint' => 'fk_cat_item_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_catalogo_item`
            ADD CONSTRAINT `fk_cat_item_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_catalogo_item',
        'constraint' => 'fk_cat_item_categoria',
        'sql' => 'ALTER TABLE `directorio_afiliado_catalogo_item`
            ADD CONSTRAINT `fk_cat_item_categoria`
            FOREIGN KEY (`id_categoria`) REFERENCES `directorio_afiliado_catalogo_categoria`(`id_categoria`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_catalogo_atributo',
        'constraint' => 'fk_cat_attr_item',
        'sql' => 'ALTER TABLE `directorio_afiliado_catalogo_atributo`
            ADD CONSTRAINT `fk_cat_attr_item`
            FOREIGN KEY (`id_item`) REFERENCES `directorio_afiliado_catalogo_item`(`id_item`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_catalogo_imagen',
        'constraint' => 'fk_cat_img_item',
        'sql' => 'ALTER TABLE `directorio_afiliado_catalogo_imagen`
            ADD CONSTRAINT `fk_cat_img_item`
            FOREIGN KEY (`id_item`) REFERENCES `directorio_afiliado_catalogo_item`(`id_item`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'directorio_afiliado_catalogo_visita_historial',
        'constraint' => 'fk_cat_vh_afiliado',
        'sql' => 'ALTER TABLE `directorio_afiliado_catalogo_visita_historial`
            ADD CONSTRAINT `fk_cat_vh_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'oferta_trabajo',
        'constraint' => 'fk_ot_afiliado',
        'sql' => 'ALTER TABLE `oferta_trabajo`
            ADD CONSTRAINT `fk_ot_afiliado`
            FOREIGN KEY (`id_afiliado`) REFERENCES `directorio_afiliados`(`id_afiliado`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
    [
        'table' => 'oferta_trabajo',
        'constraint' => 'fk_ot_categoria',
        'sql' => 'ALTER TABLE `oferta_trabajo`
            ADD CONSTRAINT `fk_ot_categoria`
            FOREIGN KEY (`id_categoria`) REFERENCES `oferta_trabajo_categoria`(`id_categoria`)
            ON DELETE SET NULL ON UPDATE CASCADE',
    ],
    [
        'table' => 'oferta_trabajo',
        'constraint' => 'fk_ot_usuario',
        'sql' => 'ALTER TABLE `oferta_trabajo`
            ADD CONSTRAINT `fk_ot_usuario`
            FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
            ON DELETE RESTRICT ON UPDATE CASCADE',
    ],
    [
        'table' => 'oferta_trabajo_visita_historial',
        'constraint' => 'fk_otv_oferta',
        'sql' => 'ALTER TABLE `oferta_trabajo_visita_historial`
            ADD CONSTRAINT `fk_otv_oferta`
            FOREIGN KEY (`id_oferta`) REFERENCES `oferta_trabajo`(`id_oferta`)
            ON DELETE CASCADE ON UPDATE CASCADE',
    ],
];

$results = [];
foreach ($constraints as $c) {
    $results[] = db_fk_add($pdo, $c['table'], $c['constraint'], $c['sql']);
}

echo json_encode([
    'ok' => true,
    'msg' => 'FK portal procesadas',
    'results' => $results,
], JSON_UNESCAPED_UNICODE);
