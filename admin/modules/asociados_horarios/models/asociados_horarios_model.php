<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'roles',
  'roles' => 
  array (
    0 => 'admin',
    1 => 'asociado',
  ),
));

require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../includes/authz_menu.php';

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = (string) ($usuarioSesion['rol'] ?? '');
$idUsuario = resolveSessionUserId($usuarioSesion ?? []);

if (!$usuarioSesion || !in_array($rol, ['admin', 'asociado'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

$asocVisibles = $rol === 'admin' ? null : ah_asociados_visibles($pdo, $idUsuario);

function ah_asociados_visibles(PDO $pdo, int $idUsuario): array
{
    $stmt = $pdo->prepare("SELECT id_asociado FROM asociados WHERE id_usuario = ? AND estado = 'activo'");
    $stmt->execute([$idUsuario]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function ah_sql_filtro_asociado(?array $asocVisibles, string $alias = 'h'): string
{
    if ($asocVisibles === null) {
        return '';
    }
    if ($asocVisibles === []) {
        return ' AND 1=0';
    }
    $ids = implode(',', array_map('intval', $asocVisibles));
    return " AND {$alias}.id_asociado IN ({$ids})";
}

function ah_id_asociado_permitido(?array $asocVisibles, int $idAsociado): bool
{
    if ($idAsociado <= 0) {
        return false;
    }
    if ($asocVisibles === null) {
        return true;
    }
    return in_array($idAsociado, $asocVisibles, true);
}

function ah_horario_permitido(PDO $pdo, ?array $asocVisibles, int $idHorario): bool
{
    if ($idHorario <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT id_asociado FROM asociados_horarios WHERE id_horario = ? LIMIT 1');
    $stmt->execute([$idHorario]);
    $idAsoc = (int) ($stmt->fetchColumn() ?: 0);
    return ah_id_asociado_permitido($asocVisibles, $idAsoc);
}

function ah_dias_validos(): array
{
    return ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
}

function ah_normalizar_hora_filtro(string $hora): string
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

/**
 * @return array{whereSql: string, params: array<string, mixed>, sinResultados: bool}
 */
function ah_build_list_filters(?array $asocVisibles, array $get): array
{
    $where = ['1=1'];
    $params = [];

    if ($asocVisibles === []) {
        return ['whereSql' => ' WHERE 1=0', 'params' => [], 'sinResultados' => true];
    }
    if ($asocVisibles !== null) {
        $ph = implode(',', array_fill(0, count($asocVisibles), '?'));
        $where[] = "h.id_asociado IN ({$ph})";
        foreach ($asocVisibles as $id) {
            $params[] = (int) $id;
        }
    }

    $idAsociado = (int) ($get['id_asociado'] ?? 0);
    if ($idAsociado > 0 && ah_id_asociado_permitido($asocVisibles, $idAsociado)) {
        $where[] = 'h.id_asociado = ?';
        $params[] = $idAsociado;
    }

    $dia = trim((string) ($get['dia_semana'] ?? ''));
    if ($dia !== '' && in_array($dia, ah_dias_validos(), true)) {
        $where[] = 'h.dia_semana = ?';
        $params[] = $dia;
    }

    $horaDesde = ah_normalizar_hora_filtro((string) ($get['hora_desde'] ?? ''));
    if ($horaDesde !== '') {
        $where[] = 'h.hora_fin >= ?';
        $params[] = $horaDesde;
    }

    $horaHasta = ah_normalizar_hora_filtro((string) ($get['hora_hasta'] ?? ''));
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

        $filtros = ah_build_list_filters($asocVisibles, $_GET);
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

        $diaOrderSql = "FIELD(h.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo')";
        $sortCol = (string) ($_GET['sort'] ?? 'dia_semana');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'dia_semana' => $diaOrderSql,
            'hora_inicio' => 'h.hora_inicio',
            'estado' => 'h.estado',
        ];
        if ($rol === 'admin') {
            $allowedSorts = ['nombre_asociado' => 'a.nombre_comercial'] + $allowedSorts;
        }
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'dia_semana';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }
        $orderColSql = $allowedSorts[$sortCol];

        $countSql = "SELECT COUNT(*) FROM asociados_horarios h JOIN asociados a ON h.id_asociado = a.id_asociado{$filtros['whereSql']}";
        $stmtCount = $pdo->prepare($countSql);
        $stmtCount->execute($filtros['params']);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT h.*, a.nombre_comercial AS nombre_asociado
                FROM asociados_horarios h 
                JOIN asociados a ON h.id_asociado = a.id_asociado 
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
        if ($asocVisibles === null) {
            $asociados = $pdo->query("SELECT id_asociado, nombre_comercial FROM asociados WHERE estado='activo' ORDER BY nombre_comercial ASC")->fetchAll();
        } elseif ($asocVisibles === []) {
            $asociados = [];
        } else {
            $ids = implode(',', array_map('intval', $asocVisibles));
            $asociados = $pdo->query("SELECT id_asociado, nombre_comercial FROM asociados WHERE estado='activo' AND id_asociado IN ({$ids}) ORDER BY nombre_comercial ASC")->fetchAll();
        }
        echo json_encode(['ok' => true, 'asociados' => $asociados, 'solo_propio' => $rol === 'asociado']);
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id_horario'] ?? 0);
        $idAsociado = (int) ($_POST['id_asociado'] ?? 0);

        if (!ah_id_asociado_permitido($asocVisibles, $idAsociado)) {
            echo json_encode(['ok' => false, 'msg' => 'No puede gestionar horarios de ese asociado.']);
            exit;
        }

        if ($id > 0 && !ah_horario_permitido($pdo, $asocVisibles, $id)) {
            echo json_encode(['ok' => false, 'msg' => 'Horario no autorizado.']);
            exit;
        }

        $params = [
            ':asoc' => $idAsociado,
            ':dia' => $_POST['dia_semana'],
            ':inicio' => $_POST['hora_inicio'],
            ':fin' => $_POST['hora_fin'],
            ':est' => $_POST['estado'],
        ];

        if ($id > 0) {
            $sql = 'UPDATE asociados_horarios SET id_asociado=:asoc, dia_semana=:dia, hora_inicio=:inicio, hora_fin=:fin, estado=:est WHERE id_horario=:id';
            $params[':id'] = $id;
        } else {
            $sql = 'INSERT INTO asociados_horarios (id_asociado, dia_semana, hora_inicio, hora_fin, estado) VALUES (:asoc, :dia, :inicio, :fin, :est)';
        }
        $pdo->prepare($sql)->execute($params);
        echo json_encode(['ok' => true, 'msg' => 'Horario guardado correctamente']);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id_horario'] ?? 0);
        if (!ah_horario_permitido($pdo, $asocVisibles, $id)) {
            echo json_encode(['ok' => false, 'msg' => 'Horario no autorizado.']);
            exit;
        }
        $pdo->prepare('DELETE FROM asociados_horarios WHERE id_horario = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Horario eliminado']);
        exit;
    }
} catch (Throwable $e) {
    security_json_error($e);
}
