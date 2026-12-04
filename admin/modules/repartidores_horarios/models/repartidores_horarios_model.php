<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'roles',
  'roles' => 
  array (
    0 => 'admin',
    1 => 'repartidor',
  ),
));

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../includes/authz_menu.php';

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = (string) ($usuarioSesion['rol'] ?? '');
$idUsuario = resolveSessionUserId($usuarioSesion ?? []);

if (!$usuarioSesion || !in_array($rol, ['admin', 'repartidor'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

$repVisibles = $rol === 'admin' ? null : rh_repartidores_visibles($pdo, $idUsuario);

function rh_repartidores_visibles(PDO $pdo, int $idUsuario): array
{
    $stmt = $pdo->prepare("SELECT id_repartidor FROM repartidores WHERE id_usuario = ? AND estado = 'activo'");
    $stmt->execute([$idUsuario]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function rh_sql_filtro_repartidor(?array $repVisibles, string $alias = 'h'): string
{
    if ($repVisibles === null) {
        return '';
    }
    if ($repVisibles === []) {
        return ' AND 1=0';
    }
    $ids = implode(',', array_map('intval', $repVisibles));
    return " AND {$alias}.id_repartidor IN ({$ids})";
}

function rh_id_repartidor_permitido(?array $repVisibles, int $idRepartidor): bool
{
    if ($idRepartidor <= 0) {
        return false;
    }
    if ($repVisibles === null) {
        return true;
    }
    return in_array($idRepartidor, $repVisibles, true);
}

function rh_horario_permitido(PDO $pdo, ?array $repVisibles, int $idHorario): bool
{
    if ($idHorario <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT id_repartidor FROM repartidores_horarios WHERE id_horario = ? LIMIT 1');
    $stmt->execute([$idHorario]);
    $idRep = (int) ($stmt->fetchColumn() ?: 0);
    return rh_id_repartidor_permitido($repVisibles, $idRep);
}

function rh_dias_validos(): array
{
    return ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
}

function rh_normalizar_hora_filtro(string $hora): string
{
    $hora = trim($hora);
    if ($hora === '') {
        return '';
    }
    if (preg_match('/^\d{2}:\d{2}$/', $hora)) {
        return $hora . ':00';
    }
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $hora)) {
        return $hora;
    }
    return '';
}

function rh_sql_nombre_repartidor(): string
{
    return "CONCAT(u.nombres, ' ', u.apellidos, IF(r.placa IS NOT NULL AND r.placa <> '', CONCAT(' (', r.placa, ')'), ''))";
}

/**
 * @return array{whereSql: string, params: array<string, mixed>, sinResultados: bool}
 */
function rh_build_list_filters(?array $repVisibles, array $get): array
{
    $where = ['1=1'];
    $params = [];

    if ($repVisibles === []) {
        return ['whereSql' => ' WHERE 1=0', 'params' => [], 'sinResultados' => true];
    }
    if ($repVisibles !== null) {
        $ph = implode(',', array_fill(0, count($repVisibles), '?'));
        $where[] = "h.id_repartidor IN ({$ph})";
        foreach ($repVisibles as $id) {
            $params[] = (int) $id;
        }
    }

    $idRepartidor = (int) ($get['id_repartidor'] ?? 0);
    if ($idRepartidor > 0 && rh_id_repartidor_permitido($repVisibles, $idRepartidor)) {
        $where[] = 'h.id_repartidor = ?';
        $params[] = $idRepartidor;
    }

    $dia = trim((string) ($get['dia_semana'] ?? ''));
    if ($dia !== '' && in_array($dia, rh_dias_validos(), true)) {
        $where[] = 'h.dia_semana = ?';
        $params[] = $dia;
    }

    $horaDesde = rh_normalizar_hora_filtro((string) ($get['hora_desde'] ?? ''));
    if ($horaDesde !== '') {
        $where[] = 'h.hora_fin >= ?';
        $params[] = $horaDesde;
    }

    $horaHasta = rh_normalizar_hora_filtro((string) ($get['hora_hasta'] ?? ''));
    if ($horaHasta !== '') {
        $where[] = 'h.hora_inicio <= ?';
        $params[] = $horaHasta;
    }

    $estado = trim((string) ($get['estado'] ?? ''));
    if ($estado !== '' && in_array($estado, ['activo', 'inactivo'], true)) {
        $where[] = 'h.estado = ?';
        $params[] = $estado;
    }

    return [
        'whereSql' => ' WHERE ' . implode(' AND ', $where),
        'params' => $params,
        'sinResultados' => false,
    ];
}

$action = $_REQUEST['action'] ?? 'list';

try {
    if ($action === 'list') {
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

        $filtros = rh_build_list_filters($repVisibles, $_GET);
        if ($filtros['sinResultados']) {
            echo json_encode([
                'ok' => true,
                'data' => [],
                'total_items' => 0,
                'per_page' => $perPage,
                'page' => 1,
                'total_pages' => 0,
                'pages' => 0,
                'current' => 1,
            ]);
            exit;
        }

        $nombreSql = rh_sql_nombre_repartidor();
        $diaOrderSql = "FIELD(h.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo')";
        $sortCol = (string) ($_GET['sort'] ?? 'dia_semana');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'dia_semana' => $diaOrderSql,
            'hora_inicio' => 'h.hora_inicio',
            'estado' => 'h.estado',
        ];
        if ($rol === 'admin') {
            $allowedSorts = ['nombre_repartidor' => $nombreSql] + $allowedSorts;
        }
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'dia_semana';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }
        $orderColSql = $allowedSorts[$sortCol];

        $countSql = "SELECT COUNT(*) FROM repartidores_horarios h
                     JOIN repartidores r ON h.id_repartidor = r.id_repartidor
                     JOIN usuario u ON r.id_usuario = u.id_usuario{$filtros['whereSql']}";
        $stmtCount = $pdo->prepare($countSql);
        $stmtCount->execute($filtros['params']);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT h.*, {$nombreSql} AS nombre_repartidor
                FROM repartidores_horarios h
                JOIN repartidores r ON h.id_repartidor = r.id_repartidor
                JOIN usuario u ON r.id_usuario = u.id_usuario
                {$filtros['whereSql']}
                ORDER BY {$orderColSql} {$sortDir}, h.id_horario ASC
                LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmtList = $pdo->prepare($sql);
        $stmtList->execute($filtros['params']);
        echo json_encode([
            'ok' => true,
            'data' => $stmtList->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    if ($action === 'get_maestros') {
        $nombreSql = rh_sql_nombre_repartidor();
        if ($repVisibles === null) {
            $repartidores = $pdo->query(
                "SELECT r.id_repartidor, {$nombreSql} AS nombre_repartidor
                 FROM repartidores r
                 JOIN usuario u ON r.id_usuario = u.id_usuario
                 WHERE r.estado = 'activo'
                 ORDER BY u.nombres ASC, u.apellidos ASC"
            )->fetchAll();
        } elseif ($repVisibles === []) {
            $repartidores = [];
        } else {
            $ids = implode(',', array_map('intval', $repVisibles));
            $repartidores = $pdo->query(
                "SELECT r.id_repartidor, {$nombreSql} AS nombre_repartidor
                 FROM repartidores r
                 JOIN usuario u ON r.id_usuario = u.id_usuario
                 WHERE r.estado = 'activo' AND r.id_repartidor IN ({$ids})
                 ORDER BY u.nombres ASC, u.apellidos ASC"
            )->fetchAll();
        }
        echo json_encode(['ok' => true, 'repartidores' => $repartidores, 'solo_propio' => $rol === 'repartidor']);
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id_horario'] ?? 0);
        $idRepartidor = (int) ($_POST['id_repartidor'] ?? 0);

        if (!rh_id_repartidor_permitido($repVisibles, $idRepartidor)) {
            echo json_encode(['ok' => false, 'msg' => 'No puede gestionar horarios de ese repartidor.']);
            exit;
        }

        if ($id > 0 && !rh_horario_permitido($pdo, $repVisibles, $id)) {
            echo json_encode(['ok' => false, 'msg' => 'Horario no autorizado.']);
            exit;
        }

        $params = [
            ':rep' => $idRepartidor,
            ':dia' => $_POST['dia_semana'],
            ':inicio' => $_POST['hora_inicio'],
            ':fin' => $_POST['hora_fin'],
            ':est' => $_POST['estado'],
        ];

        if ($id > 0) {
            $sql = 'UPDATE repartidores_horarios SET id_repartidor=:rep, dia_semana=:dia, hora_inicio=:inicio, hora_fin=:fin, estado=:est WHERE id_horario=:id';
            $params[':id'] = $id;
        } else {
            $sql = 'INSERT INTO repartidores_horarios (id_repartidor, dia_semana, hora_inicio, hora_fin, estado) VALUES (:rep, :dia, :inicio, :fin, :est)';
        }
        $pdo->prepare($sql)->execute($params);
        echo json_encode(['ok' => true, 'msg' => 'Horario guardado correctamente']);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id_horario'] ?? 0);
        if (!rh_horario_permitido($pdo, $repVisibles, $id)) {
            echo json_encode(['ok' => false, 'msg' => 'Horario no autorizado.']);
            exit;
        }
        $pdo->prepare('DELETE FROM repartidores_horarios WHERE id_horario = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Horario eliminado']);
        exit;
    }
} catch (Throwable $e) {
    security_json_error($e);
}
