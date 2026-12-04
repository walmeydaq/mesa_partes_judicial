<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

$usuarioSesion = $_SESSION['usuario'] ?? null;
if (!$usuarioSesion || (string) ($usuarioSesion['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso solo para administradores.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../../../../includes/comunidad_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

$idAdmin = (int) ($usuarioSesion['id'] ?? $usuarioSesion['id_usuario'] ?? 0);
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'list');

function comunidad_admin_url_publica(?string $ruta): string
{
    $ruta = trim((string) $ruta);
    if ($ruta === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $ruta)) {
        return $ruta;
    }
    return '/' . ltrim(str_replace('\\', '/', $ruta), '/');
}

function comunidad_admin_csrf_ok(): bool
{
    $tokenPost = (string) ($_POST['csrf_token'] ?? '');
    $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
    return $tokenSession !== '' && hash_equals($tokenSession, $tokenPost);
}

/**
 * @return array<string,int>
 */
function comunidad_admin_conteos(PDO $pdo): array
{
    comunidad_procesar_plazos_pago_vencidos($pdo);
    comunidad_procesar_membresias_vencidas($pdo);

    $conteos = [];
    foreach (['en_revision', 'pagadas', 'rechazadas'] as $t) {
        $w = match ($t) {
            'pagadas' => "pago_estado = 'pagado'",
            'rechazadas' => "pago_estado = 'rechazado'",
            default => "pago_estado = 'en_revision'",
        };
        $conteos[$t] = (int) $pdo->query("SELECT COUNT(*) FROM comunidad_pago WHERE $w")->fetchColumn();
    }
    $conteos['pendientes'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM comunidad_membresia WHERE estado = 'pendiente'"
    )->fetchColumn();
    $conteos['miembros_activos'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM comunidad_membresia WHERE estado = 'activo' AND fecha_fin >= CURDATE()"
    )->fetchColumn();
    try {
        $conteos['terminados'] = (int) $pdo->query(
            'SELECT COUNT(*) FROM comunidad_membresia_historial'
        )->fetchColumn();
    } catch (Throwable $e) {
        $conteos['terminados'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM comunidad_membresia WHERE estado IN ('vencido','terminado')"
        )->fetchColumn();
    }

    return $conteos;
}

try {
    if ($action === 'list') {
        $tab = (string) ($_GET['tab'] ?? 'en_revision');
        // Alias legacy
        if ($tab === 'pagadas') {
            $tab = 'miembros';
        }

        comunidad_procesar_plazos_pago_vencidos($pdo);
        comunidad_procesar_membresias_vencidas($pdo);

        if ($tab === 'pendientes') {
            $pageReq = max(1, (int) ($_GET['page'] ?? 1));
            $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
            $q = trim((string) ($_GET['q'] ?? ''));

            $searchSql = '';
            $searchParams = [];
            if ($q !== '') {
                $searchSql = ' AND (m.id_membresia = :qid OR u.email LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q) ';
                $searchParams[':q'] = '%' . $q . '%';
                $searchParams[':qid'] = ctype_digit($q) ? (int) $q : 0;
            }

            $stmtCount = $pdo->prepare(
                "SELECT COUNT(*) FROM comunidad_membresia m
                 INNER JOIN usuario u ON u.id_usuario = m.id_usuario
                 WHERE m.estado = 'pendiente' $searchSql"
            );
            foreach ($searchParams as $k => $v) {
                $stmtCount->bindValue($k, $v);
            }
            $stmtCount->execute();
            $total = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $total);

            $sql = "SELECT m.id_membresia, m.id_usuario, m.estado AS membresia_estado, m.fecha_registro,
                           m.fecha_limite_pago, m.fecha_aviso_pago,
                           CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS usuario_nombre,
                           u.email, u.telefono, u.whatsapp
                    FROM comunidad_membresia m
                    INNER JOIN usuario u ON u.id_usuario = m.id_usuario
                    WHERE m.estado = 'pendiente' $searchSql
                    ORDER BY m.fecha_registro DESC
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
                $lim = isset($row['fecha_limite_pago']) ? (string) $row['fecha_limite_pago'] : '';
                $row['dias_restantes'] = comunidad_dias_restantes_pago($lim !== '' ? $lim : null);
            }
            unset($row);

            echo json_encode([
                'ok' => true,
                'tab' => 'pendientes',
                'data' => $rows,
                'conteos' => comunidad_admin_conteos($pdo),
                'page' => $meta['page'],
                'per_page' => $meta['per_page'],
                'total_items' => $meta['total_items'],
                'total_pages' => $meta['total_pages'],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($tab === 'miembros') {
            $pageReq = max(1, (int) ($_GET['page'] ?? 1));
            $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
            $q = trim((string) ($_GET['q'] ?? ''));
            $searchSql = '';
            $searchParams = [];
            if ($q !== '') {
                $searchSql = ' AND (m.id_membresia = :qid OR u.email LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q) ';
                $searchParams[':q'] = '%' . $q . '%';
                $searchParams[':qid'] = ctype_digit($q) ? (int) $q : 0;
            }

            $where = "m.estado = 'activo' AND m.fecha_fin >= CURDATE()";
            $stmtCount = $pdo->prepare(
                "SELECT COUNT(*) FROM comunidad_membresia m
                 INNER JOIN usuario u ON u.id_usuario = m.id_usuario
                 WHERE $where $searchSql"
            );
            foreach ($searchParams as $k => $v) {
                $stmtCount->bindValue($k, $v);
            }
            $stmtCount->execute();
            $total = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $total);

            $sql = "SELECT m.id_membresia, m.id_usuario, m.estado AS membresia_estado, m.periodo,
                           m.fecha_inicio, m.fecha_fin, m.fecha_registro,
                           CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS usuario_nombre,
                           u.email, u.telefono, u.whatsapp,
                           p.id_pago, p.monto, p.pago_metodo, p.pago_estado, p.voucher_url, p.fecha_solicitud
                    FROM comunidad_membresia m
                    INNER JOIN usuario u ON u.id_usuario = m.id_usuario
                    LEFT JOIN comunidad_pago p ON p.id_pago = (
                        SELECT p2.id_pago FROM comunidad_pago p2
                        WHERE p2.id_usuario = m.id_usuario AND p2.pago_estado = 'pagado'
                        ORDER BY p2.id_pago DESC LIMIT 1
                    )
                    WHERE $where $searchSql
                    ORDER BY m.fecha_fin ASC, m.id_membresia DESC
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
                if (!empty($row['voucher_url'])) {
                    $row['voucher_url'] = comunidad_admin_url_publica((string) $row['voucher_url']);
                }
            }
            unset($row);

            echo json_encode([
                'ok' => true,
                'tab' => 'miembros',
                'data' => $rows,
                'conteos' => comunidad_admin_conteos($pdo),
                'page' => $meta['page'],
                'per_page' => $meta['per_page'],
                'total_items' => $meta['total_items'],
                'total_pages' => $meta['total_pages'],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($tab === 'terminados') {
            $pageReq = max(1, (int) ($_GET['page'] ?? 1));
            $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
            $q = trim((string) ($_GET['q'] ?? ''));
            $searchSql = '';
            $searchParams = [];
            if ($q !== '') {
                $searchSql = ' AND (h.id_historial = :qid OR u.email LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q) ';
                $searchParams[':q'] = '%' . $q . '%';
                $searchParams[':qid'] = ctype_digit($q) ? (int) $q : 0;
            }

            $stmtCount = $pdo->prepare(
                "SELECT COUNT(*) FROM comunidad_membresia_historial h
                 INNER JOIN usuario u ON u.id_usuario = h.id_usuario
                 WHERE 1=1 $searchSql"
            );
            foreach ($searchParams as $k => $v) {
                $stmtCount->bindValue($k, $v);
            }
            $stmtCount->execute();
            $total = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $total);

            $sql = "SELECT h.*, CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS usuario_nombre,
                           u.email, u.telefono, u.whatsapp
                    FROM comunidad_membresia_historial h
                    INNER JOIN usuario u ON u.id_usuario = h.id_usuario
                    WHERE 1=1 $searchSql
                    ORDER BY h.fecha_cierre DESC, h.id_historial DESC
                    LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($sql);
            foreach ($searchParams as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $meta['per_page'], PDO::PARAM_INT);
            $stmt->bindValue(':offset', $meta['offset'], PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            echo json_encode([
                'ok' => true,
                'tab' => 'terminados',
                'data' => $rows,
                'conteos' => comunidad_admin_conteos($pdo),
                'page' => $meta['page'],
                'per_page' => $meta['per_page'],
                'total_items' => $meta['total_items'],
                'total_pages' => $meta['total_pages'],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $where = match ($tab) {
            'rechazadas' => "p.pago_estado = 'rechazado'",
            default => "p.pago_estado = 'en_revision'",
        };
        $pageReq = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $q = trim((string) ($_GET['q'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_solicitud');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'id_pago' => 'p.id_pago',
            'fecha_solicitud' => 'p.fecha_solicitud',
            'monto' => 'p.monto',
            'usuario_nombre' => 'usuario_nombre',
            'pago_metodo' => 'p.pago_metodo',
            'pago_estado' => 'p.pago_estado',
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
            $searchSql = ' AND (p.id_pago = :qid OR u.email LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q) ';
            $searchParams[':q'] = '%' . $q . '%';
            $searchParams[':qid'] = ctype_digit($q) ? (int) $q : 0;
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM comunidad_pago p INNER JOIN usuario u ON u.id_usuario = p.id_usuario WHERE $where $searchSql");
        foreach ($searchParams as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $total = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $total);

        $sql = "SELECT p.*, CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS usuario_nombre,
                       u.email, u.telefono, u.whatsapp,
                       m.estado AS membresia_estado, m.fecha_fin AS membresia_fecha_fin
                FROM comunidad_pago p
                INNER JOIN usuario u ON u.id_usuario = p.id_usuario
                LEFT JOIN comunidad_membresia m ON m.id_usuario = p.id_usuario
                WHERE $where $searchSql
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
            if (!empty($row['voucher_url'])) {
                $row['voucher_url'] = comunidad_admin_url_publica((string) $row['voucher_url']);
            }
        }
        unset($row);

        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'conteos' => comunidad_admin_conteos($pdo),
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total_items' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_config') {
        $cfg = comunidad_config($pdo);
        echo json_encode([
            'ok' => true,
            'data' => [
                'precio_anual' => $cfg['precio_anual'],
                'precio_mensual' => $cfg['precio_mensual'],
                'beneficios' => $cfg['beneficios'],
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_config') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new RuntimeException('Método no permitido.');
        }
        if (!comunidad_admin_csrf_ok()) {
            throw new RuntimeException('CSRF inválido.');
        }
        $precio = round((float) ($_POST['precio_anual'] ?? 0), 2);
        if ($precio < 0) {
            $precio = 0;
        }
        $precioMensual = round((float) ($_POST['precio_mensual'] ?? 0), 2);
        if ($precioMensual < 0) {
            $precioMensual = 0;
        }
        $beneficios = trim((string) ($_POST['beneficios'] ?? ''));
        $pdo->prepare(
            'UPDATE configuracion SET comunidad_precio_anual = ?, comunidad_precio_mensual = ?, comunidad_beneficios = ?'
        )->execute([$precio, $precioMensual, $beneficios !== '' ? $beneficios : null]);
        echo json_encode(['ok' => true, 'msg' => 'Configuración guardada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'aprobar' || $action === 'rechazar') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new RuntimeException('Método no permitido.');
        }
        if (!comunidad_admin_csrf_ok()) {
            throw new RuntimeException('CSRF inválido.');
        }
        $idPago = (int) ($_POST['id_pago'] ?? 0);
        if ($idPago <= 0) {
            throw new RuntimeException('ID inválido.');
        }
        if ($action === 'aprobar') {
            $res = comunidad_aprobar_pago($pdo, $idPago, $idAdmin);
        } else {
            $motivo = trim((string) ($_POST['motivo'] ?? ''));
            $res = comunidad_rechazar_pago($pdo, $idPago, $idAdmin, $motivo);
        }
        if (!$res['ok']) {
            throw new RuntimeException($res['msg']);
        }
        echo json_encode(['ok' => true, 'msg' => $res['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'terminar') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new RuntimeException('Método no permitido.');
        }
        if (!comunidad_admin_csrf_ok()) {
            throw new RuntimeException('CSRF inválido.');
        }
        $idUsuario = (int) ($_POST['id_usuario'] ?? 0);
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        $res = comunidad_terminar_membresia($pdo, $idUsuario, $idAdmin, $motivo);
        if (!$res['ok']) {
            throw new RuntimeException($res['msg']);
        }
        echo json_encode(['ok' => true, 'msg' => $res['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'recordatorio_pago') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new RuntimeException('Método no permitido.');
        }
        if (!comunidad_admin_csrf_ok()) {
            throw new RuntimeException('CSRF inválido.');
        }
        $idMem = (int) ($_POST['id_membresia'] ?? 0);
        if ($idMem <= 0) {
            throw new RuntimeException('ID de membresía inválido.');
        }
        $res = comunidad_email_enviar_pago_pendiente($pdo, $idMem);
        if (!$res['ok']) {
            throw new RuntimeException($res['msg']);
        }
        echo json_encode(['ok' => true, 'msg' => $res['msg'], 'dias_restantes' => $res['dias_restantes'] ?? null], JSON_UNESCAPED_UNICODE);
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
