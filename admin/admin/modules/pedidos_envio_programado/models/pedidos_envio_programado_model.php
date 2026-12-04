<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = (string) ($usuarioSesion['rol'] ?? '');
if (!$usuarioSesion || $rol !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso solo para administradores.']);
    exit;
}

require_once __DIR__ . '/../../../../includes/pedido_delivery_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

$idAdmin = (int) ($usuarioSesion['id'] ?? $usuarioSesion['id_usuario'] ?? 0);
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'list');

function envio_prog_sql_pedidos(): string
{
    return "SELECT p.id_pedido, p.estado, p.pago_estado, p.total, p.direccion_envio,
                   p.distancia_km, p.fecha_pedido, p.hora_recojo_programada,
                   p.id_repartidor, p.id_envio_lote, p.requiere_confirmacion,
                   COALESCE(NULLIF(TRIM(CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,''))), ''), c.nombres_razon, '—') AS cliente,
                   COALESCE(NULLIF(TRIM(u.whatsapp), ''), c.celular) AS cliente_celular,
                   CONCAT(IFNULL(ur.nombres,''),' ',IFNULL(ur.apellidos,'')) AS repartidor_nombre,
                   r.placa AS repartidor_placa
              FROM pedido p
              LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
              LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
              LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
              LEFT JOIN usuario ur ON ur.id_usuario = r.id_usuario";
}

function envio_prog_filtro_elegibles(): string
{
    return "p.tipo_entrega = 'delivery'
            AND p.requiere_confirmacion = 0
            AND p.pago_estado = 'pagado'
            AND p.estado NOT IN ('cancelado','entregado')";
}

try {
    if ($action === 'repartidores') {
        $stmt = $pdo->query(
            "SELECT r.id_repartidor, r.placa, r.estado_logistico,
                    CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS nombre,
                    v.nombre AS vehiculo_nombre, v.predeterminado
               FROM repartidores r
               LEFT JOIN usuario u ON u.id_usuario = r.id_usuario
               LEFT JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo
              WHERE r.estado = 'activo'
              ORDER BY v.predeterminado DESC, r.id_repartidor ASC"
        );
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $idPred = pedido_delivery_resolver_repartidor_predeterminado($pdo);
        echo json_encode([
            'ok' => true,
            'repartidores' => $rows,
            'id_repartidor_predeterminado' => $idPred,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'list') {
        $modo = (string) ($_GET['modo'] ?? 'pendiente');
        $idRep = (int) ($_GET['id_repartidor'] ?? 0);
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $lotePerPage = admin_pagination_allowed_per_page(
            isset($_GET['lote_per_page']) ? (int) $_GET['lote_per_page'] : null
        );
        $lotePageReq = isset($_GET['lote_page']) ? max(1, (int) $_GET['lote_page']) : 1;

        $cond = envio_prog_filtro_elegibles();
        if ($modo === 'programado') {
            $cond .= ' AND p.hora_recojo_programada IS NOT NULL';
        } else {
            $cond .= ' AND (p.hora_recojo_programada IS NULL OR p.id_envio_lote IS NULL)';
        }
        if ($idRep > 0) {
            $cond .= ' AND (p.id_repartidor IS NULL OR p.id_repartidor = ' . $idRep . ')';
        }

        $stmtCountPed = $pdo->query("SELECT COUNT(*) FROM pedido p WHERE $cond");
        $totalPedidos = (int) ($stmtCountPed->fetchColumn() ?: 0);
        $metaPed = admin_pagination_meta($pageReq, $perPage, $totalPedidos);
        $limitPed = $metaPed['per_page'];
        $offsetPed = $metaPed['offset'];

        $sql = envio_prog_sql_pedidos() . " WHERE $cond ORDER BY p.fecha_pedido ASC LIMIT $limitPed OFFSET $offsetPed";
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $loteCountSql = "SELECT COUNT(*) FROM (
            SELECT l.id_lote
               FROM pedido_envio_lote l
              WHERE l.estado IN ('programado','en_curso')
              GROUP BY l.id_lote
        ) AS lotes_cnt";
        $totalLotes = (int) ($pdo->query($loteCountSql)->fetchColumn() ?: 0);
        $metaLote = admin_pagination_meta($lotePageReq, $lotePerPage, $totalLotes);
        $limitLote = $metaLote['per_page'];
        $offsetLote = $metaLote['offset'];

        $stmtL = $pdo->query(
            "SELECT l.id_lote, l.id_repartidor, l.hora_salida_programada, l.observacion,
                    l.estado, l.fecha_registro,
                    COUNT(p.id_pedido) AS cant_pedidos,
                    CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS repartidor_nombre,
                    r.placa
               FROM pedido_envio_lote l
               LEFT JOIN pedido p ON p.id_envio_lote = l.id_lote
               LEFT JOIN repartidores r ON r.id_repartidor = l.id_repartidor
               LEFT JOIN usuario u ON u.id_usuario = r.id_usuario
              WHERE l.estado IN ('programado','en_curso')
              GROUP BY l.id_lote
              ORDER BY l.hora_salida_programada ASC, l.id_lote DESC
              LIMIT $limitLote OFFSET $offsetLote"
        );
        $lotes = $stmtL ? $stmtL->fetchAll(PDO::FETCH_ASSOC) : [];

        echo json_encode([
            'ok' => true,
            'pedidos' => $rows,
            'lotes' => $lotes,
            'page' => $metaPed['page'],
            'per_page' => $metaPed['per_page'],
            'total_items' => $metaPed['total_items'],
            'total_pages' => $metaPed['total_pages'],
            'lote_page' => $metaLote['page'],
            'lote_per_page' => $metaLote['per_page'],
            'lote_total_items' => $metaLote['total_items'],
            'lote_total_pages' => $metaLote['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'programar_lote') {
        $idsRaw = $_POST['ids_pedidos'] ?? '';
        $ids = [];
        if (is_array($idsRaw)) {
            $ids = array_map('intval', $idsRaw);
        } else {
            foreach (explode(',', (string) $idsRaw) as $p) {
                $n = (int) trim($p);
                if ($n > 0) {
                    $ids[] = $n;
                }
            }
        }
        $ids = array_values(array_unique(array_filter($ids, static fn ($x) => $x > 0)));
        if (empty($ids)) {
            throw new InvalidArgumentException('Selecciona al menos un pedido.');
        }

        $idRep = (int) ($_POST['id_repartidor'] ?? 0);
        if ($idRep <= 0) {
            $idRep = (int) (pedido_delivery_resolver_repartidor_predeterminado($pdo) ?? 0);
        }
        if ($idRep <= 0) {
            throw new RuntimeException('No hay repartidor disponible para asignar.');
        }

        $hora = trim((string) ($_POST['hora_salida'] ?? ''));
        if ($hora === '') {
            throw new InvalidArgumentException('Indica la hora de salida / recojo programada.');
        }
        $dt = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $hora)));
        $obs = trim((string) ($_POST['observacion'] ?? ''));
        if (strlen($obs) > 500) {
            throw new InvalidArgumentException('La observación no puede superar 500 caracteres.');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                "INSERT INTO pedido_envio_lote (id_repartidor, hora_salida_programada, observacion, id_usuario, estado)
                 VALUES (?, ?, ?, ?, 'programado')"
            )->execute([$idRep, $dt, $obs !== '' ? $obs : null, $idAdmin > 0 ? $idAdmin : null]);
            $idLote = (int) $pdo->lastInsertId();

            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare(
                "SELECT id_pedido, tipo_entrega, requiere_confirmacion, pago_estado, estado, id_repartidor
                   FROM pedido
                  WHERE id_pedido IN ($ph)
                  FOR UPDATE"
            );
            $stmt->execute($ids);
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($pedidos) !== count($ids)) {
                throw new RuntimeException('Algunos pedidos no existen.');
            }

            foreach ($pedidos as $ped) {
                if ((string) $ped['tipo_entrega'] !== 'delivery') {
                    throw new RuntimeException('Pedido #' . $ped['id_pedido'] . ' no es delivery.');
                }
                if ((int) ($ped['requiere_confirmacion'] ?? 0) !== 0) {
                    throw new RuntimeException('Pedido #' . $ped['id_pedido'] . ' requiere confirmación manual.');
                }
                if ((string) $ped['pago_estado'] !== 'pagado') {
                    throw new RuntimeException('Pedido #' . $ped['id_pedido'] . ' sin pago aprobado.');
                }
                if (in_array((string) $ped['estado'], ['cancelado', 'entregado'], true)) {
                    throw new RuntimeException('Pedido #' . $ped['id_pedido'] . ' no puede programarse.');
                }
            }

            foreach ($ids as $idPedido) {
                $resAsig = pedido_delivery_asignar_repartidor(
                    $pdo,
                    $idPedido,
                    $idRep,
                    $idAdmin,
                    'Asignado en lote de envío #' . $idLote
                );
                if (!$resAsig['ok']) {
                    throw new RuntimeException($resAsig['msg']);
                }
                $pdo->prepare(
                    "UPDATE pedido
                        SET hora_recojo_programada = ?, id_envio_lote = ?
                      WHERE id_pedido = ?"
                )->execute([$dt, $idLote, $idPedido]);
            }

            $pdo->commit();
            echo json_encode([
                'ok' => true,
                'msg' => 'Lote #' . $idLote . ' programado con ' . count($ids) . ' pedido(s).',
                'id_lote' => $idLote,
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
