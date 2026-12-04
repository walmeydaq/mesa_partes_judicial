<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
require_once __DIR__ . '/../includes/caja_access_helper.php';

admin_api_bootstrap([
    'auth' => 'menu',
    'menu_page' => 'caja',
]);
require_once __DIR__ . '/../../../includes/pagination_helper.php';

ob_start();

try {
    if (!isset($_SESSION['usuario'])) {
        throw new Exception('Sesión expirada.');
    }
    $usuarioSesion = $_SESSION['usuario'];
    $rolSesion = (string) ($usuarioSesion['rol'] ?? '');
    $idUsuarioSesion = resolveSessionUserId($usuarioSesion);
    if ($idUsuarioSesion <= 0) {
        throw new Exception('Sesión inválida.');
    }

    $action = $_REQUEST['action'] ?? '';

    if ($action === 'list_movimientos') {
        $id_caja = (int)($_GET['id_caja'] ?? 0);
        if ($id_caja <= 0) {
            throw new Exception('Caja no válida.');
        }

        $stmtC = $pdo->prepare(
            'SELECT c.*, u.nombres AS usuario_nombre, u.apellidos AS usuario_apellidos
             FROM cajas c
             INNER JOIN usuario u ON c.id_usuario = u.id_usuario
             WHERE c.id_caja = ?'
        );
        $stmtC->execute([$id_caja]);
        $caja = $stmtC->fetch(PDO::FETCH_ASSOC);
        if (!$caja) {
            throw new Exception('Caja no encontrada.');
        }
        if (!cajaUsuarioPuedeAccederCaja($pdo, $id_caja, $idUsuarioSesion, $rolSesion)) {
            throw new Exception('No autorizado para ver esta caja.');
        }

        $perPageAllowed = [15, 25, 50, 100];
        $resolvePer = static function (?int $requested) use ($perPageAllowed): int {
            return admin_pagination_allowed_per_page($requested, $perPageAllowed);
        };

        $perIngresos = $resolvePer(
            isset($_GET['per_page_ingresos']) && $_GET['per_page_ingresos'] !== ''
                ? (int) $_GET['per_page_ingresos']
                : (isset($_GET['per_page']) && $_GET['per_page'] !== '' ? (int) $_GET['per_page'] : null)
        );
        $perEgresos = $resolvePer(
            isset($_GET['per_page_egresos']) && $_GET['per_page_egresos'] !== ''
                ? (int) $_GET['per_page_egresos']
                : (isset($_GET['per_page']) && $_GET['per_page'] !== '' ? (int) $_GET['per_page'] : null)
        );
        $pageIngresos = isset($_GET['page_ingresos']) ? max(1, (int) $_GET['page_ingresos']) : 1;
        $pageEgresos = isset($_GET['page_egresos']) ? max(1, (int) $_GET['page_egresos']) : 1;
        $q = trim((string) ($_GET['q'] ?? ''));

        $resolveSort = static function (string $prefix): array {
            $sortCol = (string) ($_GET['sort_' . $prefix] ?? $_GET['sort'] ?? 'fecha_operacion');
            $sortDir = strtoupper((string) ($_GET['dir_' . $prefix] ?? $_GET['dir'] ?? 'DESC'));
            $allowedSorts = [
                'fecha_operacion' => 'COALESCE(m.fecha_operacion, m.fecha_registro)',
                'categoria' => 't.nombre',
                'metodo' => 'mp.nombre',
                'monto' => 'm.monto',
                'doc_referencia' => 'm.doc_referencia',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'fecha_operacion';
            }
            if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
                $sortDir = 'DESC';
            }
            return [$allowedSorts[$sortCol] . ' ' . $sortDir . ', m.id_movimiento ASC', $sortCol, $sortDir];
        };

        [$orderIngresos] = $resolveSort('ingresos');
        [$orderEgresos] = $resolveSort('egresos');

        $searchSql = '';
        $searchParams = [];
        if ($q !== '') {
            $searchSql = ' AND (t.nombre LIKE ? OR mp.nombre LIKE ? OR m.doc_referencia LIKE ? OR m.motivo LIKE ?) ';
            $like = '%' . $q . '%';
            $searchParams = [$like, $like, $like, $like];
        }

        $baseFrom = ' FROM caja_movimientos m
                 LEFT JOIN caja_movimientos_tipos t ON m.id_movimiento_tipo = t.id_movimiento_tipo
                 LEFT JOIN metodos_pago mp ON m.id_metodo_pago = mp.id_metodo_pago
                 LEFT JOIN atenciones a ON m.origen = \'atenciones\' AND m.id_referencia = a.id_atencion
                 WHERE m.id_caja = ? AND m.estado_movimiento = \'activo\'' . $searchSql;

        $selectCols = 'SELECT m.id_movimiento, m.id_caja, m.tipo, m.monto, m.doc_referencia, m.fecha_operacion,
                        m.fecha_registro, m.origen, m.id_referencia, m.motivo, m.estado_movimiento,
                        t.nombre AS categoria, mp.nombre AS metodo,
                        a.id_atencion AS atencion_id, a.serie_doc AS atencion_serie, a.num_doc AS atencion_num';

        $fetchPaginated = static function (
            PDO $pdo,
            string $tipo,
            int $idCaja,
            int $page,
            int $perPage,
            string $baseFrom,
            string $selectCols,
            string $orderBy,
            array $searchParams
        ): array {
            $whereTipo = $baseFrom . ' AND m.tipo = ?';
            $countParams = array_merge([$idCaja], $searchParams, [$tipo]);
            $stmtCount = $pdo->prepare('SELECT COUNT(*)' . $whereTipo);
            $stmtCount->execute($countParams);
            $totalItems = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($page, $perPage, $totalItems);

            $sql = $selectCols . $whereTipo
                . ' ORDER BY ' . $orderBy
                . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($countParams);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'rows' => array_map('enrichRowDoc', $rows),
                'page' => $meta['page'],
                'per_page' => $meta['per_page'],
                'total_items' => $meta['total_items'],
                'total_pages' => $meta['total_pages'],
            ];
        };

        $ingresosBlock = $fetchPaginated($pdo, 'ingreso', $id_caja, $pageIngresos, $perIngresos, $baseFrom, $selectCols, $orderIngresos, $searchParams);
        $egresosBlock = $fetchPaginated($pdo, 'egreso', $id_caja, $pageEgresos, $perEgresos, $baseFrom, $selectCols, $orderEgresos, $searchParams);

        $stmtSumIng = $pdo->prepare(
            "SELECT COALESCE(SUM(monto), 0) FROM caja_movimientos
             WHERE id_caja = ? AND estado_movimiento = 'activo' AND tipo = 'ingreso'"
        );
        $stmtSumIng->execute([$id_caja]);
        $subtotalIngresos = (float) $stmtSumIng->fetchColumn();

        $stmtSumEgr = $pdo->prepare(
            "SELECT COALESCE(SUM(monto), 0) FROM caja_movimientos
             WHERE id_caja = ? AND estado_movimiento = 'activo' AND tipo = 'egreso'"
        );
        $stmtSumEgr->execute([$id_caja]);
        $subtotalEgresos = (float) $stmtSumEgr->fetchColumn();

        ob_clean();
        echo json_encode([
            'ok' => true,
            'caja' => $caja,
            'ingresos' => $ingresosBlock['rows'],
            'egresos' => $egresosBlock['rows'],
            'subtotal_ingresos' => $subtotalIngresos,
            'subtotal_egresos' => $subtotalEgresos,
            'page_ingresos' => $ingresosBlock['page'],
            'per_page_ingresos' => $ingresosBlock['per_page'],
            'total_items_ingresos' => $ingresosBlock['total_items'],
            'total_pages_ingresos' => $ingresosBlock['total_pages'],
            'page_egresos' => $egresosBlock['page'],
            'per_page_egresos' => $egresosBlock['per_page'],
            'total_items_egresos' => $egresosBlock['total_items'],
            'total_pages_egresos' => $egresosBlock['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'extornar_movimiento') {
        $id_movimiento = (int)($_POST['id_movimiento'] ?? 0);
        $id_caja_post = (int)($_POST['id_caja'] ?? 0);
        if ($id_movimiento <= 0 || $id_caja_post <= 0) {
            throw new Exception('Datos incompletos.');
        }

        $pdo->beginTransaction();

        $stmtM = $pdo->prepare(
            'SELECT * FROM caja_movimientos WHERE id_movimiento = ? FOR UPDATE'
        );
        $stmtM->execute([$id_movimiento]);
        $mov = $stmtM->fetch(PDO::FETCH_ASSOC);
        if (!$mov) {
            $pdo->rollBack();
            throw new Exception('Movimiento no encontrado.');
        }
        if ((int)$mov['id_caja'] !== $id_caja_post) {
            $pdo->rollBack();
            throw new Exception('La caja no coincide con el movimiento.');
        }
        if ($mov['estado_movimiento'] !== 'activo') {
            $pdo->rollBack();
            throw new Exception('El movimiento ya no está activo.');
        }
        if (!cajaUsuarioPuedeAccederCaja($pdo, $id_caja_post, $idUsuarioSesion, $rolSesion)) {
            $pdo->rollBack();
            throw new Exception('No autorizado para operar esta caja.');
        }

        $stmtCaja = $pdo->prepare('SELECT estado FROM cajas WHERE id_caja = ? FOR UPDATE');
        $stmtCaja->execute([$id_caja_post]);
        $estadoCaja = $stmtCaja->fetchColumn();
        if ($estadoCaja !== 'aperturado') {
            $pdo->rollBack();
            throw new Exception('Solo se puede extornar con la caja abierta.');
        }

        $pdo->prepare(
            'UPDATE caja_movimientos SET estado_movimiento = \'extornado\' WHERE id_movimiento = ?'
        )->execute([$id_movimiento]);

        if (
            $mov['origen'] === 'atenciones'
            && $mov['id_referencia'] !== null
            && $mov['tipo'] === 'ingreso'
        ) {
            $id_at = (int)$mov['id_referencia'];
            $monto = (float)$mov['monto'];
            $pdo->prepare('UPDATE atenciones SET saldo = saldo + ? WHERE id_atencion = ?')
                ->execute([$monto, $id_at]);
            $pdo->prepare(
                'UPDATE atenciones SET estado_pago = IF(saldo <= 0.01, \'pagado\', \'pendiente\') WHERE id_atencion = ?'
            )->execute([$id_at]);
        }

        $pdo->commit();
        ob_clean();
        echo json_encode(['ok' => true, 'msg' => 'Movimiento extornado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new Exception('Acción no válida.');
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    ob_clean();
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

/**
 * @param array<string,mixed> $r
 * @return array<string,mixed>
 */
function enrichRowDoc(array $r): array
{
    $r['doc_etiqueta'] = null;
    $r['doc_url'] = null;
    $origen = (string) ($r['origen'] ?? '');
    $docRef = trim((string) ($r['doc_referencia'] ?? ''));

    if (!empty($r['atencion_id'])) {
        $serie = $r['atencion_serie'] ?? '';
        $num = $r['atencion_num'] ?? '';
        $r['doc_etiqueta'] = trim($serie . '-' . $num, '-');
        if ($r['doc_etiqueta'] === '') {
            $r['doc_etiqueta'] = 'AT #' . $r['atencion_id'];
        }
        $r['doc_url'] = '/admin/atenciones/imprimir/imprimir_atencion?id=' . (int) $r['atencion_id'];
    } elseif ($origen === 'venta' && !empty($r['id_referencia'])) {
        $r['doc_etiqueta'] = $docRef !== '' ? $docRef : ('Venta #' . (int) $r['id_referencia']);
        $r['doc_url'] = '/admin/ventas';
    } elseif ($origen === 'pedido' && !empty($r['id_referencia'])) {
        $r['doc_etiqueta'] = $docRef !== '' ? $docRef : ('Pedido #' . (int) $r['id_referencia']);
    } elseif ($docRef !== '') {
        $r['doc_etiqueta'] = $docRef;
    } elseif ($r['id_referencia'] !== null && $r['id_referencia'] !== '') {
        $r['doc_etiqueta'] = ($origen !== '' ? $origen . ' #' : '#') . $r['id_referencia'];
    }
    return $r;
}
