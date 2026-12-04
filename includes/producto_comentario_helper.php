<?php
declare(strict_types=1);

const PRODUCTO_COMENTARIO_MAX_LEN = 500;
const PRODUCTO_COMENTARIO_COOLDOWN_SEC = 30;

function producto_comentario_usuario_id(): int
{
    if (session_status() === PHP_SESSION_NONE || !isset($_SESSION['usuario'])) {
        return 0;
    }
    return (int) ($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0);
}

function producto_comentario_sanitizar(string $text): string
{
    $text = trim(strip_tags($text));
    if ($text === '') {
        return '';
    }
    $len = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($len > PRODUCTO_COMENTARIO_MAX_LEN) {
        $text = function_exists('mb_substr')
            ? mb_substr($text, 0, PRODUCTO_COMENTARIO_MAX_LEN, 'UTF-8')
            : substr($text, 0, PRODUCTO_COMENTARIO_MAX_LEN);
    }
    return $text;
}

function producto_comentario_producto_publico(PDO $pdo, int $idProducto): bool
{
    if ($idProducto <= 0) {
        return false;
    }
    require_once __DIR__ . '/../models/producto_publico.php';
    return producto_publico_fila_por_id($pdo, $idProducto) !== null;
}

/**
 * @return array{ok:bool,mensaje:string,id_comentario?:int}
 */
function producto_comentario_guardar(PDO $pdo, int $idUsuario, int $idProducto, string $comentario): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'mensaje' => 'Debe iniciar sesión.'];
    }
    if ($idProducto <= 0) {
        return ['ok' => false, 'mensaje' => 'Producto inválido.'];
    }

    $comentario = producto_comentario_sanitizar($comentario);
    if ($comentario === '') {
        return ['ok' => false, 'mensaje' => 'Escribe un comentario antes de enviar.'];
    }

    if (!producto_comentario_producto_publico($pdo, $idProducto)) {
        return ['ok' => false, 'mensaje' => 'Producto no disponible.'];
    }

    $stmtCooldown = $pdo->prepare(
        'SELECT id_comentario FROM producto_comentario
         WHERE id_usuario = ? AND id_producto = ?
           AND fecha_comentario >= DATE_SUB(NOW(), INTERVAL ? SECOND)
         ORDER BY fecha_comentario DESC LIMIT 1'
    );
    $stmtCooldown->execute([$idUsuario, $idProducto, PRODUCTO_COMENTARIO_COOLDOWN_SEC]);
    if ($stmtCooldown->fetchColumn()) {
        return ['ok' => false, 'mensaje' => 'Espera unos segundos antes de enviar otro comentario sobre este producto.'];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO producto_comentario (id_producto, id_usuario, comentario, estado)
         VALUES (?, ?, ?, \'pendiente\')'
    );
    $stmt->execute([$idProducto, $idUsuario, $comentario]);
    $idComentario = (int) $pdo->lastInsertId();

    return [
        'ok' => true,
        'mensaje' => 'Comentario enviado correctamente.',
        'id_comentario' => $idComentario,
    ];
}

/**
 * @return array{ok:bool,mensaje:string}
 */
function producto_comentario_responder(PDO $pdo, int $idAdmin, int $idComentario, string $respuesta): array
{
    if ($idAdmin <= 0 || $idComentario <= 0) {
        return ['ok' => false, 'mensaje' => 'Datos inválidos.'];
    }

    $respuesta = producto_comentario_sanitizar($respuesta);
    if ($respuesta === '') {
        return ['ok' => false, 'mensaje' => 'Escribe una respuesta antes de guardar.'];
    }

    $stmt = $pdo->prepare(
        'UPDATE producto_comentario
         SET respuesta_admin = ?, id_admin_responde = ?, fecha_respuesta = NOW(), estado = \'respondido\'
         WHERE id_comentario = ?'
    );
    $stmt->execute([$respuesta, $idAdmin, $idComentario]);

    if ($stmt->rowCount() === 0) {
        return ['ok' => false, 'mensaje' => 'Comentario no encontrado.'];
    }

    return ['ok' => true, 'mensaje' => 'Respuesta guardada.'];
}

/**
 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
 */
function producto_comentario_listar_admin(
    PDO $pdo,
    int $page,
    int $perPage,
    string $estado = '',
    string $busqueda = '',
    string $orderCol = 'c.fecha_comentario',
    string $sortDir = 'DESC'
): array {
    $page = max(1, $page);
    $perPage = max(1, min(100, $perPage));
    $offset = ($page - 1) * $perPage;

    $where = ['1=1'];
    $params = [];

    if ($estado === 'pendiente' || $estado === 'respondido') {
        $where[] = 'c.estado = ?';
        $params[] = $estado;
    }

    if ($busqueda !== '') {
        $where[] = '(p.nombre LIKE ? OR c.comentario LIKE ? OR CONCAT(IFNULL(u.nombres,\'\'), \' \', IFNULL(u.apellidos,\'\')) LIKE ?)';
        $like = '%' . $busqueda . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = implode(' AND ', $where);

    $stmtCount = $pdo->prepare(
        "SELECT COUNT(*) FROM producto_comentario c
         INNER JOIN producto p ON p.id_producto = c.id_producto
         INNER JOIN usuario u ON u.id_usuario = c.id_usuario
         WHERE {$whereSql}"
    );
    $stmtCount->execute($params);
    $total = (int) $stmtCount->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));

    $allowedOrder = [
        'c.fecha_comentario' => 'c.fecha_comentario',
        'usuario' => "CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,''))",
        'p.nombre' => 'p.nombre',
        'c.estado' => 'c.estado',
    ];
    if (!in_array($orderCol, array_keys($allowedOrder), true)) {
        $orderCol = 'c.fecha_comentario';
    }
    $orderSql = $allowedOrder[$orderCol];
    $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

    $stmt = $pdo->prepare(
        "SELECT c.id_comentario, c.id_producto, c.id_usuario, c.comentario, c.respuesta_admin,
                c.estado, c.fecha_comentario, c.fecha_respuesta,
                p.nombre AS producto,
                CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS usuario,
                u.email AS usuario_email
         FROM producto_comentario c
         INNER JOIN producto p ON p.id_producto = c.id_producto
         INNER JOIN usuario u ON u.id_usuario = c.id_usuario
         WHERE {$whereSql}
         ORDER BY {$orderSql} {$sortDir}
         LIMIT {$perPage} OFFSET {$offset}"
    );
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
    ];
}

/**
 * @return array<string, mixed>|null
 */
function producto_comentario_obtener(PDO $pdo, int $idComentario): ?array
{
    if ($idComentario <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT c.id_comentario, c.id_producto, c.id_usuario, c.comentario, c.respuesta_admin,
                c.estado, c.fecha_comentario, c.fecha_respuesta,
                p.nombre AS producto,
                CONCAT(IFNULL(u.nombres,\'\'), \' \', IFNULL(u.apellidos,\'\')) AS usuario,
                u.email AS usuario_email
         FROM producto_comentario c
         INNER JOIN producto p ON p.id_producto = c.id_producto
         INNER JOIN usuario u ON u.id_usuario = c.id_usuario
         WHERE c.id_comentario = ?
         LIMIT 1'
    );
    $stmt->execute([$idComentario]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
 */
function producto_comentario_listar_usuario(
    PDO $pdo,
    int $idUsuario,
    int $page,
    int $perPage,
    ?int $maxTotal = null
): array {
    $page = max(1, $page);
    $perPage = max(1, min(100, $perPage));
    $offset = ($page - 1) * $perPage;

    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM producto_comentario WHERE id_usuario = ?');
    $stmtCount->execute([$idUsuario]);
    $totalAll = (int) $stmtCount->fetchColumn();
    if ($maxTotal !== null && $maxTotal > 0) {
        $total = min($totalAll, max(1, $maxTotal));
    } else {
        $total = $totalAll;
    }
    $totalPages = max(1, (int) ceil($total / $perPage));

    if ($offset >= $total) {
        return [
            'items' => [],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    $limit = min($perPage, $total - $offset);
    $baseSelect = "SELECT c.id_comentario, c.id_producto, c.comentario, c.respuesta_admin,
                c.estado, c.fecha_comentario, c.fecha_respuesta,
                p.nombre AS producto
         FROM producto_comentario c
         INNER JOIN producto p ON p.id_producto = c.id_producto
         WHERE c.id_usuario = ?";

    if ($maxTotal !== null && $maxTotal > 0) {
        $maxTotal = max(1, $maxTotal);
        $sql = "SELECT * FROM (
            {$baseSelect}
            ORDER BY c.fecha_comentario DESC, c.id_comentario DESC
            LIMIT {$maxTotal}
        ) AS ultimos
        ORDER BY fecha_comentario DESC, id_comentario DESC
        LIMIT {$limit} OFFSET {$offset}";
    } else {
        $sql = "{$baseSelect}
         ORDER BY c.fecha_comentario DESC, c.id_comentario DESC
         LIMIT {$limit} OFFSET {$offset}";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idUsuario]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
    ];
}

/**
 * @return array<int, array<string, mixed>>
 */
function producto_comentario_pendientes(PDO $pdo, int $limit = 20): array
{
    $limit = max(1, min(50, $limit));
    $stmt = $pdo->query(
        "SELECT c.id_comentario, c.comentario, c.fecha_comentario,
                p.nombre AS producto,
                CONCAT(IFNULL(u.nombres,''), ' ', IFNULL(u.apellidos,'')) AS usuario
         FROM producto_comentario c
         INNER JOIN producto p ON p.id_producto = c.id_producto
         INNER JOIN usuario u ON u.id_usuario = c.id_usuario
         WHERE c.estado = 'pendiente'
         ORDER BY c.fecha_comentario ASC
         LIMIT {$limit}"
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function producto_comentario_count_pendientes(PDO $pdo): int
{
    try {
        return (int) $pdo->query(
            "SELECT COUNT(*) FROM producto_comentario WHERE estado = 'pendiente'"
        )->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}
