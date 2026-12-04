<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$pdo = $GLOBALS['pdo'];
date_default_timezone_set('America/Lima');

$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

/**
 * Infiera tipo de documento SUNAT-ish desde longitud del número.
 */
function clientes_inferir_tipo_doc(string $doc): string
{
    $len = strlen(preg_replace('/\D+/', '', $doc) ?? '');
    if ($len === 11) {
        return '6';
    }
    if ($len === 8) {
        return '1';
    }
    return '0';
}

/**
 * @return array{ok:bool,msg?:string,doc?:string,tipo?:string}
 */
function clientes_normalizar_doc(string $tipo, string $raw): array
{
    $tipo = in_array($tipo, ['0', '1', '4', '6'], true) ? $tipo : '1';
    $doc = trim($raw);
    if ($tipo === '1' || $tipo === '6') {
        $doc = preg_replace('/\D+/', '', $doc) ?? '';
    }
    if ($doc === '') {
        return ['ok' => false, 'msg' => 'El documento es obligatorio.'];
    }
    if (strlen($doc) > 15) {
        return ['ok' => false, 'msg' => 'El documento no puede superar 15 caracteres.'];
    }
    if ($tipo === '1' && strlen($doc) !== 8) {
        return ['ok' => false, 'msg' => 'El DNI debe tener 8 dígitos.'];
    }
    if ($tipo === '6' && strlen($doc) !== 11) {
        return ['ok' => false, 'msg' => 'El RUC debe tener 11 dígitos.'];
    }
    return ['ok' => true, 'doc' => $doc, 'tipo' => $tipo];
}

function clientes_tiene_tabla_ventas(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $n = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas'"
    )->fetchColumn();
    $cache = $n > 0;
    return $cache;
}

try {
    if ($action === 'listar') {
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $q = trim((string) ($_GET['q'] ?? ''));
        $tipo = trim((string) ($_GET['tipo'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'nombres_razon');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));

        $hasVentas = clientes_tiene_tabla_ventas($pdo);
        $allowedSorts = [
            'dni_ruc' => 'c.dni_ruc',
            'nombres_razon' => 'c.nombres_razon',
            'fecha_registro' => 'c.fecha_registro',
            'email' => 'c.email',
        ];
        if ($hasVentas) {
            $allowedSorts['ventas_count'] = 'ventas_count';
        }
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'nombres_razon';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }
        $orderSql = $allowedSorts[$sortCol] . ' ' . $sortDir . ', c.id_cliente ASC';

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(c.dni_ruc LIKE :q OR c.nombres_razon LIKE :q2 OR c.email LIKE :q3 OR c.celular LIKE :q4)';
            $like = '%' . $q . '%';
            $params[':q'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        if ($tipo === '1') {
            $where[] = 'CHAR_LENGTH(c.dni_ruc) = 8';
        } elseif ($tipo === '6') {
            $where[] = 'CHAR_LENGTH(c.dni_ruc) = 11';
        } elseif ($tipo === 'otro') {
            $where[] = 'CHAR_LENGTH(c.dni_ruc) NOT IN (8, 11)';
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $countSt = $pdo->prepare('SELECT COUNT(*) FROM clientes c' . $whereSql);
        $countSt->execute($params);
        $total = (int) $countSt->fetchColumn();
        $meta = admin_pagination_meta($page, $per, $total);

        $ventasSelect = $hasVentas
            ? ', (SELECT COUNT(*) FROM ventas v WHERE v.id_cliente = c.id_cliente) AS ventas_count'
            : ', 0 AS ventas_count';

        $st = $pdo->prepare(
            'SELECT c.id_cliente, c.dni_ruc, c.nombres_razon, c.celular, c.email,
                    c.direccion_frecuente, c.id_usuario_web, c.fecha_registro'
            . $ventasSelect
            . ' FROM clientes c'
            . $whereSql
            . ' ORDER BY ' . $orderSql
            . ' LIMIT :lim OFFSET :off'
        );
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $meta['per_page'], PDO::PARAM_INT);
        $st->bindValue(':off', $meta['offset'], PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $row['tipo_doc'] = clientes_inferir_tipo_doc((string) ($row['dni_ruc'] ?? ''));
            $row['ventas_count'] = (int) ($row['ventas_count'] ?? 0);
        }
        unset($row);

        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            throw new Exception('ID inválido.');
        }
        $st = $pdo->prepare(
            'SELECT id_cliente, dni_ruc, nombres_razon, celular, email, direccion_frecuente,
                    id_usuario_web, fecha_registro
               FROM clientes WHERE id_cliente = ? LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new Exception('Cliente no encontrado.');
        }
        $row['tipo_doc'] = clientes_inferir_tipo_doc((string) $row['dni_ruc']);
        $row['ventas_count'] = 0;
        if (clientes_tiene_tabla_ventas($pdo)) {
            $stV = $pdo->prepare('SELECT COUNT(*) FROM ventas WHERE id_cliente = ?');
            $stV->execute([$id]);
            $row['ventas_count'] = (int) $stV->fetchColumn();
        }
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_cliente'] ?? 0);
        $tipo = (string) ($_POST['tipo_doc'] ?? '1');
        $norm = clientes_normalizar_doc($tipo, (string) ($_POST['dni_ruc'] ?? ''));
        if (!$norm['ok']) {
            throw new Exception($norm['msg'] ?? 'Documento inválido.');
        }
        $doc = $norm['doc'];
        $nombre = trim((string) ($_POST['nombres_razon'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $celular = trim((string) ($_POST['celular'] ?? ''));
        $direccion = trim((string) ($_POST['direccion_frecuente'] ?? ''));

        if ($nombre === '') {
            throw new Exception('El nombre / razón social es obligatorio.');
        }
        if (mb_strlen($nombre) > 150) {
            throw new Exception('El nombre no puede superar 150 caracteres.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email inválido.');
        }

        $stDup = $pdo->prepare('SELECT id_cliente FROM clientes WHERE dni_ruc = ? AND id_cliente <> ? LIMIT 1');
        $stDup->execute([$doc, $id]);
        if ($stDup->fetchColumn()) {
            throw new Exception('Ya existe un cliente con ese documento.');
        }

        if ($id > 0) {
            $stExist = $pdo->prepare('SELECT id_cliente FROM clientes WHERE id_cliente = ? LIMIT 1');
            $stExist->execute([$id]);
            if (!$stExist->fetchColumn()) {
                throw new Exception('Cliente no encontrado.');
            }
            $pdo->prepare(
                'UPDATE clientes
                    SET dni_ruc = ?, nombres_razon = ?, celular = ?, email = ?, direccion_frecuente = ?
                  WHERE id_cliente = ?'
            )->execute([
                $doc,
                $nombre,
                $celular !== '' ? $celular : null,
                $email !== '' ? $email : null,
                $direccion !== '' ? $direccion : null,
                $id,
            ]);
            $msg = 'Cliente actualizado.';
        } else {
            $pdo->prepare(
                'INSERT INTO clientes (dni_ruc, nombres_razon, celular, email, direccion_frecuente)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $doc,
                $nombre,
                $celular !== '' ? $celular : null,
                $email !== '' ? $email : null,
                $direccion !== '' ? $direccion : null,
            ]);
            $id = (int) $pdo->lastInsertId();
            $msg = 'Cliente creado.';
        }

        $st = $pdo->prepare(
            'SELECT id_cliente, dni_ruc, nombres_razon, celular, email, direccion_frecuente,
                    id_usuario_web, fecha_registro
               FROM clientes WHERE id_cliente = ?'
        );
        $st->execute([$id]);
        $data = $st->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            $data['tipo_doc'] = clientes_inferir_tipo_doc((string) $data['dni_ruc']);
        }

        echo json_encode(['ok' => true, 'msg' => $msg, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_cliente'] ?? 0);
        if ($id <= 0) {
            throw new Exception('ID inválido.');
        }
        $st = $pdo->prepare('SELECT id_cliente, nombres_razon FROM clientes WHERE id_cliente = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new Exception('Cliente no encontrado.');
        }

        if (clientes_tiene_tabla_ventas($pdo)) {
            $stV = $pdo->prepare('SELECT COUNT(*) FROM ventas WHERE id_cliente = ?');
            $stV->execute([$id]);
            $nVentas = (int) $stV->fetchColumn();
            if ($nVentas > 0) {
                throw new Exception(
                    'No se puede eliminar: tiene ' . $nVentas . ' venta(s) asociada(s). '
                    . 'Puede editar sus datos, pero el historial de ventas debe conservarse.'
                );
            }
        }

        // Direcciones de envío (si existen) suelen ir en cascada; por si acaso:
        try {
            $pdo->prepare('DELETE FROM clientes_direcciones WHERE id_cliente = ?')->execute([$id]);
        } catch (Throwable $e) {
            // tabla opcional
        }

        $pdo->prepare('DELETE FROM clientes WHERE id_cliente = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Cliente eliminado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new Exception('Acción no válida.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
