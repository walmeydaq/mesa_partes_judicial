<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/rate_limiter.php';
require_once __DIR__ . '/../includes/client_ip.php';
require_once __DIR__ . '/../includes/directorio_horario_helper.php';
require_once __DIR__ . '/../includes/directorio_plan_helper.php';
require_once __DIR__ . '/../includes/directorio_analytics_helper.php';

$q = trim((string) ($_GET['q'] ?? ''));

$idUsuario = null;
if (session_status() !== PHP_SESSION_ACTIVE) {
    require_once __DIR__ . '/../includes/security_helper.php';
    security_session_start();
}
if (!empty($_SESSION['usuario']['id'])) {
    $idUsuario = (int) $_SESSION['usuario']['id'];
    if ($idUsuario <= 0) {
        $idUsuario = null;
    }
}

if (mb_strlen($q) < 2) {
    echo json_encode(['ok' => true, 'items' => []]);
    exit;
}

$rl = rate_limit_hit('directorio_buscar', client_ip(), 30, 60);
if ($rl['blocked']) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Demasiadas búsquedas. Intente más tarde.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        directorio_afiliado_select_base() . "
         WHERE a.estado = 'activo'
           AND (a.nombre_comercial LIKE :q OR a.detalle LIKE :q OR a.etiquetas LIKE :q)
         ORDER BY " . directorio_afiliado_order_sql_default() . "
         LIMIT 10"
    );
    $stmt->execute([':q' => '%' . $q . '%']);
    $items = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $features = directorio_afiliado_plan_features($pdo, $row);
        $esBi = directorio_afiliado_es_busqueda_internet($row);
        $perfilPublico = !$esBi && !empty($features['perfil_publico']);
        $items[] = [
            'nombre' => (string) $row['nombre_comercial'],
            'slug' => (string) $row['slug'],
            'url' => $perfilPublico ? directorio_afiliado_public_url((string) $row['slug']) : '',
            'sin_perfil_publico' => !$perfilPublico,
            'es_busqueda_internet' => $esBi,
            'url_fuente' => $esBi ? trim((string) ($row['url_fuente'] ?? '')) : '',
            'etiqueta' => $esBi ? directorio_afiliado_etiqueta_busqueda_internet() : '',
            'rubro' => (string) ($row['rubro_nombre'] ?? ''),
        ];
    }
    directorio_busqueda_registrar($pdo, $q, count($items), 'autocomplete', null, null, $idUsuario);

    echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error en búsqueda']);
}
