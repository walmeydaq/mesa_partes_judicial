<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/legajo_helper.php';

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';
$idAdmin = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);

try {
    if ($action === 'listar') {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? 15));
        $q = trim((string) ($_GET['q'] ?? ''));
        $tipo = strtoupper(trim((string) ($_GET['tipo'] ?? '')));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'fecha_ing');
        $dir = strtoupper((string) ($_GET['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $sorts = ['numero' => 'l.numero', 'id' => 'l.id', 'tipo' => 'l.tipo', 'anio' => 'l.anio', 'estado_id' => 'l.estado_id', 'fecha_ing' => 'l.fecha_ing'];
        $order = $sorts[$sort] ?? 'l.fecha_ing';
        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = 'l.numero LIKE ?';
            $params[] = '%' . $q . '%';
        }
        if (in_array($tipo, ['LG', 'LF'], true)) {
            $where[] = 'l.tipo = ?';
            $params[] = $tipo;
        }
        if (preg_match('/^\d{2}$/', $estado)) {
            $where[] = 'l.estado_id = ?';
            $params[] = $estado;
        }
        $sqlWhere = implode(' AND ', $where);
        $stCount = $pdo->prepare("SELECT COUNT(*) FROM legajo l WHERE {$sqlWhere}");
        $stCount->execute($params);
        $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
        $st = $pdo->prepare(
            "SELECT CAST(l.id AS CHAR) AS id, l.numero, l.tipo, l.anio, l.estado_id, e.descripcion AS estado,
                    l.fecha_ing, u.nombres AS usuario
             FROM legajo l
             INNER JOIN estado_tramite e ON e.id = l.estado_id
             LEFT JOIN usuario u ON u.id_usuario = l.id_usuario
             WHERE {$sqlWhere}
             ORDER BY {$order} {$dir}
             LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute($params);
        $rows = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $row['id'] = legajo_id_txt($row['id']);
            $rows[] = $row;
        }
        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'cambiar_estado') {
        legajo_cambiar_estado(
            $pdo,
            (string) ($_POST['id'] ?? ''),
            $idAdmin,
            (string) ($_POST['estado_id'] ?? ''),
            (string) ($_POST['motivo'] ?? '')
        );
        echo json_encode(['ok' => true, 'msg' => 'Estado actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e);
}
