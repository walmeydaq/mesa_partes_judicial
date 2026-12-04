<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../core/config_load.php';
require_once __DIR__ . '/../includes/encuesta_helper.php';

security_session_start();
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

try {
    if ($method === 'GET' && $action === 'listar') {
        require_once __DIR__ . '/../admin/includes/pagination_helper.php';
        $ambito = trim((string) ($_GET['ambito'] ?? ''));
        $pageReq = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : 15,
            [15, 25, 50, 100]
        );

        $where = "estado = 'activa'";
        $params = [];
        if ($ambito !== '' && isset(encuesta_ambitos()[$ambito])) {
            $where .= ' AND ambito = ?';
            $params[] = $ambito;
        }
        $where .= ' AND (fecha_inicio IS NULL OR fecha_inicio <= NOW())';
        $where .= ' AND (fecha_fin IS NULL OR fecha_fin >= NOW())';

        $stCount = $pdo->prepare("SELECT COUNT(*) FROM encuesta WHERE $where");
        $stCount->execute($params);
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $total);

        $st = $pdo->prepare(
            "SELECT id_encuesta, ambito, titulo, slug, descripcion, url_imagen, fecha_inicio, fecha_fin, mostrar_resultados
             FROM encuesta WHERE $where ORDER BY fecha_creacion DESC LIMIT " . (int) $meta['per_page']
            . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'pagination' => $meta,
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'total' => $meta['total_items'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'detalle') {
        $slug = trim((string) ($_GET['slug'] ?? ''));
        $enc = encuesta_obtener_por_slug($pdo, $slug);
        if (!$enc || ($enc['estado'] !== 'activa' && $enc['estado'] !== 'cerrada')) {
            echo json_encode(['ok' => false, 'msg' => 'Encuesta no encontrada'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $idUser = (int) (($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0));
        $data = [
            'encuesta' => [
                'id_encuesta' => (int) $enc['id_encuesta'],
                'ambito' => $enc['ambito'],
                'titulo' => $enc['titulo'],
                'slug' => $enc['slug'],
                'descripcion' => $enc['descripcion'],
                'estado' => $enc['estado'],
                'mostrar_resultados' => (int) $enc['mostrar_resultados'],
                'vigente' => encuesta_esta_vigente($enc),
            ],
            'preguntas' => encuesta_cargar_preguntas($pdo, (int) $enc['id_encuesta']),
            'ya_respondio' => $idUser > 0 ? encuesta_usuario_ya_respondio($pdo, (int) $enc['id_encuesta'], $idUser) : false,
            'logueado' => $idUser > 0,
        ];
        if ((int) $enc['mostrar_resultados'] === 1 && ($data['ya_respondio'] || $enc['estado'] === 'cerrada')) {
            $data['resultados'] = encuesta_agregar_resultados($pdo, (int) $enc['id_encuesta']);
        }
        echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'resultados') {
        $slug = trim((string) ($_GET['slug'] ?? ''));
        $enc = encuesta_obtener_por_slug($pdo, $slug);
        if (!$enc || (int) $enc['mostrar_resultados'] !== 1) {
            echo json_encode(['ok' => false, 'msg' => 'Resultados no disponibles'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $idUser = (int) (($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0));
        $ya = $idUser > 0 && encuesta_usuario_ya_respondio($pdo, (int) $enc['id_encuesta'], $idUser);
        if (!$ya && $enc['estado'] !== 'cerrada') {
            echo json_encode(['ok' => false, 'msg' => 'Debes responder primero'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['ok' => true, 'data' => encuesta_agregar_resultados($pdo, (int) $enc['id_encuesta'])], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'enviar') {
        if (!security_csrf_validate($_POST['csrf_token'] ?? null)) {
            echo json_encode(['ok' => false, 'msg' => 'Token inválido. Recarga la página.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $idUser = (int) (($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0));
        if ($idUser <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'Debes iniciar sesión.', 'login' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (function_exists('security_rate_limit_ip') && !security_rate_limit_ip('encuesta_enviar', 20, 3600)) {
            echo json_encode(['ok' => false, 'msg' => 'Demasiados intentos. Intenta más tarde.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $idEnc = (int) ($_POST['id_encuesta'] ?? 0);
        $itemsRaw = $_POST['items'] ?? '[]';
        $items = is_string($itemsRaw) ? json_decode($itemsRaw, true) : $itemsRaw;
        if (!is_array($items)) {
            $items = [];
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $res = encuesta_guardar_respuesta($pdo, $idEnc, $idUser, $items, $ip);
        if ($res['ok']) {
            $enc = encuesta_obtener($pdo, $idEnc);
            if ($enc && (int) $enc['mostrar_resultados'] === 1) {
                $res['resultados'] = encuesta_agregar_resultados($pdo, $idEnc);
            }
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error del servidor'], JSON_UNESCAPED_UNICODE);
}
