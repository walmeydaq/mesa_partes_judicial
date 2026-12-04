<?php
declare(strict_types=1);

/**
 * Nacimiento / residencia en Chincha + distrito (perfil usuario).
 */

/** @return list<array{id_distrito:int|string,nombre:string}> */
function usuario_chincha_distritos_listar(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT id_distrito, nombre FROM distritos
         WHERE id_provincia = (SELECT id_provincia FROM distritos WHERE id_distrito = 1 LIMIT 1)
         ORDER BY nombre ASC"
    );
    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
}

/**
 * Valida POST de naciste_chincha / vives_chincha / id_distrito.
 *
 * @return array{ok:bool,msg?:string,naciste?:int,vives?:int,id_distrito?:int|null}
 */
function usuario_chincha_parse_ubicacion_post(PDO $pdo, array $src): array
{
    $nacRaw = strtolower(trim((string) ($src['naciste_chincha'] ?? '')));
    $vivRaw = strtolower(trim((string) ($src['vives_chincha'] ?? '')));

    $map = ['1' => 1, 'si' => 1, 'sí' => 1, '0' => 0, 'no' => 0];
    if (!isset($map[$nacRaw])) {
        return ['ok' => false, 'msg' => 'Indica si naciste en Chincha.'];
    }
    if (!isset($map[$vivRaw])) {
        return ['ok' => false, 'msg' => 'Indica si vives actualmente en Chincha.'];
    }

    $naciste = $map[$nacRaw];
    $vives = $map[$vivRaw];
    $idDistrito = null;

    if ($vives === 1) {
        $idDistrito = (int) ($src['id_distrito'] ?? 0);
        if ($idDistrito <= 0) {
            return ['ok' => false, 'msg' => 'Selecciona el distrito donde vives.'];
        }
        $chk = $pdo->prepare(
            "SELECT 1 FROM distritos
             WHERE id_distrito = :id
               AND id_provincia = (SELECT id_provincia FROM distritos WHERE id_distrito = 1 LIMIT 1)
             LIMIT 1"
        );
        $chk->execute([':id' => $idDistrito]);
        if (!$chk->fetchColumn()) {
            return ['ok' => false, 'msg' => 'Distrito no válido.'];
        }
    }

    return [
        'ok' => true,
        'naciste' => $naciste,
        'vives' => $vives,
        'id_distrito' => $idDistrito,
    ];
}

function usuario_chincha_si_no_label(?int $flag): string
{
    if ($flag === 1) {
        return 'Sí';
    }
    if ($flag === 0) {
        return 'No';
    }
    return '';
}
