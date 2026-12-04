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

require_once __DIR__ . '/../../../../includes/producto_comentario_helper.php';

$action = (string) ($_REQUEST['action'] ?? 'list');
$idAdmin = (int) ($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0);

function admin_comentarios_respond(bool $ok, string $msg = '', array $extra = []): void
{
    echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function admin_comentarios_require_csrf(): void
{
    $tokenPost = (string) ($_POST['csrf_token'] ?? '');
    $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
    if ($tokenPost === '' || !hash_equals($tokenSession, $tokenPost)) {
        admin_comentarios_respond(false, 'Sesión inválida (CSRF).');
    }
}

try {
    if ($action === 'list') {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 25)));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $busqueda = trim((string) ($_GET['q'] ?? ''));
        $sortCol = trim((string) ($_GET['sort'] ?? 'fecha_comentario'));
        $sortDir = strtoupper(trim((string) ($_GET['dir'] ?? 'DESC')));
        $allowedSorts = [
            'fecha_comentario' => 'c.fecha_comentario',
            'usuario' => 'usuario',
            'producto' => 'p.nombre',
            'estado' => 'c.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_comentario';
        }
        $orderCol = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

        $data = producto_comentario_listar_admin($pdo, $page, $perPage, $estado, $busqueda, $orderCol, $sortDir);

        admin_comentarios_respond(true, '', [
            'items' => $data['items'],
            'page' => $data['page'],
            'per_page' => $data['per_page'],
            'total_pages' => $data['total_pages'],
            'total_items' => $data['total'],
        ]);
    }

    if ($action === 'get') {
        $id = (int) ($_GET['id'] ?? 0);
        $row = producto_comentario_obtener($pdo, $id);
        if (!$row) {
            admin_comentarios_respond(false, 'Comentario no encontrado.');
        }
        admin_comentarios_respond(true, '', ['item' => $row]);
    }

    if ($action === 'respond') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            admin_comentarios_respond(false, 'Método no permitido.');
        }
        admin_comentarios_require_csrf();

        $id = (int) ($_POST['id_comentario'] ?? 0);
        $respuesta = (string) ($_POST['respuesta'] ?? '');

        $result = producto_comentario_responder($pdo, $idAdmin, $id, $respuesta);
        if (!$result['ok']) {
            admin_comentarios_respond(false, $result['mensaje']);
        }
        admin_comentarios_respond(true, $result['mensaje']);
    }

    admin_comentarios_respond(false, 'Acción no válida.');
} catch (Throwable $e) {
    error_log('producto_comentarios_model: ' . $e->getMessage());
    http_response_code(500);
    admin_comentarios_respond(false, 'Error en el servidor.');
}
