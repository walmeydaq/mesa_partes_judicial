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

function credito_rec_url_publica(?string $ruta): string
{
    $ruta = trim((string) $ruta);
    if ($ruta === '') return '';
    if (preg_match('#^https?://#i', $ruta)) return $ruta;
    return '/' . ltrim(str_replace('\\', '/', $ruta), '/');
}

try {
    if ($action === 'list') {
        $tab = (string) ($_GET['tab'] ?? 'en_revision');
        $where = match ($tab) {
            'pagadas' => "r.pago_estado = 'pagado'",
            'rechazadas' => "r.pago_estado = 'rechazado'",
            default => "r.pago_estado = 'en_revision'",
        };
        $pageReq = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $q = trim((string) ($_GET['q'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_solicitud');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'id_recarga' => 'r.id_recarga',
            'fecha_solicitud' => 'r.fecha_solicitud',
            'monto' => 'r.monto',
            'usuario_nombre' => 'usuario_nombre',
            'pago_metodo' => 'r.pago_metodo',
            'pago_estado' => 'r.pago_estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_solicitud';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'DESC';
        }
        $orderSql = $allowedSorts[$sortCol] . ' ' . $sortDir;

        $searchSql = '';
        $searchParams = [];
        if ($q !== '') {
            $searchSql = ' AND (r.id_recarga = :qid OR u.email LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q) ';
            $searchParams[':q'] = '%' . $q . '%';
            $searchParams[':qid'] = ctype_digit($q) ? (int) $q : 0;
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM credito_recarga r INNER JOIN usuario u ON u.id_usuario = r.id_usuario WHERE $where $searchSql");
        foreach ($searchParams as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $total = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $total);

        $sql = "SELECT r.*, CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS usuario_nombre, u.email
                FROM credito_recarga r
                INNER JOIN usuario u ON u.id_usuario = r.id_usuario
                WHERE $where $searchSql
                ORDER BY $orderSql
                LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $meta['per_page'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $meta['offset'], PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            if (!empty($row['voucher_url'])) {
                $row['voucher_url'] = credito_rec_url_publica((string) $row['voucher_url']);
            }
        }
        unset($row);

        $conteos = [];
        foreach (['en_revision', 'pagadas', 'rechazadas'] as $t) {
            $w = match ($t) {
                'pagadas' => "pago_estado = 'pagado'",
                'rechazadas' => "pago_estado = 'rechazado'",
                default => "pago_estado = 'en_revision'",
            };
            $conteos[$t] = (int) $pdo->query("SELECT COUNT(*) FROM credito_recarga WHERE $w")->fetchColumn();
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

    if ($action === 'aprobar' || $action === 'rechazar') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new RuntimeException('Método no permitido.');
        }
        $tokenPost = (string) ($_POST['csrf_token'] ?? '');
        $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
        if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
            throw new RuntimeException('CSRF inválido.');
        }
        $idRecarga = (int) ($_POST['id_recarga'] ?? 0);
        if ($idRecarga <= 0) {
            throw new RuntimeException('ID inválido.');
        }
        $pdo->beginTransaction();
        if ($action === 'aprobar') {
            $res = credito_aprobar_recarga($pdo, $idRecarga, $idAdmin);
        } else {
            $motivo = trim((string) ($_POST['motivo'] ?? ''));
            if ($motivo === '') {
                throw new RuntimeException('Indica el motivo del rechazo.');
            }
            $res = credito_rechazar_recarga($pdo, $idRecarga, $idAdmin, $motivo);
        }
        if (!$res['ok']) {
            throw new RuntimeException($res['mensaje']);
        }
        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => $res['mensaje']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new RuntimeException('Acción no reconocida.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
