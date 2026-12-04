<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../../../../includes/cache_helper.php';

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../includes/pagination_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

try {

// ACCIÓN: OBTENER SERIES DE UN ESTABLECIMIENTO
    if ($method === 'GET' && $action === 'get_series') {
        $id_est = (int)$_GET['id_establecimiento'];
        $stmt = $pdo->prepare("SELECT s.*, t.descripcion as tipo_nombre FROM serie_docs s 
                                JOIN tipo_docs t ON s.id_tipo_doc = t.id_tipo_doc 
                                WHERE s.id_establecimiento = ?");
        $stmt->execute([$id_est]);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ACCIÓN: GUARDAR SERIE
    if ($method === 'POST' && $action === 'save_serie') {
        $id_est = (int)$_POST['id_establecimiento'];
        $id_tipo = $_POST['id_tipo_doc'];
        $serie = trim($_POST['serie_doc'] ?? ''); 
        $corr = (int)$_POST['correlativo'];

        if ($serie === '') {
            echo json_encode(['ok' => false, 'msg' => 'La serie es obligatoria']);
            exit;
        }        

        // VALIDACIÓN GLOBAL: No permite repetir la misma serie para el mismo documento en NINGÚN local
        $stmtCheck = $pdo->prepare("SELECT e.nombre FROM serie_docs s 
                                            JOIN establecimientos e ON s.id_establecimiento = e.id_establecimiento
                                            WHERE s.id_tipo_doc = ? AND s.serie_doc = ?");
                $stmtCheck->execute([$id_tipo, $serie]);
                $duplicado = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        
        if ($duplicado) {
            echo json_encode([
                'ok' => false, 
                'msg' => 'La serie "' . $serie . '" ya está registrada para este documento en el establecimiento: ' . $duplicado['nombre']
            ]);
            exit;
        }

        // Proceder con el registro si es única globalmente
        $sql = "INSERT INTO serie_docs (id_establecimiento, id_tipo_doc, serie_doc, correlativo) VALUES (?,?,?,?)";
        $pdo->prepare($sql)->execute([$id_est, $id_tipo, $serie, $corr]);
        echo json_encode(['ok' => true, 'msg' => 'Serie agregada correctamente']);
        exit;
    }

    // ACCIÓN: ELIMINAR SERIE
    if ($method === 'POST' && $action === 'delete_serie') {
        $id_serie = (int)$_POST['id_serie'];
        $pdo->prepare("DELETE FROM serie_docs WHERE id_serie = ?")->execute([$id_serie]);
        echo json_encode(['ok' => true, 'msg' => 'Serie eliminada']);
        exit;
    }
    // LISTAR
    if ($method === 'GET' && $action === 'list') {
        $sortCol = $_GET['sort'] ?? 'id_establecimiento';
        $sortDir = strtoupper($_GET['dir'] ?? 'ASC');
        $allowedSorts = [
            'id_establecimiento' => 'id_establecimiento',
            'nombre' => 'nombre',
            'ubigeo' => 'ubigeo',
            'direccion' => 'direccion',
            'telefono' => 'telefono',
            'estado' => 'estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'id_establecimiento';
        }
        $orderColSql = $allowedSorts[$sortCol];
        $sortDir = ($sortDir === 'DESC') ? 'DESC' : 'ASC';

        $q = trim((string) ($_GET['q'] ?? ''));
        $estadoFiltro = $_GET['estado'] ?? '';
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(nombre LIKE :q OR direccion LIKE :q OR ubigeo LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($estadoFiltro === '0' || $estadoFiltro === '1' || $estadoFiltro === 0 || $estadoFiltro === 1) {
            $where[] = 'estado = :estado';
            $params[':estado'] = (int) $estadoFiltro;
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? null;
        if ($requestedPer === null || $requestedPer === '') {
            $requestedPer = $_GET['limit'] ?? null;
        }
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM establecimientos' . $whereSql);
        foreach ($params as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $stmt = $pdo->prepare(
            'SELECT * FROM establecimientos' . $whereSql . ' ORDER BY ' . $orderColSql . ' ' . $sortDir . ' LIMIT '
            . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'ok' => true,
            'data' => $data,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    // GUARDAR (INSERT / UPDATE)
    if ($method === 'POST' && $action === 'save') {
        $id = (int)($_POST['id_establecimiento'] ?? 0);
        
        $nombre   = trim($_POST['nombre'] ?? '');
        $ubigeo   = trim($_POST['ubigeo'] ?? '');
        $direccion= trim($_POST['direccion'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $correo   = trim($_POST['correo'] ?? '');

        $tiene_tienda_fisica = (int)($_POST['tiene_tienda_fisica'] ?? 0);
        $envio_domicilio     = (int)($_POST['envio_domicilio'] ?? 0);
        $permite_checkout    = (int)($_POST['permite_checkout_sin_registro'] ?? 0);

        $monto_min = (float)($_POST['monto_min_delivery'] ?? 0);
        $es_principal = (int)($_POST['es_principal'] ?? 0);
        $estado       = (int)($_POST['estado'] ?? 1);

        if ($nombre === '' || $ubigeo === '' || $direccion === '') {
            echo json_encode(['ok' => false, 'msg' => 'Nombre, Ubigeo y Dirección son obligatorios']);
            exit;
        }

        if ($es_principal === 1) {
            $pdo->query("UPDATE establecimientos SET es_principal = 0");
        }

        if ($id > 0) {
            $sql = "UPDATE establecimientos SET 
                    nombre=:n, ubigeo=:u, direccion=:d, telefono=:t, correo=:c,
                    tiene_tienda_fisica=:ttf, envio_domicilio=:ed, monto_min_delivery=:mmd,
                    permite_checkout_sin_registro=:pcsr, es_principal=:ep, estado=:est
                    WHERE id_establecimiento=:id";
            $params = [
                ':n'=>$nombre, ':u'=>$ubigeo, ':d'=>$direccion, ':t'=>$telefono, ':c'=>$correo,
                ':ttf'=>$tiene_tienda_fisica, ':ed'=>$envio_domicilio, ':mmd'=>$monto_min,
                ':pcsr'=>$permite_checkout, ':ep'=>$es_principal, ':est'=>$estado, ':id'=>$id
            ];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            cache_delete('establecimientos_publicos:v1');
            echo json_encode(['ok' => true, 'msg' => 'Establecimiento actualizado']);
        } else {
            $sql = "INSERT INTO establecimientos 
                    (nombre, ubigeo, direccion, telefono, correo, tiene_tienda_fisica, envio_domicilio, 
                     monto_min_delivery, permite_checkout_sin_registro, es_principal, estado)
                    VALUES 
                    (:n, :u, :d, :t, :c, :ttf, :ed, :mmd, :pcsr, :ep, :est)";
            $params = [
                ':n'=>$nombre, ':u'=>$ubigeo, ':d'=>$direccion, ':t'=>$telefono, ':c'=>$correo,
                ':ttf'=>$tiene_tienda_fisica, ':ed'=>$envio_domicilio, ':mmd'=>$monto_min,
                ':pcsr'=>$permite_checkout, ':ep'=>$es_principal, ':est'=>$estado
            ];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            cache_delete('establecimientos_publicos:v1');
            echo json_encode(['ok' => true, 'msg' => 'Establecimiento registrado']);
        }
        exit;
    }

    // ELIMINAR
    if ($method === 'POST' && $action === 'delete') {
        $id = (int)($_POST['id_establecimiento'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM establecimientos WHERE id_establecimiento = :id")->execute([':id' => $id]);
            cache_delete('establecimientos_publicos:v1');
            echo json_encode(['ok' => true, 'msg' => 'Establecimiento eliminado']);
        } else {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        }
        exit;
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
}
?>