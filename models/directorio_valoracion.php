<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

if (empty($_SESSION['usuario']['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión']);
    exit;
}

$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!security_csrf_validate($token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

$idAfiliado = (int) ($_POST['id_afiliado'] ?? 0);
$idUsuario = (int) $_SESSION['usuario']['id'];
$puntuacion = (int) ($_POST['puntuacion'] ?? 0);
$comentario = trim((string) ($_POST['comentario'] ?? ''));

if ($idAfiliado <= 0 || $puntuacion < 1 || $puntuacion > 5) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Datos inválidos']);
    exit;
}

try {
    $st = $pdo->prepare(
        "SELECT a.id_afiliado, a.id_plan, p.slug AS plan_slug, p.caracteristicas_json
         FROM directorio_afiliados a
         LEFT JOIN directorio_plan p ON p.id_plan = a.id_plan
         WHERE a.id_afiliado = ? AND a.estado = 'activo'
         LIMIT 1"
    );
    $st->execute([$idAfiliado]);
    $afiliado = $st->fetch(PDO::FETCH_ASSOC);
    if (!$afiliado) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Afiliado no encontrado']);
        exit;
    }

    require_once __DIR__ . '/../includes/directorio_plan_helper.php';
    if (!directorio_afiliado_tiene($pdo, $afiliado, 'comentarios')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Este negocio no admite comentarios en su plan']);
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO directorio_afiliado_valoracion (id_afiliado, id_usuario, puntuacion, comentario)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$idAfiliado, $idUsuario, $puntuacion, $comentario !== '' ? $comentario : null]);

    echo json_encode(['ok' => true, 'msg' => 'Valoración registrada']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo registrar la valoración']);
}
