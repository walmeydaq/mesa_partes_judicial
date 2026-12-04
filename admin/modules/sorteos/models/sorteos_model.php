<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../../includes/sorteo_ticket_helper.php';
require_once __DIR__ . '/../../../../includes/sorteos_media_helper.php';
require_once __DIR__ . '/../../../../includes/image_upload_helper.php';
require_once __DIR__ . '/../../../../includes/cache_helper.php';

function sorteos_procesar_imagen(array $file, string $relDir, string $prefix, int $maxAncho = 1000): string
{
    $res = image_upload_procesar($file, $relDir, $prefix, $maxAncho);
    if (!$res['ok']) {
        throw new Exception($res['msg']);
    }
    return (string) $res['db_url'];
}

function sorteos_listar_invalidar_cache(): void
{
    cache_delete('sorteos_listar:v1');
}

    $action = $_REQUEST['action'] ?? '';

    try {
        // --- 1. LISTAR SORTEOS ---
        if ($action === 'list') {
            require_once __DIR__ . '/../../../includes/pagination_helper.php';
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

            $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
            $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
            $allowedCols = ['titulo', 'fecha_inicio', 'fecha_fin', 'estado', 'total_participantes', 'total_pendientes', 'id_sorteo'];
            $sortCol = (string) ($_GET['sort'] ?? 'fecha_fin');
            $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
            if (!in_array($sortCol, $allowedCols, true)) {
                $sortCol = 'fecha_fin';
            }
            if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
                $sortDir = 'DESC';
            }

            $where = '1=1';
            $params = [];
            if ($busqueda !== '') {
                $where .= ' AND s.titulo LIKE :q';
                $params[':q'] = '%' . $busqueda . '%';
            }
            if ($estadoFiltro !== '' && in_array($estadoFiltro, ['pendiente', 'activo', 'finalizado', 'inactivo', 'rechazado'], true)) {
                $where .= ' AND s.estado = :estado';
                $params[':estado'] = $estadoFiltro;
            }

            $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM sorteos s WHERE $where");
            $stmtTot->execute($params);
            $totalItems = (int) $stmtTot->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

            $orderCol = $sortCol;
            if (in_array($sortCol, ['total_participantes', 'total_pendientes'], true)) {
                $orderCol = $sortCol;
            } elseif ($sortCol === 'id_sorteo') {
                $orderCol = 's.id_sorteo';
            } else {
                $orderCol = 's.' . $sortCol;
            }

            $sql = "SELECT 
                        s.*,
                        a.nombre_comercial AS afiliado_nombre,
                        TRIM(CONCAT(COALESCE(u.nombres,''), ' ', COALESCE(u.apellidos,''))) AS publicador_nombre,
                        (SELECT COUNT(*) FROM sorteo_participaciones p WHERE p.id_sorteo = s.id_sorteo) as total_participantes,
                        (SELECT COUNT(*) FROM sorteo_participaciones p WHERE p.id_sorteo = s.id_sorteo AND p.estado = 'pendiente') as total_pendientes
                    FROM sorteos s
                    LEFT JOIN directorio_afiliados a ON a.id_afiliado = s.id_afiliado
                    LEFT JOIN usuario u ON u.id_usuario = s.id_usuario
                    WHERE $where
                    ORDER BY $orderCol $sortDir
                    LIMIT " . (int) $meta['per_page'] . " OFFSET " . (int) $meta['offset'];

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode([
                'ok' => true,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'total_items' => $meta['total_items'],
                'per_page' => $meta['per_page'],
                'page' => $meta['page'],
                'total_pages' => $meta['total_pages'],
                'pages' => $meta['total_pages'],
                'current' => $meta['page'],
            ]);
            exit;
        }

        if ($action === 'get') {
            $id = (int) ($_GET['id_sorteo'] ?? 0);
            $sorteo = sorteo_obtener_por_id($pdo, $id);
            if (!$sorteo) {
                echo json_encode(['ok' => false, 'msg' => 'Sorteo no encontrado']);
                exit;
            }
            $stmtA = $pdo->prepare('SELECT id_asociado FROM sorteo_asociados WHERE id_sorteo = ?');
            $stmtA->execute([$id]);
            $sorteo['asociados_ids'] = array_map('intval', $stmtA->fetchAll(PDO::FETCH_COLUMN));
            $stmtP = $pdo->prepare('SELECT id_premio, nombre, orden FROM sorteo_premios WHERE id_sorteo = ? AND estado = ? ORDER BY orden ASC, id_premio ASC');
            $stmtP->execute([$id, 'activo']);
            $sorteo['premios'] = $stmtP->fetchAll(PDO::FETCH_ASSOC);
            $asociados = $pdo->query("SELECT id_asociado, nombre_comercial FROM asociados WHERE estado = 'activo' ORDER BY nombre_comercial")->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['ok' => true, 'sorteo' => $sorteo, 'asociados_lista' => $asociados]);
            exit;
        }

        // --- 2. GUARDAR / EDITAR SORTEO ---
        if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id_sorteo'] ?? 0);
            $esNuevoSorteo = ($id === 0);
            $estadoAnterior = '';
            if (!$esNuevoSorteo) {
                $prev = sorteo_obtener_por_id($pdo, $id);
                $estadoAnterior = (string) ($prev['estado'] ?? '');
            }
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $fecha_inicio = $_POST['fecha_inicio'] ?? '';
            $fecha_fin = $_POST['fecha_fin'] ?? '';
            $precio_ticket = (float)($_POST['precio_ticket'] ?? 0);
            $monto_min_boleta = (float)($_POST['monto_min_boleta'] ?? 0);
            $estado = $_POST['estado'] ?? 'activo';
            if (!in_array($estado, ['pendiente', 'activo', 'finalizado', 'inactivo', 'rechazado'], true)) {
                $estado = 'activo';
            }
            $numero_incial = (int)($_POST['numero_inicial'] ?? 1);
            $tipoCalculo = ($_POST['tipo_calculo_ticket'] ?? '') === 'por_compra_total' ? 'por_compra_total' : 'por_acumulado_monto';
            $es_acumulable = $tipoCalculo === 'por_acumulado_monto' ? 1 : 0;
            $modPedidoTienda = isset($_POST['mod_pedido_tienda']) ? 1 : 0;
            $modCompraTickets = isset($_POST['mod_compra_tickets']) ? 1 : 0;
            $modPedidoDelivery = isset($_POST['mod_pedido_delivery']) ? 1 : 0;
            $modGratis = isset($_POST['mod_gratis']) ? 1 : 0;
            $modProductosAsociado = isset($_POST['mod_productos_asociado']) ? 1 : 0;
            $gratisMax = max(1, (int) ($_POST['gratis_max_tickets_usuario'] ?? 1));
            $gratisAuto = isset($_POST['gratis_aprobacion_auto']) ? 1 : 0;
            $incluyeDelivery = isset($_POST['incluye_delivery']) ? 1 : 0;
            $requiereConf = isset($_POST['requiere_confirmacion_ticket']) ? 1 : 0;
            $msgWsp = trim($_POST['mensaje_whatsapp_confirmacion'] ?? '');
            $premiosJson = $_POST['premios_json'] ?? '[]';
            $asociadosIds = $_POST['asociados_ids'] ?? [];

            if (empty($titulo) || empty($fecha_inicio) || empty($fecha_fin)) {
                echo json_encode(['ok' => false, 'msg' => 'Complete los campos obligatorios']);
                exit;
            }

            $token = strtoupper(substr(md5(uniqid()), 0, 8));
            $pdo->beginTransaction();
            try {
                if ($id === 0) {
                    $sql = "INSERT INTO sorteos (titulo, descripcion, fecha_inicio, fecha_fin, precio_ticket, monto_min_boleta,
                        es_acumulable, url_imagen_banner, estado, token_unico, numero_incial,
                        mod_pedido_tienda, mod_compra_tickets, mod_pedido_delivery, mod_gratis, gratis_max_tickets_usuario,
                        gratis_aprobacion_auto, mod_productos_asociado, tipo_calculo_ticket, incluye_delivery,
                        requiere_confirmacion_ticket, mensaje_whatsapp_confirmacion)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $params = [$titulo, $descripcion, $fecha_inicio, $fecha_fin, $precio_ticket, $monto_min_boleta, $es_acumulable,
                        sorteos_media_default_banner(), $estado, $token, $numero_incial,
                        $modPedidoTienda, $modCompraTickets, $modPedidoDelivery, $modGratis, $gratisMax, $gratisAuto,
                        $modProductosAsociado, $tipoCalculo, $incluyeDelivery, $requiereConf, $msgWsp !== '' ? $msgWsp : null];
                    $pdo->prepare($sql)->execute($params);
                    $id = (int) $pdo->lastInsertId();
                    if (isset($_FILES['imagen_banner']) && $_FILES['imagen_banner']['error'] === UPLOAD_ERR_OK) {
                        $rutaBanner = sorteos_procesar_imagen($_FILES['imagen_banner'], sorteos_media_path('banners'), 'ban_' . $id . '_', 1000);
                        $pdo->prepare('UPDATE sorteos SET url_imagen_banner = ? WHERE id_sorteo = ?')->execute([$rutaBanner, $id]);
                    }
                } else {
                    $sql = "UPDATE sorteos SET titulo=?, descripcion=?, fecha_inicio=?, fecha_fin=?, precio_ticket=?, monto_min_boleta=?,
                        es_acumulable=?, estado=?, numero_incial=?, mod_pedido_tienda=?, mod_compra_tickets=?, mod_pedido_delivery=?,
                        mod_gratis=?, gratis_max_tickets_usuario=?, gratis_aprobacion_auto=?, mod_productos_asociado=?,
                        tipo_calculo_ticket=?, incluye_delivery=?, requiere_confirmacion_ticket=?, mensaje_whatsapp_confirmacion=?";
                    $params = [$titulo, $descripcion, $fecha_inicio, $fecha_fin, $precio_ticket, $monto_min_boleta, $es_acumulable,
                        $estado, $numero_incial, $modPedidoTienda, $modCompraTickets, $modPedidoDelivery, $modGratis, $gratisMax,
                        $gratisAuto, $modProductosAsociado, $tipoCalculo, $incluyeDelivery, $requiereConf, $msgWsp !== '' ? $msgWsp : null];
                    if (isset($_FILES['imagen_banner']) && $_FILES['imagen_banner']['error'] === UPLOAD_ERR_OK) {
                        $rutaBanner = sorteos_procesar_imagen($_FILES['imagen_banner'], sorteos_media_path('banners'), 'ban_' . $id . '_', 1000);
                        $sql .= ', url_imagen_banner=?';
                        $params[] = $rutaBanner;
                    }
                    $sql .= ' WHERE id_sorteo=?';
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);
                }

                $pdo->prepare('DELETE FROM sorteo_asociados WHERE id_sorteo = ?')->execute([$id]);
                if (is_array($asociadosIds)) {
                    $insA = $pdo->prepare('INSERT INTO sorteo_asociados (id_sorteo, id_asociado) VALUES (?, ?)');
                    foreach ($asociadosIds as $idA) {
                        $idA = (int) $idA;
                        if ($idA > 0) {
                            $insA->execute([$id, $idA]);
                        }
                    }
                }

                $pdo->prepare('DELETE FROM sorteo_premios WHERE id_sorteo = ?')->execute([$id]);
                $premios = json_decode((string) $premiosJson, true);
                if (is_array($premios)) {
                    $insP = $pdo->prepare('INSERT INTO sorteo_premios (id_sorteo, nombre, orden, estado) VALUES (?, ?, ?, ?)');
                    $orden = 0;
                    foreach ($premios as $pr) {
                        $nombre = trim((string) ($pr['nombre'] ?? ''));
                        if ($nombre === '') {
                            continue;
                        }
                        $insP->execute([$id, $nombre, $orden++, 'activo']);
                    }
                }

                $pdo->commit();

                // Al crear o activar un sorteo, otorgar un ticket a cada miembro de la comunidad.
                $debeOtorgarComunidad = ($estado === 'activo') && (
                    ($esNuevoSorteo) || ($estadoAnterior !== '' && $estadoAnterior !== 'activo')
                );
                if ($debeOtorgarComunidad) {
                    try {
                        sorteo_asignar_tickets_comunidad($pdo, $id);
                        if ($estadoAnterior === 'pendiente' || $estadoAnterior === 'rechazado') {
                            $idAdmin = (int) ($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0);
                            $pdo->prepare(
                                'UPDATE sorteos SET fecha_aprobacion = NOW(), id_admin_aprobador = ?, motivo_rechazo = NULL WHERE id_sorteo = ?'
                            )->execute([$idAdmin > 0 ? $idAdmin : null, $id]);
                        }
                    } catch (Throwable $e) {
                        error_log('comunidad tickets nuevo/activar sorteo: ' . $e->getMessage());
                    }
                }

                echo json_encode(['ok' => true, 'msg' => 'Sorteo guardado correctamente', 'id_sorteo' => $id]);
                sorteos_listar_invalidar_cache();
            } catch (Throwable $e) {
                $pdo->rollBack();
                echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
            }
            exit;
        }

        // --- 2b. APROBAR / RECHAZAR SORTEO DE AFILIADO ---
        if ($action === 'aprobar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int) ($_POST['id_sorteo'] ?? 0);
            $idAdmin = (int) ($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0);
            $res = sorteo_aprobar_y_otorgar_comunidad($pdo, $id, $idAdmin);
            sorteos_listar_invalidar_cache();
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'rechazar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int) ($_POST['id_sorteo'] ?? 0);
            $motivo = trim((string) ($_POST['motivo'] ?? ''));
            $idAdmin = (int) ($_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'] ?? 0);
            $res = sorteo_rechazar_publicacion($pdo, $id, $idAdmin, $motivo);
            sorteos_listar_invalidar_cache();
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        // --- 3. ELIMINAR SORTEO ---
        if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)$_POST['id_sorteo'];
            // Primero eliminar tickets y participaciones dependientes o usar ON DELETE CASCADE en BD
            // Aquí asumimos borrado simple del sorteo
            $stmt = $pdo->prepare("DELETE FROM sorteos WHERE id_sorteo = ?");
            $stmt->execute([$id]);
            sorteos_listar_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Sorteo eliminado']);
            exit;
        }

        // --- 4. SUBIR FOTO TICKET FÍSICO ---
        if ($action === 'upload_ticket_photo' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $idTicket = (int)$_POST['id_ticket'];
            
            if (isset($_FILES['foto_ticket']) && $_FILES['foto_ticket']['error'] === UPLOAD_ERR_OK) {
                
                $stmtSorteo = $pdo->prepare("
                    SELECT p.id_sorteo 
                    FROM sorteo_tickets t 
                    JOIN sorteo_participaciones p ON t.id_participacion = p.id_participacion 
                    WHERE t.id_ticket = ?
                ");
                $stmtSorteo->execute([$idTicket]);
                $idSorteo = $stmtSorteo->fetchColumn(); 
                $idSorteo = $idSorteo ?: '0';

                $url = sorteos_procesar_imagen($_FILES['foto_ticket'], sorteos_media_path('tickets_fisicos'), 'ticket_' . $idSorteo . '_', 1000);
                
                $stmt = $pdo->prepare("UPDATE sorteo_tickets SET url_foto_fisica = ? WHERE id_ticket = ?");
                $stmt->execute([$url, $idTicket]);
                
                echo json_encode(['ok' => true, 'msg' => 'Foto subida correctamente']);
            } else {
                echo json_encode(['ok' => false, 'msg' => 'No se recibió la imagen']);
            }
            exit;
        }
        
        // --- 5. LISTAR PARTICIPANTES ---
        if ($action === 'list_participants') {
            $id = (int)$_GET['id'];
            $sortCol = (string) ($_GET['sort'] ?? 'fecha_registro');
            $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
            $allowedCols = ['apellidos', 'nombres', 'modalidad', 'monto_declarado', 'estado', 'fecha_registro'];
            if (!in_array($sortCol, $allowedCols, true)) {
                $sortCol = 'fecha_registro';
            }
            if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
                $sortDir = 'DESC';
            }
            $orderMap = [
                'apellidos' => 'u.apellidos',
                'nombres' => 'u.nombres',
                'modalidad' => 'p.modalidad',
                'monto_declarado' => 'p.monto_declarado',
                'estado' => 'p.estado',
                'fecha_registro' => 'p.fecha_registro',
            ];
            $orderBy = ($orderMap[$sortCol] ?? 'p.fecha_registro') . ' ' . $sortDir;

            $sorteo = sorteo_obtener_por_id($pdo, $id);
            $sql = "SELECT p.*, u.nombres, u.apellidos, u.email, u.telefono, u.whatsapp, u.dni 
                    FROM sorteo_participaciones p 
                    JOIN usuario u ON p.id_usuario = u.id_usuario
                    WHERE p.id_sorteo = ? ORDER BY {$orderBy}";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $parts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($parts as &$p) {
                $stmtT = $pdo->prepare("SELECT codigo_ticket, confirmado_usuario FROM sorteo_tickets WHERE id_participacion = ?");
                $stmtT->execute([$p['id_participacion']]);
                $ticketsRows = $stmtT->fetchAll(PDO::FETCH_ASSOC);
                $p['tickets_str'] = implode(', ', array_column($ticketsRows, 'codigo_ticket'));
                $p['tickets_total'] = count($ticketsRows);
                $p['tickets_confirmados'] = count(array_filter($ticketsRows, static fn($t) => (int)($t['confirmado_usuario'] ?? 0) === 1));
                if ($sorteo) {
                    $p['whatsapp_url'] = '';
                    $tel = preg_replace('/\D+/', '', (string) ($p['whatsapp'] ?? ''));
                    if (strlen($tel) === 9) {
                        $tel = '51' . $tel;
                    }
                    if ($tel !== '') {
                        $msg = sorteo_mensaje_whatsapp_participante($sorteo, $p);
                        $p['whatsapp_url'] = 'https://wa.me/' . $tel . '?text=' . rawurlencode($msg);
                    }
                }
            }
            unset($p);
            echo json_encode(['ok' => true, 'data' => $parts, 'sorteo' => $sorteo]);
            exit;
        }

        // --- 6. VALIDAR PARTICIPACIÓN Y GENERAR TICKETS (LÓGICA CORREGIDA) ---
        if ($action === 'validate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $idParticipacion = (int)$_POST['id_participacion'];
            $nuevoEstado = $_POST['estado']; // 'aprobado' o 'rechazado'

            try {
                $pdo->beginTransaction();

                // 1. Actualizar estado
                $stmt = $pdo->prepare("UPDATE sorteo_participaciones SET estado = ? WHERE id_participacion = ?");
                $stmt->execute([$nuevoEstado, $idParticipacion]);

                if ($nuevoEstado === 'aprobado') {
                    $stmtInfo = $pdo->prepare("
                        SELECT p.*, s.*
                        FROM sorteo_participaciones p
                        JOIN sorteos s ON p.id_sorteo = s.id_sorteo
                        WHERE p.id_participacion = ? FOR UPDATE
                    ");
                    $stmtInfo->execute([$idParticipacion]);
                    $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);
                    if ($info) {
                        $sorteo = sorteo_normalizar_fila($info);
                        $cantidadFinal = sorteo_calcular_cantidad_tickets(
                            $sorteo,
                            (string) $info['modalidad'],
                            (float) $info['monto_declarado'],
                            (int) $info['cantidad_tickets']
                        );
                        if ($cantidadFinal > 0) {
                            $gen = sorteo_generar_tickets($pdo, $idParticipacion, $cantidadFinal, $sorteo);
                            if (!$gen['ok']) {
                                throw new RuntimeException($gen['msg']);
                            }
                        }
                    }
                }

                $pdo->commit();
                echo json_encode(['ok' => true, 'msg' => 'Estado actualizado y tickets generados correctamente']);

            } catch (Exception $e) {
                $pdo->rollBack();
                if (strpos($e->getMessage(), '1062 Duplicate entry') !== false) {
                    echo json_encode(['ok' => false, 'msg' => 'Conflicto de números (Duplicado). Intente aprobar de nuevo.']);
                } else {
                    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
                }
            }
            exit;
        }
        
        // --- 7. DETALLE TICKETS ---
        if ($action === 'get_tickets_detail') {
            $idPart = (int)$_GET['id_participacion'];
            $stmt = $pdo->prepare("SELECT * FROM sorteo_tickets WHERE id_participacion = ?");
            $stmt->execute([$idPart]);
            echo json_encode(['ok'=>true, 'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
        }

        if ($action === 'count_elegibles') {
            $idSorteo = (int) ($_GET['id_sorteo'] ?? 0);
            $sorteo = sorteo_obtener_por_id($pdo, $idSorteo);
            if (!$sorteo) {
                echo json_encode(['ok' => false, 'msg' => 'Sorteo no encontrado']);
                exit;
            }
            $sql = "SELECT COUNT(*) FROM sorteo_tickets t
                JOIN sorteo_participaciones p ON p.id_participacion = t.id_participacion
                WHERE p.id_sorteo = ? AND t.estado = 'valido'
                AND t.id_ticket NOT IN (SELECT id_ticket_ganador FROM sorteo_sorteos_realizados WHERE id_sorteo = ?)";
            if ($sorteo['requiere_confirmacion_ticket'] === 1) {
                $sql .= ' AND t.confirmado_usuario = 1';
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$idSorteo, $idSorteo]);
            echo json_encode(['ok' => true, 'total' => (int) $stmt->fetchColumn(), 'sorteo' => $sorteo]);
            exit;
        }

        if ($action === 'draw_random' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $idSorteo = (int) ($_POST['id_sorteo'] ?? 0);
            $idPremio = (int) ($_POST['id_premio'] ?? 0);
            $res = sorteo_draw_random($pdo, $idSorteo, $idPremio > 0 ? $idPremio : null);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'draw_history') {
            $idSorteo = (int) ($_GET['id_sorteo'] ?? 0);
            $stmt = $pdo->prepare("
                SELECT r.*, t.codigo_ticket, u.nombres, u.apellidos, pr.nombre AS premio_nombre
                FROM sorteo_sorteos_realizados r
                JOIN sorteo_tickets t ON t.id_ticket = r.id_ticket_ganador
                JOIN usuario u ON u.id_usuario = r.id_usuario
                LEFT JOIN sorteo_premios pr ON pr.id_premio = r.id_premio
                WHERE r.id_sorteo = ? ORDER BY r.fecha DESC LIMIT 50
            ");
            $stmt->execute([$idSorteo]);
            $stmtP = $pdo->prepare('SELECT id_premio, nombre FROM sorteo_premios WHERE id_sorteo = ? AND estado = ? ORDER BY orden');
            $stmtP->execute([$idSorteo, 'activo']);
            echo json_encode(['ok' => true, 'historial' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'premios' => $stmtP->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
        }

        if ($action === 'asociados_list') {
            $rows = $pdo->query("SELECT id_asociado, nombre_comercial FROM asociados WHERE estado = 'activo' ORDER BY nombre_comercial")->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['ok' => true, 'data' => $rows]);
            exit;
        }

    } catch (Throwable $e) {
        security_json_error($e);
    }
?>