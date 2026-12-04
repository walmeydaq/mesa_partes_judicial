<?php

declare(strict_types=1);



/**

 * Favoritos de producto persistidos por usuario (tabla usuario_favorito).

 */



const FAVORITOS_MAX = 100;



function favoritos_id_usuario_sesion(): int

{

    return (int) ($_SESSION['usuario']['id'] ?? 0);

}



function favoritos_contar(PDO $pdo, int $idUsuario): int

{

    if ($idUsuario <= 0) {

        return 0;

    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuario_favorito WHERE id_usuario = :uid');

    $stmt->execute([':uid' => $idUsuario]);

    return (int) $stmt->fetchColumn();

}



function favoritos_limite_alcanzado(PDO $pdo, int $idUsuario, int $max = FAVORITOS_MAX): bool

{

    return favoritos_contar($pdo, $idUsuario) >= max(1, $max);

}



/** Migra favoritos antiguos guardados solo en $_SESSION['favoritos']. */

function favoritos_migrar_sesion_a_bd(PDO $pdo, int $idUsuario): void

{

    if ($idUsuario <= 0 || empty($_SESSION['favoritos']) || !is_array($_SESSION['favoritos'])) {

        return;

    }



    $stmt = $pdo->prepare(

        'INSERT IGNORE INTO usuario_favorito (id_usuario, id_producto) VALUES (:uid, :pid)'

    );



    foreach ($_SESSION['favoritos'] as $rawId) {

        if (favoritos_limite_alcanzado($pdo, $idUsuario)) {

            break;

        }

        $idProducto = (int) $rawId;

        if ($idProducto <= 0) {

            continue;

        }

        $stmt->execute([':uid' => $idUsuario, ':pid' => $idProducto]);

    }



    unset($_SESSION['favoritos']);

}



/**

 * @return list<int>

 */

function favoritos_listar_ids(PDO $pdo, int $idUsuario): array

{

    if ($idUsuario <= 0) {

        return [];

    }



    favoritos_migrar_sesion_a_bd($pdo, $idUsuario);



    $stmt = $pdo->prepare(

        'SELECT id_producto FROM usuario_favorito WHERE id_usuario = :uid ORDER BY fecha_creado DESC'

    );

    $stmt->execute([':uid' => $idUsuario]);



    return array_values(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)));

}



function favoritos_es_favorito(PDO $pdo, int $idUsuario, int $idProducto): bool

{

    if ($idUsuario <= 0 || $idProducto <= 0) {

        return false;

    }



    favoritos_migrar_sesion_a_bd($pdo, $idUsuario);



    $stmt = $pdo->prepare(

        'SELECT 1 FROM usuario_favorito WHERE id_usuario = :uid AND id_producto = :pid LIMIT 1'

    );

    $stmt->execute([':uid' => $idUsuario, ':pid' => $idProducto]);



    return (bool) $stmt->fetchColumn();

}



/**

 * @return array{ok: bool, favorito: bool, ids: list<int>, msg?: string}

 */

function favoritos_toggle(PDO $pdo, int $idUsuario, int $idProducto): array

{

    if ($idUsuario <= 0 || $idProducto <= 0) {

        return ['ok' => false, 'favorito' => false, 'ids' => [], 'msg' => 'Datos inválidos.'];

    }



    favoritos_migrar_sesion_a_bd($pdo, $idUsuario);



    $stmtCheck = $pdo->prepare(

        'SELECT 1 FROM usuario_favorito WHERE id_usuario = :uid AND id_producto = :pid LIMIT 1'

    );

    $stmtCheck->execute([':uid' => $idUsuario, ':pid' => $idProducto]);



    if ($stmtCheck->fetchColumn()) {

        $del = $pdo->prepare(

            'DELETE FROM usuario_favorito WHERE id_usuario = :uid AND id_producto = :pid'

        );

        $del->execute([':uid' => $idUsuario, ':pid' => $idProducto]);

        $favorito = false;

    } else {

        if (favoritos_limite_alcanzado($pdo, $idUsuario)) {

            return [

                'ok' => false,

                'favorito' => false,

                'ids' => favoritos_listar_ids($pdo, $idUsuario),

                'msg' => 'Has alcanzado el límite de ' . FAVORITOS_MAX . ' favoritos. Quita alguno para agregar otro.',

            ];

        }

        $ins = $pdo->prepare(

            'INSERT INTO usuario_favorito (id_usuario, id_producto) VALUES (:uid, :pid)'

        );

        $ins->execute([':uid' => $idUsuario, ':pid' => $idProducto]);

        $favorito = true;

    }



    return [

        'ok' => true,

        'favorito' => $favorito,

        'ids' => favoritos_listar_ids($pdo, $idUsuario),

    ];

}


