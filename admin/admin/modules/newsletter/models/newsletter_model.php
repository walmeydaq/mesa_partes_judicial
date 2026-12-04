<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap([
    'auth' => 'admin',
    'csrf' => true,
]);

$pdo = $GLOBALS['pdo'] ?? null;
if (!$pdo instanceof PDO) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error de conexión a base de datos']);
    exit;
}
$webConfig = is_array($GLOBALS['webConfig'] ?? null) ? $GLOBALS['webConfig'] : [];

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/newsletter_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list_suscriptores';
$estadosSub = ['pendiente', 'activo', 'baja'];
$estadosCamp = ['borrador', 'enviando', 'enviada', 'cancelada'];

try {
    if ($method === 'GET' && $action === 'list_suscriptores') {
        $perPageAllowed = [15, 25, 50, 100];
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $allowedCols = ['fecha_alta', 'email', 'estado', 'id_suscriptor', 'fecha_confirmacion'];
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_alta');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        if (!in_array($sortCol, $allowedCols, true)) {
            $sortCol = 'fecha_alta';
        }
        if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
            $sortDir = 'DESC';
        }

        $where = '1=1';
        $params = [];
        if ($busqueda !== '') {
            $where .= ' AND email LIKE :q';
            $params[':q'] = '%' . $busqueda . '%';
        }
        if ($estado !== '' && in_array($estado, $estadosSub, true)) {
            $where .= ' AND estado = :estado';
            $params[':estado'] = $estado;
        }

        $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM newsletter_suscriptor WHERE $where");
        $stmtTot->execute($params);
        $totalItems = (int) $stmtTot->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = 'SELECT id_suscriptor, email, nombre, estado, fecha_alta, fecha_confirmacion, fecha_baja, ip
                FROM newsletter_suscriptor WHERE ' . $where
            . ' ORDER BY ' . $sortCol . ' ' . $sortDir
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'items' => $items,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'export_csv') {
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $where = '1=1';
        $params = [];
        if ($estado !== '' && in_array($estado, $estadosSub, true)) {
            $where .= ' AND estado = :estado';
            $params[':estado'] = $estado;
        }
        $st = $pdo->prepare(
            "SELECT email, estado, fecha_alta, fecha_confirmacion, fecha_baja
             FROM newsletter_suscriptor WHERE $where ORDER BY fecha_alta DESC"
        );
        $st->execute($params);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="newsletter_suscriptores.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['email', 'estado', 'fecha_alta', 'fecha_confirmacion', 'fecha_baja']);
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($out, [
                $row['email'],
                $row['estado'],
                $row['fecha_alta'],
                $row['fecha_confirmacion'],
                $row['fecha_baja'],
            ]);
        }
        fclose($out);
        exit;
    }

    if ($method === 'GET' && $action === 'list_campanas') {
        $perPageAllowed = [15, 25, 50];
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $totalItems = (int) $pdo->query('SELECT COUNT(*) FROM newsletter_campana')->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);
        $sql = 'SELECT * FROM newsletter_campana ORDER BY fecha_creacion DESC
                LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $items = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'ok' => true,
            'items' => $items,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'obtener_campana') {
        $id = (int) ($_GET['id_campana'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM newsletter_campana WHERE id_campana = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['ok' => false, 'msg' => 'Campaña no encontrada'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'baja_manual') {
        $id = (int) ($_POST['id_suscriptor'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $pdo->prepare(
            "UPDATE newsletter_suscriptor SET estado = 'baja', fecha_baja = NOW() WHERE id_suscriptor = ?"
        )->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Suscriptor dado de baja.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'guardar_campana') {
        $id = (int) ($_POST['id_campana'] ?? 0);
        $asunto = mb_substr(trim((string) ($_POST['asunto'] ?? '')), 0, 200);
        $html = trim((string) ($_POST['cuerpo_html'] ?? ''));
        if ($asunto === '' || $html === '') {
            echo json_encode(['ok' => false, 'msg' => 'Asunto y cuerpo HTML son obligatorios.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (mb_strlen($html) > 200000) {
            echo json_encode(['ok' => false, 'msg' => 'El cuerpo HTML es demasiado largo.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $idAdmin = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);

        if ($id > 0) {
            $st = $pdo->prepare('SELECT estado FROM newsletter_campana WHERE id_campana = ? LIMIT 1');
            $st->execute([$id]);
            $est = (string) ($st->fetchColumn() ?: '');
            if ($est !== 'borrador') {
                echo json_encode(['ok' => false, 'msg' => 'Solo se pueden editar borradores.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $pdo->prepare(
                'UPDATE newsletter_campana SET asunto = ?, cuerpo_html = ? WHERE id_campana = ?'
            )->execute([$asunto, $html, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO newsletter_campana (asunto, cuerpo_html, estado, id_admin)
                 VALUES (?, ?, ?, ?)'
            )->execute([$asunto, $html, 'borrador', $idAdmin > 0 ? $idAdmin : null]);
            $id = (int) $pdo->lastInsertId();
        }

        echo json_encode([
            'ok' => true,
            'msg' => 'Campaña guardada.',
            'id_campana' => $id,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'enviar_lote') {
        $id = (int) ($_POST['id_campana'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID de campaña inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        global $webConfig;
        $cfgMail = is_array($webConfig) && $webConfig !== []
            ? $webConfig
            : (is_array($GLOBALS['webConfig'] ?? null) ? $GLOBALS['webConfig'] : null);
        $res = newsletter_enviar_lote($pdo, $id, 25, $cfgMail);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'cancelar_campana') {
        $id = (int) ($_POST['id_campana'] ?? 0);
        $pdo->prepare(
            "UPDATE newsletter_campana SET estado = 'cancelada'
             WHERE id_campana = ? AND estado IN ('borrador','enviando')"
        )->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Campaña cancelada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
