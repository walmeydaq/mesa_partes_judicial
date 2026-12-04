<?php
declare(strict_types=1);

$actionEarly = (string) ($_GET['action'] ?? $_POST['action'] ?? 'listar');

if ($actionEarly === 'descargar') {
    require_once __DIR__ . '/../../../../includes/security_helper.php';
    security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        http_response_code(403);
        echo 'Acceso denegado';
        exit;
    }
    require __DIR__ . '/../../../../core/db.php';
    require_once __DIR__ . '/../../../../includes/copia_seguridad_helper.php';
    security_send_headers(true);

    $id = (int) ($_GET['id_copia'] ?? 0);
    $parte = trim((string) ($_GET['parte'] ?? 'bd'));
    if (!in_array($parte, ['bd', 'archivos'], true)) {
        $parte = 'bd';
    }
    $row = copia_seguridad_obtener($pdo, $id);
    if (!$row || ($row['estado'] ?? '') !== 'ok') {
        http_response_code(404);
        echo 'Copia no encontrada';
        exit;
    }
    $col = $parte === 'archivos' ? 'archivo_archivos' : 'archivo_bd';
    $name = (string) ($row[$col] ?? '');
    $abs = copia_seguridad_abs($name);
    if ($abs === null || !is_file($abs)) {
        http_response_code(404);
        echo 'Archivo no disponible';
        exit;
    }
    $mime = $parte === 'archivos' ? 'application/zip' : 'application/gzip';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($abs));
    header('Content-Disposition: attachment; filename="' . basename($name) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($abs);
    exit;
}

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/copia_seguridad_helper.php';

$pdo = $GLOBALS['pdo'];
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'listar');
$idUsuario = function_exists('resolveSessionUserId')
    ? resolveSessionUserId($_SESSION['usuario'] ?? [])
    : (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);

try {
    if ($action === 'listar') {
        $filtrosTipo = trim((string) ($_GET['tipo'] ?? ''));
        $filtrosEstado = trim((string) ($_GET['estado'] ?? ''));
        $allowedSort = ['fecha_creacion', 'tipo', 'estado', 'tamano_bytes', 'id_copia'];
        $sortCol = (string) ($_GET['sort'] ?? 'fecha_creacion');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        if (!in_array($sortCol, $allowedSort, true)) {
            $sortCol = 'fecha_creacion';
        }
        if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
            $sortDir = 'DESC';
        }

        $where = ['1=1'];
        $params = [];
        if (in_array($filtrosTipo, ['bd', 'archivos', 'completo'], true)) {
            $where[] = 'c.tipo = :tipo';
            $params[':tipo'] = $filtrosTipo;
        }
        if (in_array($filtrosEstado, ['ok', 'error'], true)) {
            $where[] = 'c.estado = :estado';
            $params[':estado'] = $filtrosEstado;
        }
        $whereSql = implode(' AND ', $where);

        $stTot = $pdo->prepare("SELECT COUNT(*) FROM copia_seguridad c WHERE $whereSql");
        $stTot->execute($params);
        $total = (int) $stTot->fetchColumn();
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $meta = admin_pagination_meta($page, $per, $total);

        $sql = "SELECT c.*, TRIM(CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,''))) AS usuario_nombre
                FROM copia_seguridad c
                LEFT JOIN usuario u ON u.id_usuario = c.id_usuario
                WHERE $whereSql
                ORDER BY c.$sortCol $sortDir, c.id_copia DESC
                LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                'id_copia' => (int) $r['id_copia'],
                'tipo' => (string) $r['tipo'],
                'archivo_bd' => (string) ($r['archivo_bd'] ?? ''),
                'archivo_archivos' => (string) ($r['archivo_archivos'] ?? ''),
                'tamano_bytes' => (int) ($r['tamano_bytes'] ?? 0),
                'tamano_label' => copia_seguridad_format_bytes((int) ($r['tamano_bytes'] ?? 0)),
                'id_usuario' => (int) ($r['id_usuario'] ?? 0),
                'usuario_nombre' => trim((string) ($r['usuario_nombre'] ?? '')),
                'fecha_creacion' => (string) ($r['fecha_creacion'] ?? ''),
                'estado' => (string) ($r['estado'] ?? ''),
                'mensaje' => (string) ($r['mensaje'] ?? ''),
                'tiene_bd' => copia_seguridad_abs((string) ($r['archivo_bd'] ?? '')) !== null,
                'tiene_archivos' => copia_seguridad_abs((string) ($r['archivo_archivos'] ?? '')) !== null,
            ];
        }
        echo json_encode(['ok' => true, 'data' => $data, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'generar') {
        $incluirBd = !empty($_POST['incluir_bd']) && (string) $_POST['incluir_bd'] !== '0';
        $incluirArch = !empty($_POST['incluir_archivos']) && (string) $_POST['incluir_archivos'] !== '0';
        $res = copia_seguridad_generar($pdo, $incluirBd, $incluirArch, $idUsuario);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int) ($_POST['id_copia'] ?? 0);
        echo json_encode(copia_seguridad_eliminar($pdo, $id), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'restaurar') {
        $id = (int) ($_POST['id_copia'] ?? 0);
        $restBd = !empty($_POST['restaurar_bd']) && (string) $_POST['restaurar_bd'] !== '0';
        $restArch = !empty($_POST['restaurar_archivos']) && (string) $_POST['restaurar_archivos'] !== '0';
        $confirm = (string) ($_POST['confirmacion'] ?? '');
        echo json_encode(
            copia_seguridad_restaurar($pdo, $id, $restBd, $restArch, $idUsuario, $confirm),
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('copias_seguridad_model: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error interno'], JSON_UNESCAPED_UNICODE);
}
