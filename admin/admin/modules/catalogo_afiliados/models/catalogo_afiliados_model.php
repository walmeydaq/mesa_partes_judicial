<?php

declare(strict_types=1);



require_once __DIR__ . '/../../../includes/api_bootstrap.php';

admin_api_bootstrap(['auth' => 'admin', 'csrf' => false]);



require_once __DIR__ . '/../../../includes/pagination_helper.php';

require_once __DIR__ . '/../../../../includes/directorio_plan_helper.php';

require_once __DIR__ . '/../../../../includes/directorio_catalogo_helper.php';



$pdo = $GLOBALS['pdo'];

date_default_timezone_set('America/Lima');



$action = $_GET['action'] ?? 'listar';



try {

    if ($action === 'listar') {

        $page = max(1, (int) ($_GET['page'] ?? 1));

        $per = max(1, min(50, (int) ($_GET['per_page'] ?? 15)));

        $q = trim((string) ($_GET['q'] ?? ''));

        $activo = trim((string) ($_GET['catalogo_activo'] ?? ''));



        $where = ["a.estado = 'activo'"];

        $params = [];

        if ($q !== '') {

            $where[] = '(a.nombre_comercial LIKE :q OR a.slug LIKE :q2)';

            $params[':q'] = '%' . $q . '%';

            $params[':q2'] = '%' . $q . '%';

        }

        if ($activo === '1' || $activo === '0') {

            $where[] = 'COALESCE(c.catalogo_activo, 0) = :activo';

            $params[':activo'] = (int) $activo;

        }



        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $from = ' FROM directorio_afiliados a

            LEFT JOIN directorio_rubro r ON r.id_rubro = a.id_rubro

            LEFT JOIN directorio_plan p ON p.id_plan = a.id_plan

            LEFT JOIN directorio_afiliado_catalogo_config c ON c.id_afiliado = a.id_afiliado ';



        $countSt = $pdo->prepare('SELECT COUNT(*) ' . $from . $whereSql);

        $countSt->execute($params);

        $meta = admin_pagination_meta($page, $per, (int) $countSt->fetchColumn());

        $sortCol = (string) ($_GET['sort'] ?? 'nombre_comercial');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'nombre_comercial' => 'a.nombre_comercial',
            'rubro_nombre' => 'r.nombre',
            'items_activos' => 'items_activos',
            'catalogo_visitas' => 'catalogo_visitas',
            'catalogo_activo' => 'catalogo_activo',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'nombre_comercial';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'DESC') ? 'DESC' : 'ASC';

        $sql = 'SELECT a.id_afiliado, a.nombre_comercial, a.slug, r.nombre AS rubro_nombre,

                p.slug AS plan_slug, p.caracteristicas_json,

                COALESCE(c.catalogo_activo, 0) AS catalogo_activo,

                COALESCE(c.visitas, 0) AS catalogo_visitas,

                (SELECT COUNT(*) FROM directorio_afiliado_catalogo_item i

                 WHERE i.id_afiliado = a.id_afiliado AND i.estado = \'activo\') AS items_activos '

            . $from . $whereSql

            . ' ORDER BY ' . $orderColSql . ' ' . $sortDir . ' LIMIT :lim OFFSET :off';



        $st = $pdo->prepare($sql);

        foreach ($params as $k => $v) {

            $st->bindValue($k, $v);

        }

        $st->bindValue(':lim', $meta['per_page'], PDO::PARAM_INT);

        $st->bindValue(':off', $meta['offset'], PDO::PARAM_INT);

        $st->execute();



        $rows = [];

        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {

            $feats = directorio_plan_caracteristicas($row);

            $rows[] = [

                'id_afiliado' => (int) $row['id_afiliado'],

                'nombre_comercial' => (string) $row['nombre_comercial'],

                'slug' => (string) $row['slug'],

                'rubro_nombre' => (string) ($row['rubro_nombre'] ?? ''),

                'plan_catalogo' => !empty($feats['catalogo']),

                'catalogo_activo' => (int) ($row['catalogo_activo'] ?? 0),

                'catalogo_visitas' => (int) ($row['catalogo_visitas'] ?? 0),

                'items_activos' => (int) ($row['items_activos'] ?? 0),

                'catalogo_url' => directorio_catalogo_url((string) $row['slug']),

            ];

        }



        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);

        exit;

    }



    throw new RuntimeException('Acción no válida');

} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);

}

