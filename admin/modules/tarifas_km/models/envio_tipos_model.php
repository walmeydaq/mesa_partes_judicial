<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../includes/pagination_helper.php';


$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

/**
 * Cuenta referencias del tipo de envío en tablas críticas.
 */
function envio_tipos_conteo_uso(PDO $pdo, int $id): array {
    $tablas = [
        'tarifas'   => 'SELECT COUNT(*) FROM tarifas_kilometraje WHERE id_envio_tipo = ?',
        'asociados' => 'SELECT COUNT(*) FROM asociados_envios WHERE id_envio_tipo = ?',
        'pedidos'   => 'SELECT COUNT(*) FROM pedido WHERE id_envio_tipo = ?',
    ];
    $out = [];
    foreach ($tablas as $clave => $sql) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $out[$clave] = (int) $stmt->fetchColumn();
    }
    return $out;
}

try {
    if ($action === 'list') {
        $sortCol = $_GET['sort'] ?? 'minutos_envio';
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_envio_tipo'     => 'id_envio_tipo',
            'nombre'            => 'nombre',
            'minutos_envio'     => 'minutos_envio',
            'descripcion_envio' => 'descripcion_envio',
            'inmediato'         => 'inmediato',
            'estado'            => 'estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'minutos_envio';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'DESC') ? 'DESC' : 'ASC';

        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $where = [];
        $params = [];
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(nombre LIKE ? OR descripcion_envio LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'estado = ?';
            $params[] = $estadoFiltro;
        }
        $inmediatoFiltro = trim((string) ($_GET['inmediato'] ?? ''));
        if ($inmediatoFiltro === '0' || $inmediatoFiltro === '1') {
            $where[] = 'inmediato = ?';
            $params[] = (int) $inmediatoFiltro;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM envio_tipos' . $whereSql);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT id_envio_tipo, nombre, minutos_envio, descripcion_envio,
                       inmediato, estado
                  FROM envio_tipos
                  $whereSql
                 ORDER BY $orderColSql $sortDir, id_envio_tipo ASC
                 LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'ok' => true,
            'tipos' => $rows,
            'data' => $rows,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    if ($action === 'get') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }
        $stmt = $pdo->prepare(
            "SELECT id_envio_tipo, nombre, minutos_envio, descripcion_envio,
                    inmediato, estado
               FROM envio_tipos
              WHERE id_envio_tipo = ?
              LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['ok' => false, 'msg' => 'Tipo de envío no encontrado']);
            exit;
        }
        echo json_encode(['ok' => true, 'tipo' => $row]);
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id_envio_tipo'] ?? 0);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $minutos = (int) ($_POST['minutos_envio'] ?? 0);
        $descripcion = trim((string) ($_POST['descripcion_envio'] ?? ''));
        $inmediato = (int) ($_POST['inmediato'] ?? 0) === 1 ? 1 : 0;
        $estado = in_array(($_POST['estado'] ?? 'activo'), ['activo', 'inactivo'], true)
            ? $_POST['estado'] : 'activo';

        if ($nombre === '' || mb_strlen($nombre) > 50) {
            echo json_encode(['ok' => false, 'msg' => 'El nombre es obligatorio (máx. 50 caracteres)']);
            exit;
        }
        if ($minutos < 0) {
            echo json_encode(['ok' => false, 'msg' => 'Los minutos de envío no pueden ser negativos']);
            exit;
        }

        $stmtDup = $pdo->prepare(
            "SELECT id_envio_tipo FROM envio_tipos
              WHERE LOWER(nombre) = LOWER(?)
                AND id_envio_tipo <> ?
              LIMIT 1"
        );
        $stmtDup->execute([$nombre, $id]);
        if ($stmtDup->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'Ya existe un tipo de envío con ese nombre']);
            exit;
        }

        if ($id > 0) {
            $stmtEx = $pdo->prepare('SELECT 1 FROM envio_tipos WHERE id_envio_tipo = ? LIMIT 1');
            $stmtEx->execute([$id]);
            if (!$stmtEx->fetchColumn()) {
                echo json_encode(['ok' => false, 'msg' => 'El registro no existe']);
                exit;
            }

            $sql = "UPDATE envio_tipos
                       SET nombre = ?, minutos_envio = ?, descripcion_envio = ?,
                           inmediato = ?, estado = ?
                     WHERE id_envio_tipo = ?";
            $pdo->prepare($sql)->execute([
                $nombre,
                $minutos,
                $descripcion !== '' ? $descripcion : null,
                $inmediato,
                $estado,
                $id,
            ]);
            echo json_encode(['ok' => true, 'msg' => 'Tipo de envío actualizado']);
            exit;
        }

        $sql = "INSERT INTO envio_tipos
                    (nombre, minutos_envio, descripcion_envio, inmediato, estado)
                VALUES (?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([
            $nombre,
            $minutos,
            $descripcion !== '' ? $descripcion : null,
            $inmediato,
            $estado,
        ]);
        echo json_encode(['ok' => true, 'msg' => 'Tipo de envío registrado']);
        exit;
    }

    if ($action === 'cambiar_estado') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }

        $id = (int) ($_POST['id_envio_tipo'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');

        if ($id <= 0 || !in_array($estado, ['activo', 'inactivo'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Parámetros inválidos']);
            exit;
        }

        $stmtEx = $pdo->prepare('SELECT nombre FROM envio_tipos WHERE id_envio_tipo = ? LIMIT 1');
        $stmtEx->execute([$id]);
        $row = $stmtEx->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['ok' => false, 'msg' => 'Tipo de envío no encontrado']);
            exit;
        }

        $pdo->prepare('UPDATE envio_tipos SET estado = ? WHERE id_envio_tipo = ?')
            ->execute([$estado, $id]);

        echo json_encode([
            'ok' => true,
            'msg' => sprintf('Tipo "%s" actualizado a %s', $row['nombre'], $estado),
            'estado' => $estado,
        ]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id_envio_tipo'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }

        $stmtEx = $pdo->prepare('SELECT 1 FROM envio_tipos WHERE id_envio_tipo = ? LIMIT 1');
        $stmtEx->execute([$id]);
        if (!$stmtEx->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'El registro no existe']);
            exit;
        }

        $uso = envio_tipos_conteo_uso($pdo, $id);
        $total = array_sum($uso);
        if ($total > 0) {
            echo json_encode([
                'ok' => false,
                'msg' => 'No se puede eliminar: está en uso (tarifas, asociados o pedidos). Puede marcarlo como inactivo.',
            ]);
            exit;
        }

        $pdo->prepare('DELETE FROM envio_tipos WHERE id_envio_tipo = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Tipo de envío eliminado']);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
} catch (Throwable $e) {
    security_json_error($e);
}
