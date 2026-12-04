<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario || empty($usuario['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tokenPost    = (string) ($_POST['csrf_token'] ?? '');
$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión inválida (CSRF).'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';

$idUsuario      = (int) $usuario['id'];
$idDireccion    = (int) ($_POST['id_direccion'] ?? 0);
$idDepartamento = (int) ($_POST['id_departamento'] ?? 0);
$idProvincia    = (int) ($_POST['id_provincia'] ?? 0);
$idDistrito     = (int) ($_POST['id_distrito'] ?? 0);
$direccion      = trim((string) ($_POST['direccion'] ?? ''));
$referencia     = trim((string) ($_POST['referencia'] ?? ''));
$latitud        = (float) ($_POST['latitud'] ?? 0);
$longitud       = (float) ($_POST['longitud'] ?? 0);
$esPredeterminada = (int) ($_POST['es_predeterminada'] ?? 0) === 1 ? 1 : 0;

if ($direccion === '' || mb_strlen($direccion) < 4) {
    echo json_encode(['ok' => false, 'mensaje' => 'La dirección es obligatoria.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($latitud === 0.0 || $longitud === 0.0) {
    echo json_encode(['ok' => false, 'mensaje' => 'Debes seleccionar la ubicación en el mapa.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180) {
    echo json_encode(['ok' => false, 'mensaje' => 'Coordenadas inválidas.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtC = $pdo->prepare("SELECT id_cliente FROM clientes WHERE id_usuario_web = ? LIMIT 1");
    $stmtC->execute([$idUsuario]);
    $idCliente = (int) ($stmtC->fetchColumn() ?: 0);

    if ($idCliente <= 0) {
        $stmtU = $pdo->prepare("SELECT dni, CONCAT(IFNULL(nombres,''), ' ', IFNULL(apellidos,'')) AS nombres,
                                       telefono AS celular, email
                                  FROM usuario WHERE id_usuario = ? LIMIT 1");
        $stmtU->execute([$idUsuario]);
        $u = $stmtU->fetch(PDO::FETCH_ASSOC);
        $dni = trim((string) ($u['dni'] ?? ''));
        if ($dni === '') {
            throw new Exception('Debes registrar tu DNI en tu perfil primero.');
        }
        $stmtIns = $pdo->prepare(
            "INSERT INTO clientes (dni_ruc, nombres_razon, celular, email, id_usuario_web)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id_usuario_web = VALUES(id_usuario_web)"
        );
        $stmtIns->execute([
            $dni,
            trim((string) ($u['nombres'] ?? '')) ?: $dni,
            $u['celular'] ?? null,
            $u['email'] ?? null,
            $idUsuario,
        ]);
        $stmtR = $pdo->prepare("SELECT id_cliente FROM clientes WHERE dni_ruc = ? LIMIT 1");
        $stmtR->execute([$dni]);
        $idCliente = (int) ($stmtR->fetchColumn() ?: 0);
    }

    if ($idCliente <= 0) {
        throw new Exception('No se pudo asociar el cliente.');
    }

    if ($esPredeterminada === 1) {
        $pdo->prepare("UPDATE clientes_direcciones SET es_predeterminada = 0
                        WHERE id_cliente = ?")->execute([$idCliente]);
    }

    if ($idDireccion > 0) {
        $stmtUpd = $pdo->prepare(
            "UPDATE clientes_direcciones
                SET id_departamento = :d, id_provincia = :p, id_distrito = :ds,
                    direccion = :dir, referencia = :ref,
                    latitud = :lat, longitud = :lng,
                    es_predeterminada = :pred
              WHERE id_direccion = :id AND id_cliente = :idc"
        );
        $stmtUpd->execute([
            ':d' => $idDepartamento ?: null,
            ':p' => $idProvincia ?: null,
            ':ds' => $idDistrito ?: null,
            ':dir' => $direccion,
            ':ref' => $referencia !== '' ? $referencia : null,
            ':lat' => $latitud, ':lng' => $longitud,
            ':pred' => $esPredeterminada,
            ':id' => $idDireccion, ':idc' => $idCliente,
        ]);
        if ($stmtUpd->rowCount() === 0) {
            throw new Exception('No se encontró la dirección a actualizar.');
        }
    } else {
        $stmtIns = $pdo->prepare(
            "INSERT INTO clientes_direcciones
              (id_cliente, id_departamento, id_provincia, id_distrito,
               direccion, referencia, latitud, longitud, es_predeterminada)
             VALUES (:idc, :d, :p, :ds, :dir, :ref, :lat, :lng, :pred)"
        );
        $stmtIns->execute([
            ':idc' => $idCliente,
            ':d' => $idDepartamento ?: null,
            ':p' => $idProvincia ?: null,
            ':ds' => $idDistrito ?: null,
            ':dir' => $direccion,
            ':ref' => $referencia !== '' ? $referencia : null,
            ':lat' => $latitud, ':lng' => $longitud,
            ':pred' => $esPredeterminada,
        ]);
        $idDireccion = (int) $pdo->lastInsertId();
    }

    $pdo->commit();
    echo json_encode([
        'ok' => true,
        'mensaje' => 'Dirección guardada.',
        'id_direccion' => $idDireccion,
        'id_cliente' => $idCliente,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
