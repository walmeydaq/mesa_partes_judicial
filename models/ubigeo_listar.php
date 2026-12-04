<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

$tipo = (string) ($_GET['tipo'] ?? 'departamentos');
$idDep = (int) ($_GET['id_departamento'] ?? 0);
$idProv = (int) ($_GET['id_provincia'] ?? 0);

try {
    if ($tipo === 'departamentos') {
        $rows = $pdo->query("SELECT id_departamento, nombre FROM departamentos ORDER BY nombre ASC")
                    ->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($tipo === 'provincias') {
        if ($idDep <= 0) {
            echo json_encode(['ok' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $stmt = $pdo->prepare("SELECT pv.id_provincia, pv.nombre
                                 FROM provincias pv
                                 WHERE pv.id_provincia IN (
                                   SELECT DISTINCT d.id_provincia FROM distritos d
                                 )
                                 ORDER BY pv.nombre ASC");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($tipo === 'distritos') {
        if ($idProv <= 0) {
            echo json_encode(['ok' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id_distrito, nombre FROM distritos
                                WHERE id_provincia = ? ORDER BY nombre ASC");
        $stmt->execute([$idProv]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['ok' => false, 'mensaje' => 'Tipo inválido'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error en ubigeo.'], JSON_UNESCAPED_UNICODE);
}
