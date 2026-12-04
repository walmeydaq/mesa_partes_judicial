<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';

admin_api_bootstrap(['auth' => 'admin']);



$usuarioSesion = $_SESSION['usuario'] ?? null;

if (!$usuarioSesion || (string) ($usuarioSesion['rol'] ?? '') !== 'admin') {

    http_response_code(403);

    echo json_encode(['ok' => false, 'msg' => 'Acceso solo para administradores.']);

    exit;

}



require_once __DIR__ . '/../../../../includes/credito_helper.php';

require_once __DIR__ . '/../../../includes/pagination_helper.php';



$idAdmin = (int) ($usuarioSesion['id'] ?? $usuarioSesion['id_usuario'] ?? 0);

$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'list');



function dev_url_publica(?string $ruta): string

{

    $ruta = trim((string) $ruta);

    if ($ruta === '') return '';

    if (preg_match('#^https?://#i', $ruta)) return $ruta;

    return '/' . ltrim(str_replace('\\', '/', $ruta), '/');

}



try {

    if ($action === 'list') {

        $tab = (string) ($_GET['tab'] ?? 'pendiente');

        $estadosValidos = ['pendiente', 'aprobada', 'recogida', 'acreditada', 'rechazada'];

        if (!in_array($tab, $estadosValidos, true)) {

            $tab = 'pendiente';

        }

        $pageReq = max(1, (int) ($_GET['page'] ?? 1));

        $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);

        $q = trim((string) ($_GET['q'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_solicitud');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'id_devolucion' => 'd.id_devolucion',
            'id_pedido' => 'd.id_pedido',
            'fecha_solicitud' => 'd.fecha_solicitud',
            'monto_credito' => 'd.monto_credito',
            'usuario_nombre' => 'usuario_nombre',
            'producto_nombre' => 'producto_nombre',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_solicitud';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'DESC';
        }
        $orderSql = $allowedSorts[$sortCol] . ' ' . $sortDir;

        $searchSql = '';
        $searchParams = [':estado' => $tab];
        if ($q !== '') {
            $searchSql = ' AND (d.id_devolucion = :qid OR d.id_pedido = :qpid OR u.email LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q OR pr.nombre LIKE :q) ';
            $searchParams[':q'] = '%' . $q . '%';
            $searchParams[':qid'] = ctype_digit($q) ? (int) $q : 0;
            $searchParams[':qpid'] = ctype_digit($q) ? (int) $q : 0;
        }

        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM pedido_devolucion d
            INNER JOIN usuario u ON u.id_usuario = d.id_usuario
            LEFT JOIN pedido_detalle pd ON pd.id_pedido_det = d.id_pedido_det
            LEFT JOIN producto pr ON pr.id_producto = pd.id_producto
            WHERE d.estado = :estado' . $searchSql);
        foreach ($searchParams as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();

        $total = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $total);



        $sql = "SELECT d.*, CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS usuario_nombre, u.email,

                       pr.nombre AS producto_nombre

                FROM pedido_devolucion d

                INNER JOIN usuario u ON u.id_usuario = d.id_usuario

                LEFT JOIN pedido_detalle pd ON pd.id_pedido_det = d.id_pedido_det

                LEFT JOIN producto pr ON pr.id_producto = pd.id_producto

                WHERE d.estado = :estado $searchSql

                ORDER BY $orderSql

                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);

        foreach ($searchParams as $k => $v) {
            $stmt->bindValue($k, $v);
        }

        $stmt->bindValue(':limit', $meta['per_page'], PDO::PARAM_INT);

        $stmt->bindValue(':offset', $meta['offset'], PDO::PARAM_INT);

        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {

            if (!empty($row['evidencia_url'])) {

                $row['evidencia_url'] = dev_url_publica((string) $row['evidencia_url']);

            }

            $row['estado_label'] = credito_devolucion_estado_label((string) $row['estado']);

            $row['tipo_label'] = $row['tipo'] === 'sin_stock_asociado' ? 'Sin stock (asociado)' : 'Cliente';

        }

        unset($row);



        $conteos = [];
        foreach ($estadosValidos as $e) {
            $stmtCnt = $pdo->prepare('SELECT COUNT(*) FROM pedido_devolucion WHERE estado = :estado');
            $stmtCnt->execute([':estado' => $e]);
            $conteos[$e] = (int) $stmtCnt->fetchColumn();
        }



        echo json_encode([

            'ok' => true,

            'data' => $rows,

            'conteos' => $conteos,

            'page' => $meta['page'],

            'per_page' => $meta['per_page'],

            'total_items' => $meta['total_items'],

            'total_pages' => $meta['total_pages'],

        ], JSON_UNESCAPED_UNICODE);

        exit;

    }



    if (in_array($action, ['aprobar', 'recogida', 'acreditar', 'rechazar'], true)) {

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {

            throw new RuntimeException('Método no permitido.');

        }

        $tokenPost = (string) ($_POST['csrf_token'] ?? '');

        $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');

        if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {

            throw new RuntimeException('CSRF inválido.');

        }

        $idDev = (int) ($_POST['id_devolucion'] ?? 0);

        if ($idDev <= 0) {

            throw new RuntimeException('ID inválido.');

        }



        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM pedido_devolucion WHERE id_devolucion = ? LIMIT 1 FOR UPDATE');

        $stmt->execute([$idDev]);

        $dev = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$dev) {

            throw new RuntimeException('Devolución no encontrada.');

        }



        if ($action === 'rechazar') {

            $motivo = trim((string) ($_POST['motivo'] ?? ''));

            if ($motivo === '') {

                throw new RuntimeException('Indica el motivo del rechazo.');

            }

            if (in_array($dev['estado'], ['acreditada', 'rechazada'], true)) {

                throw new RuntimeException('Estado no válido para rechazar.');

            }

            $pdo->prepare(

                "UPDATE pedido_devolucion SET estado='rechazada', motivo_rechazo=?, id_admin=?, fecha_aprobacion=NOW() WHERE id_devolucion=?"

            )->execute([mb_substr($motivo, 0, 255), $idAdmin, $idDev]);

            $pdo->commit();

            echo json_encode(['ok' => true, 'msg' => 'Devolución rechazada.'], JSON_UNESCAPED_UNICODE);

            exit;

        }



        if ($action === 'aprobar') {

            if ($dev['estado'] !== 'pendiente') {

                throw new RuntimeException('Solo pendientes pueden aprobarse.');

            }

            $pdo->prepare(

                "UPDATE pedido_devolucion SET estado='aprobada', id_admin=?, fecha_aprobacion=NOW() WHERE id_devolucion=?"

            )->execute([$idAdmin, $idDev]);

            $pdo->commit();

            echo json_encode(['ok' => true, 'msg' => 'Devolución aprobada.'], JSON_UNESCAPED_UNICODE);

            exit;

        }



        if ($action === 'recogida') {

            if ($dev['tipo'] !== 'devolucion_cliente') {

                throw new RuntimeException('Solo aplica a devoluciones de cliente.');

            }

            if ($dev['estado'] !== 'aprobada') {

                throw new RuntimeException('Debe estar aprobada.');

            }

            $pdo->prepare(

                "UPDATE pedido_devolucion SET estado='recogida', id_admin=?, fecha_recogida=NOW() WHERE id_devolucion=?"

            )->execute([$idAdmin, $idDev]);

            $pdo->commit();

            echo json_encode(['ok' => true, 'msg' => 'Producto marcado como recogido.'], JSON_UNESCAPED_UNICODE);

            exit;

        }



        if ($action === 'acreditar') {

            $res = credito_acreditar_devolucion_aprobada($pdo, $idDev, $idAdmin);

            if (!$res['ok']) {

                throw new RuntimeException($res['mensaje']);

            }

            $pdo->commit();

            echo json_encode(['ok' => true, 'msg' => $res['mensaje']], JSON_UNESCAPED_UNICODE);

            exit;

        }

    }



    throw new RuntimeException('Acción no reconocida.');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }

    http_response_code(400);

    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);

}

