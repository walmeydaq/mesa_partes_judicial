<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
require_once __DIR__ . '/../../../includes/pagination_helper.php';

    try {
        $action = $_POST['action'] ?? $_GET['action'] ?? '';
        $perPageAllowed = [15, 25, 50, 100];

        $resolvePagination = static function (bool $all) use ($perPageAllowed): array {
            if ($all) {
                return ['all' => true, 'page' => 1, 'per_page' => 0, 'offset' => 0];
            }
            $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
            $perPage = admin_pagination_allowed_per_page(
                $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
                $perPageAllowed
            );
            $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
            return ['all' => false, 'page' => $pageReq, 'per_page' => $perPage];
        };

        $jsonPaginated = static function (array $rows, array $pag, int $totalItems): void {
            if ($pag['all']) {
                echo json_encode(['ok' => true, 'data' => $rows]);
                return;
            }
            $meta = admin_pagination_meta($pag['page'], $pag['per_page'], $totalItems);
            echo json_encode([
                'ok' => true,
                'data' => $rows,
                'total_items' => $meta['total_items'],
                'per_page' => $meta['per_page'],
                'page' => $meta['page'],
                'total_pages' => $meta['total_pages'],
            ]);
        };

        $resolveSort = static function (array $allowed, string $defaultCol, string $defaultDir = 'ASC'): array {
            $sortCol = (string) ($_GET['sort'] ?? $defaultCol);
            $sortDir = strtoupper((string) ($_GET['dir'] ?? $defaultDir));
            if (!in_array($sortCol, $allowed, true)) {
                $sortCol = $defaultCol;
            }
            if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
                $sortDir = $defaultDir;
            }
            return [$sortCol, $sortDir];
        };

        // --- SECCIÓN ESPECIALIDADES ---
        if ($action === 'list_especialidades') {
            $all = isset($_GET['all']) && $_GET['all'] === '1';
            $pag = $resolvePagination($all);
            $busq = trim((string) ($_GET['busqueda'] ?? ''));
            $where = '1=1';
            $params = [];
            if ($busq !== '') {
                $where .= ' AND nombre_especialidad LIKE :q';
                $params[':q'] = '%' . $busq . '%';
            }
            [$sortCol, $sortDir] = $resolveSort(['id_especialidad', 'nombre_especialidad', 'estado'], 'nombre_especialidad');
            $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM especialidades WHERE $where");
            $stmtTot->execute($params);
            $totalItems = (int) $stmtTot->fetchColumn();
            $sql = "SELECT * FROM especialidades WHERE $where ORDER BY $sortCol $sortDir";
            if (!$pag['all']) {
                $meta = admin_pagination_meta($pag['page'], $pag['per_page'], $totalItems);
                $sql .= ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $jsonPaginated($rows, $pag, $totalItems);
            } else {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $jsonPaginated($rows, $pag, $totalItems);
            }
            exit;
        }

        if ($action === 'save_especialidad') {
            $nombre = $_POST['nombre_especialidad'];
            $pdo->prepare("INSERT INTO especialidades (nombre_especialidad) VALUES (?)")->execute([$nombre]);
            echo json_encode(['ok' => true, 'msg' => 'Especialidad registrada.']);
            exit;
        }

        // --- SECCIÓN MÉDICOS ---
        if ($action === 'list_medicos') {
            $all = isset($_GET['all']) && $_GET['all'] === '1';
            $pag = $resolvePagination($all);
            $busq = trim((string) ($_GET['busqueda'] ?? ''));
            $where = '1=1';
            $params = [];
            if ($busq !== '') {
                $where .= ' AND (m.dni LIKE :q OR m.nombres LIKE :q OR m.apellidos LIKE :q OR m.celular LIKE :q)';
                $params[':q'] = '%' . $busq . '%';
            }
            [$sortCol, $sortDir] = $resolveSort(['dni', 'nombres', 'apellidos', 'celular', 'estado', 'nombre_especialidad'], 'apellidos');
            $orderMap = [
                'dni' => 'm.dni',
                'nombres' => 'm.nombres',
                'apellidos' => 'm.apellidos',
                'celular' => 'm.celular',
                'estado' => 'm.estado',
                'nombre_especialidad' => 'e.nombre_especialidad',
            ];
            $orderBy = ($orderMap[$sortCol] ?? 'm.apellidos') . ' ' . $sortDir;
            $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM medicos m LEFT JOIN especialidades e ON m.id_especialidad = e.id_especialidad WHERE $where");
            $stmtTot->execute($params);
            $totalItems = (int) $stmtTot->fetchColumn();
            $sql = "SELECT m.*, e.nombre_especialidad, u.email as usuario_email 
                    FROM medicos m 
                    LEFT JOIN especialidades e ON m.id_especialidad = e.id_especialidad
                    LEFT JOIN usuario u ON m.id_usuario = u.id_usuario
                    WHERE $where
                    ORDER BY $orderBy";
            if (!$pag['all']) {
                $meta = admin_pagination_meta($pag['page'], $pag['per_page'], $totalItems);
                $sql .= ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $jsonPaginated($rows, $pag, $totalItems);
            exit;
        }

        if ($action === 'save_medico') {
            $id = !empty($_POST['id_medico']) ? (int)$_POST['id_medico'] : null;
            $dni = $_POST['dni'];
            $nombres = $_POST['nombres'];
            $apellidos = $_POST['apellidos'];
            $celular = $_POST['celular'] ?? '';
            $id_espe = !empty($_POST['id_especialidad']) ? (int)$_POST['id_especialidad'] : null;
            $id_user = !empty($_POST['id_usuario']) ? (int)$_POST['id_usuario'] : null;

            if ($id) {
                $sql = "UPDATE medicos SET dni=?, nombres=?, apellidos=?, celular=?, id_especialidad=?, id_usuario=? WHERE id_medico=?";
                $pdo->prepare($sql)->execute([$dni, $nombres, $apellidos, $celular, $id_espe, $id_user, $id]);
            } else {
                $sql = "INSERT INTO medicos (dni, nombres, apellidos, celular, id_especialidad, id_usuario) VALUES (?, ?, ?, ?, ?, ?)";
                $pdo->prepare($sql)->execute([$dni, $nombres, $apellidos, $celular, $id_espe, $id_user]);
            }
            echo json_encode(['ok' => true, 'msg' => 'Médico guardado correctamente.']);
            exit;
        }

        // --- SECCIÓN ÁREAS ---
        if ($action === 'list_areas') {
            $all = isset($_GET['all']) && $_GET['all'] === '1';
            $pag = $resolvePagination($all);
            $busq = trim((string) ($_GET['busqueda'] ?? ''));
            $where = '1=1';
            $params = [];
            if ($busq !== '') {
                $where .= ' AND nombre_area LIKE :q';
                $params[':q'] = '%' . $busq . '%';
            }
            [$sortCol, $sortDir] = $resolveSort(['id_area', 'nombre_area', 'estado'], 'nombre_area');
            $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM areas WHERE $where");
            $stmtTot->execute($params);
            $totalItems = (int) $stmtTot->fetchColumn();
            $sql = "SELECT * FROM areas WHERE $where ORDER BY $sortCol $sortDir";
            if (!$pag['all']) {
                $meta = admin_pagination_meta($pag['page'], $pag['per_page'], $totalItems);
                $sql .= ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $jsonPaginated($rows, $pag, $totalItems);
            exit;
        }

        if ($action === 'save_area') {
            $nombre = $_POST['nombre_area'];
            $pdo->prepare("INSERT INTO areas (nombre_area) VALUES (?)")->execute([$nombre]);
            echo json_encode(['ok' => true, 'msg' => 'Área registrada.']);
            exit;
        }

        // --- SECCIÓN PROGRAMACIÓN TURNOS ---
        if ($action === 'list_turnos') {
            $pag = $resolvePagination(false);
            $fechaDesde = trim((string) ($_GET['fecha_desde'] ?? ''));
            $fechaHasta = trim((string) ($_GET['fecha_hasta'] ?? ''));
            $where = ' WHERE t.fecha_turno >= CURDATE()';
            $params = [];
            if ($fechaDesde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
                $where = ' WHERE t.fecha_turno >= :fdesde';
                $params[':fdesde'] = $fechaDesde;
            }
            if ($fechaHasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
                $where .= ' AND t.fecha_turno <= :fhasta';
                $params[':fhasta'] = $fechaHasta;
            }
            [$sortCol, $sortDir] = $resolveSort(['fecha_turno', 'medico_nom', 'nombre_area', 'cupos_max', 'estado', 'hora_inicio'], 'fecha_turno');
            $orderMap = [
                'fecha_turno' => 't.fecha_turno',
                'medico_nom' => 'medico_nom',
                'nombre_area' => 'a.nombre_area',
                'cupos_max' => 't.cupos_max',
                'estado' => 't.estado',
                'hora_inicio' => 't.hora_inicio',
            ];
            $orderBy = ($orderMap[$sortCol] ?? 't.fecha_turno') . ' ' . $sortDir;
            if ($sortCol === 'fecha_turno' || $sortCol === 'hora_inicio') {
                $orderBy .= ', t.hora_inicio ASC';
            }
            $stmtTot = $pdo->prepare('SELECT COUNT(*) FROM turnos_programacion t' . $where);
            $stmtTot->execute($params);
            $totalItems = (int) $stmtTot->fetchColumn();
            $meta = admin_pagination_meta($pag['page'], $pag['per_page'], $totalItems);
            $sql = "SELECT t.*, a.nombre_area, CONCAT(m.nombres, ' ', m.apellidos) as medico_nom 
                    FROM turnos_programacion t
                    JOIN medicos m ON t.id_medico = m.id_medico
                    JOIN areas a ON t.id_area = a.id_area
                    $where
                    ORDER BY $orderBy
                    LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $jsonPaginated($rows, $pag, $totalItems);
            exit;
        }

        if ($action === 'save_turno') {
            $id_m = $_POST['id_medico'];
            $id_a = $_POST['id_area'];
            $fecha = $_POST['fecha_turno'];
            $h_ini = $_POST['hora_inicio'];
            $h_fin = $_POST['hora_fin'];
            $cupos = (int)($_POST['cupos_max'] ?? 1);

            // Validación: Traslape
            $sqlVal = "SELECT COUNT(*) FROM turnos_programacion 
                    WHERE id_medico = ? AND fecha_turno = ? 
                    AND ((hora_inicio < ? AND hora_fin > ?) OR (hora_inicio < ? AND hora_fin > ?))";
            $stmtV = $pdo->prepare($sqlVal);
            $stmtV->execute([$id_m, $fecha, $h_fin, $h_ini, $h_ini, $h_ini]);
            
            if ($stmtV->fetchColumn() > 0) throw new Exception('El médico ya tiene un turno programado en este rango horario.');

            $sql = "INSERT INTO turnos_programacion (id_medico, id_area, fecha_turno, hora_inicio, hora_fin, cupos_max) VALUES (?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$id_m, $id_a, $fecha, $h_ini, $h_fin, $cupos]);
            echo json_encode(['ok' => true, 'msg' => 'Turno programado exitosamente.']);
            exit;
        }

        // Auxiliar: Listar Usuarios
        if ($action === 'list_usuarios') {
            $stmt = $pdo->query("SELECT id_usuario, nombres, apellidos, email FROM usuario ORDER BY apellidos ASC");
            echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
        }

        if ($action === 'toggle_status') {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                throw new Exception('Método no permitido.');
            }
            $type = (string) ($_POST['type'] ?? '');
            $tablas = ['medico' => 'medicos', 'area' => 'areas', 'espe' => 'especialidades'];
            $pks = ['medico' => 'id_medico', 'area' => 'id_area', 'espe' => 'id_especialidad'];
            if (!isset($tablas[$type], $pks[$type])) {
                throw new Exception('Tipo no válido.');
            }
            $tabla = $tablas[$type];
            $pk = $pks[$type];
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('ID no válido.');
            }

            $pdo->prepare("UPDATE $tabla SET estado = IF(estado='activo','inactivo','activo') WHERE $pk = ?")->execute([$id]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'delete_turno') {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                throw new Exception('Método no permitido.');
            }
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('ID no válido.');
            }
            $pdo->prepare("DELETE FROM turnos_programacion WHERE id_turno = ?")->execute([$id]);
            echo json_encode(['ok' => true, 'msg' => 'Turno eliminado.']);
            exit;
        }

    } catch (Throwable $e) {
        security_json_error($e);
    }
?>