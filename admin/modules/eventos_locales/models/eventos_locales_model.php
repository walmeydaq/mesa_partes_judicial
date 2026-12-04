<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../eventos_locales_model.php';

$pdo = $GLOBALS['pdo'];
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'listar');

if ($action === 'listar') {
    $filtros = [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'categoria' => (int) ($_GET['categoria'] ?? 0),
        'estado' => trim((string) ($_GET['estado'] ?? '')),
        'tipo' => trim((string) ($_GET['tipo'] ?? '')),
        'sort' => trim((string) ($_GET['sort'] ?? 'fecha_evento')),
        'dir' => trim((string) ($_GET['dir'] ?? 'ASC')),
    ];
    $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $total = eventos_locales_listar_count($pdo, $filtros);
    $meta = admin_pagination_meta($page, $per, $total);
    $data = eventos_locales_listar($pdo, $filtros, $meta['per_page'], $meta['offset']);
    echo json_encode(['ok' => true, 'data' => $data, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'categorias') {
    echo json_encode(['ok' => true, 'data' => eventos_locales_categorias_listar($pdo)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'listar_categorias') {
    echo json_encode(['ok' => true, 'data' => eventos_locales_categorias_admin_listar($pdo)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'obtener') {
    $id = (int) ($_GET['id_evento'] ?? 0);
    $row = eventos_locales_obtener($pdo, $id);
    if (!$row) {
        admin_api_deny(404, 'Evento no encontrado');
    }
    echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_api_deny(405, 'Método no permitido');
}

if ($action === 'guardar') {
    $res = eventos_locales_guardar($pdo, $_POST);
    if (!$res['ok']) {
        admin_api_deny(400, (string) ($res['msg'] ?? 'No se pudo guardar'));
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'suspender') {
    $id = (int) ($_POST['id_evento'] ?? 0);
    $res = eventos_locales_suspender($pdo, $id);
    if (!$res['ok']) {
        admin_api_deny(400, (string) ($res['msg'] ?? 'No se pudo suspender'));
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'reactivar') {
    $id = (int) ($_POST['id_evento'] ?? 0);
    $res = eventos_locales_reactivar($pdo, $id);
    if (!$res['ok']) {
        admin_api_deny(400, (string) ($res['msg'] ?? 'No se pudo reactivar'));
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'aprobar_solicitud') {
    $id = (int) ($_POST['id_solicitud'] ?? 0);
    $res = eventos_locales_aprobar_solicitud($pdo, $id);
    if (!$res['ok']) {
        admin_api_deny(400, (string) ($res['msg'] ?? 'No se pudo aprobar'));
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'eliminar') {
    $id = (int) ($_POST['id_evento'] ?? 0);
    $res = eventos_locales_eliminar($pdo, $id);
    if (!$res['ok']) {
        admin_api_deny(400, (string) ($res['msg'] ?? 'No se pudo eliminar'));
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'guardar_categoria') {
    $res = eventos_locales_categoria_guardar($pdo, $_POST);
    if (!$res['ok']) {
        admin_api_deny(400, (string) ($res['msg'] ?? 'No se pudo guardar el tipo'));
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'eliminar_categoria') {
    $id = (int) ($_POST['id_categoria'] ?? 0);
    $res = eventos_locales_categoria_eliminar($pdo, $id);
    if (!$res['ok']) {
        admin_api_deny(400, (string) ($res['msg'] ?? 'No se pudo eliminar el tipo'));
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

admin_api_deny(400, 'Acción no válida');
