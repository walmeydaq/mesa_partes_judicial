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

if ($idAfiliado <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Afiliado inválido']);
    exit;
}

try {
    $st = $pdo->prepare('SELECT id_favorito FROM directorio_afiliado_favorito WHERE id_afiliado = ? AND id_usuario = ?');
    $st->execute([$idAfiliado, $idUsuario]);
    $existing = $st->fetchColumn();

    if ($existing) {
        $pdo->prepare('DELETE FROM directorio_afiliado_favorito WHERE id_favorito = ?')->execute([(int) $existing]);
        $favorito = false;
    } else {
        $pdo->prepare('INSERT INTO directorio_afiliado_favorito (id_afiliado, id_usuario) VALUES (?, ?)')
            ->execute([$idAfiliado, $idUsuario]);
        $favorito = true;
    }

    $stCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliado_favorito WHERE id_afiliado = ?');
    $stCount->execute([$idAfiliado]);
    $favoritosCount = (int) $stCount->fetchColumn();

    echo json_encode([
        'ok' => true,
        'favorito' => $favorito,
        'favoritos_count' => $favoritosCount,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo actualizar favorito']);
}
