<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

    // 1. Verificar seguridad (Solo admin)
    if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
        exit;
    }

        require_once __DIR__ . '/../../../includes/pagination_helper.php';
    require_once __DIR__ . '/../../../includes/panel_auth.php';
    require_once __DIR__ . '/../../../../includes/usuario_rol_helper.php';
    require_once __DIR__ . '/../../../../includes/usuario_avatar_helper.php';
            
    /**
     * Asignacion por defecto de menus segun rol.
     */
    function syncDefaultMenuPermissions(PDO $pdo, int $userId, string $rol, string $estado): void
    {
        if ($userId <= 0 || $estado !== 'activo') {
            $pdo->prepare('DELETE FROM usuario_menus_admin WHERE id_usuario = :id')->execute([':id' => $userId]);
            return;
        }

        $idGiro = getConfiguracionIdGiro($pdo);
        $pdo->prepare('DELETE FROM usuario_menus_admin WHERE id_usuario = :id')->execute([':id' => $userId]);

        if ($idGiro === null) {
            return;
        }

        if ($rol === 'admin') {
            $sql = "INSERT INTO usuario_menus_admin (id_usuario, id_menu, puede_ver, puede_editar)
                    SELECT :id_usuario, m.id_menu, 1, 1
                    FROM menus_admin m
                    INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = :id_giro
                    WHERE m.estado = 'activo'";
            $pdo->prepare($sql)->execute([':id_usuario' => $userId, ':id_giro' => $idGiro]);
            return;
        }

        $pages = panelDefaultMenuPages($rol);
        if ($pages === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($pages), '?'));
        $sql = "INSERT INTO usuario_menus_admin (id_usuario, id_menu, puede_ver, puede_editar)
                SELECT ?, m.id_menu, 1, 0
                FROM menus_admin m
                INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = ?
                WHERE m.estado = 'activo' AND m.current_page IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge([$userId, $idGiro], $pages));
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? $_POST['action'] ?? 'list';

    try {
        if ($method === 'GET' && $action === 'list') {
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

            $nombre    = trim($_GET['nombre'] ?? '');
            $rol       = trim($_GET['rol'] ?? '');
            $telefono  = trim($_GET['telefono'] ?? '');
            $estado    = trim($_GET['estado'] ?? ''); 
            $fec_ini   = trim($_GET['fecha_ini'] ?? '');
            $fec_fin   = trim($_GET['fecha_fin'] ?? '');

            $sortCol = $_GET['sort'] ?? 'id_usuario';
            $sortDir = strtoupper($_GET['dir'] ?? 'DESC');
            
            $allowedCols = ['id_usuario', 'dni', 'nombres', 'email', 'telefono', 'rol', 'fecha_registro', 'fecha_ult_acceso', 'estado'];
            if (!in_array($sortCol, $allowedCols)) $sortCol = 'id_usuario';
            if (!in_array($sortDir, ['ASC', 'DESC'])) $sortDir = 'DESC';

            $where = ["1=1"];
            $params = [];

            if ($nombre !== '') {
                $where[] = "(nombres LIKE :nom OR apellidos LIKE :nom OR email LIKE :nom OR dni LIKE :nom)";
                $params[':nom'] = "%$nombre%";
            }
            if ($rol !== '') { $where[] = "rol = :rol"; $params[':rol'] = $rol; }
            if ($telefono !== '') { $where[] = "telefono LIKE :tel"; $params[':tel'] = "%$telefono%"; }
            if ($estado !== '') { $where[] = "estado = :estado"; $params[':estado'] = $estado; }
            if ($fec_ini !== '') { $where[] = "fecha_ult_acceso >= :fi"; $params[':fi'] = $fec_ini . ' 00:00:00'; }
            if ($fec_fin !== '') { $where[] = "fecha_ult_acceso <= :ff"; $params[':ff'] = $fec_fin . ' 23:59:59'; }

            $sqlWhere = implode(" AND ", $where);
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM usuario WHERE $sqlWhere");
            $stmtCount->execute($params);
            $totalRecords = (int)$stmtCount->fetchColumn();

            $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
            $limit = $meta['per_page'];
            $offset = $meta['offset'];

            $sql = "SELECT id_usuario, nombres, apellidos, dni, email, email_verificado, telefono, whatsapp, rol, id_sexo, fecha_registro, estado, ultima_ip, url_imagen,
                    DATE_FORMAT(fecha_ult_acceso, '%Y-%m-%d %H:%i:%s') as fecha_ult_acceso 
                    FROM usuario
                    WHERE $sqlWhere
                    ORDER BY $sortCol $sortDir
                    LIMIT :limit OFFSET :offset";
                    
            $stmt = $pdo->prepare($sql);
            foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($usuarios as &$u) {
                $rawFoto = (string) ($u['url_imagen'] ?? '');
                $tieneFoto = usuario_tiene_foto_avatar($rawFoto);
                $u['tiene_foto'] = $tieneFoto;
                $u['foto_url'] = $tieneFoto
                    ? ('/' . ltrim(str_replace('\\', '/', $rawFoto), '/'))
                    : '';
                $u['avatar_inicial'] = usuario_avatar_inicial($u['nombres'] ?? '');
            }
            unset($u);

            echo json_encode([
                'ok' => true,
                'usuarios' => $usuarios,
                'total' => $meta['total_items'],
                'total_items' => $meta['total_items'],
                'page' => $meta['page'],
                'per_page' => $meta['per_page'],
                'limit' => $meta['per_page'],
                'total_pages' => $meta['total_pages'],
                'pages' => $meta['total_pages'],
                'current' => $meta['page'],
            ]);
            exit;
        }

        if ($method === 'GET' && $action === 'list_menus_permisos') {
            $idUsuario = (int)($_GET['id_usuario'] ?? 0);
            if ($idUsuario <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'Usuario inválido']);
                exit;
            }

            $idGiro = getConfiguracionIdGiro($pdo);
            if ($idGiro === null) {
                echo json_encode([
                    'ok' => false,
                    'msg' => 'Configure un giro de negocio en Configuración del sistema antes de asignar permisos.',
                ]);
                exit;
            }

            $stmtMenus = $pdo->prepare("SELECT m.id_menu, m.nombre, m.current_page, m.estado, m.orden
                                        FROM menus_admin m
                                        INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = :id_giro
                                        WHERE m.estado = 'activo'
                                        ORDER BY m.orden ASC, m.id_menu ASC");
            $stmtMenus->execute([':id_giro' => $idGiro]);
            $menus = $stmtMenus->fetchAll(PDO::FETCH_ASSOC);

            $menuIds = array_map(static fn(array $m): int => (int) $m['id_menu'], $menus);

            $stmtPerm = $pdo->prepare("SELECT uma.id_menu, uma.puede_ver, uma.puede_editar
                                       FROM usuario_menus_admin uma
                                       INNER JOIN menus_admin_giros mag ON mag.id_menu = uma.id_menu AND mag.id_giro = :id_giro
                                       WHERE uma.id_usuario = :id");
            $stmtPerm->execute([':id' => $idUsuario, ':id_giro' => $idGiro]);
            $permisos = $stmtPerm->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'ok' => true,
                'menus' => $menus,
                'permisos' => $permisos,
                'id_giro' => $idGiro,
                'giro_nombre' => getConfiguracionGiroNombre($pdo),
                'menu_ids' => $menuIds,
            ]);
            exit;
        }

        if ($method === 'POST' && $action === 'save') {
            $id = (int)($_POST['id_usuario'] ?? 0);
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $dni = trim($_POST['dni'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $whatsappRaw = preg_replace('/\D+/', '', (string) ($_POST['whatsapp'] ?? ''));
            $whatsapp = ($whatsappRaw !== '') ? $whatsappRaw : '';
            if (strlen($whatsapp) > 20) {
                $whatsapp = substr($whatsapp, 0, 20);
            }
            $rol = strtolower(trim((string) ($_POST['rol'] ?? 'usuario')));
            $sexo = $_POST['id_sexo'] ?? 'M';
            $estado = $_POST['estado'] ?? 'activo';
            $password = trim($_POST['password'] ?? '');

            if ($nombres === '' || $email === '' || $dni === '') {
            echo json_encode(['ok' => false, 'msg' => 'Nombre, DNI y Email son obligatorios']);
            exit;
            }

            if (!usuario_rol_es_valido($pdo, $rol, true)) {
                echo json_encode(['ok' => false, 'msg' => 'El rol seleccionado no es válido o está inactivo']);
                exit;
            }

            $pdo->beginTransaction();

            try {
                if ($id > 0) {
                    // --- EDITAR ---
                    $stmtOld = $pdo->prepare("SELECT rol FROM usuario WHERE id_usuario = :id");
                    $stmtOld->execute([':id' => $id]);
                    $oldRol = $stmtOld->fetchColumn();

                    // Si el rol cambió a usuario, borrar todos los accesos
                    if ($oldRol === 'admin' && $rol === 'usuario') {
                        $stmtDelAcc = $pdo->prepare("DELETE FROM usuario_establecimientos WHERE id_usuario = :id");
                        $stmtDelAcc->execute([':id' => $id]);
                    }

                    if (rolTieneAccesoPanel($rol)) {
                        assignPrincipalEstablecimientoIfEmpty($pdo, $id);
                    }

                    if (!empty($password)) {
                        $sql = "UPDATE usuario SET nombres=:nombres, apellidos=:apellidos, dni=:dni, email=:email, telefono=:telefono, whatsapp=:whatsapp, rol=:rol, id_sexo=:sexo, estado=:estado, hash_password=:pass WHERE id_usuario=:id";
                        $params = [':nombres'=>$nombres, ':apellidos'=>$apellidos, ':dni'=>$dni, ':email'=>$email, ':telefono'=>$telefono, ':whatsapp'=>$whatsapp !== '' ? $whatsapp : null, ':rol'=>$rol, ':sexo'=>$sexo, ':estado'=>$estado, ':pass'=>password_hash($password, PASSWORD_DEFAULT), ':id'=>$id];
                    } else {
                        $sql = "UPDATE usuario SET nombres=:nombres, apellidos=:apellidos, dni=:dni, email=:email, telefono=:telefono, whatsapp=:whatsapp, rol=:rol, id_sexo=:sexo, estado=:estado WHERE id_usuario=:id";
                        $params = [':nombres'=>$nombres, ':apellidos'=>$apellidos, ':dni'=>$dni, ':email'=>$email, ':telefono'=>$telefono, ':whatsapp'=>$whatsapp !== '' ? $whatsapp : null, ':rol'=>$rol, ':sexo'=>$sexo, ':estado'=>$estado, ':id'=>$id];
                    }
                    $pdo->prepare($sql)->execute($params);
                    syncDefaultMenuPermissions($pdo, $id, $rol, $estado);
                    $msg = 'Usuario actualizado.';
                } else {
                    // --- CREAR ---
                    if (empty($password)) {
                        throw new Exception('Debe indicar una contraseña para el nuevo usuario.');
                    }
                    $sql = "INSERT INTO usuario (nombres, apellidos, dni, email, telefono, whatsapp, rol, id_sexo, estado, hash_password) VALUES (:n, :a, :d, :e, :t, :wa, :r, :s, :est, :p)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':n'=>$nombres, ':a'=>$apellidos, ':d'=>$dni, ':e'=>$email, ':t'=>$telefono, ':wa'=>$whatsapp !== '' ? $whatsapp : null, ':r'=>$rol, ':s'=>$sexo, ':est'=>$estado, ':p'=>password_hash($password, PASSWORD_DEFAULT)]);
                    
                    $newUserId = (int)$pdo->lastInsertId();

                    if (rolTieneAccesoPanel($rol)) {
                        assignPrincipalEstablecimientoIfEmpty($pdo, $newUserId);
                    }
                    syncDefaultMenuPermissions($pdo, $newUserId, $rol, $estado);
                    $msg = 'Usuario creado exitosamente.';
                }
                
                $pdo->commit();
                echo json_encode(['ok' => true, 'msg' => $msg]);
            } catch (Throwable $e) {
    security_json_error($e);
}
            exit;
        }

        if ($method === 'POST' && $action === 'save_menus_permisos') {
            $idUsuario = (int)($_POST['id_usuario'] ?? 0);
            $menus = $_POST['menus'] ?? [];

            if ($idUsuario <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'Usuario inválido']);
                exit;
            }

            $idGiro = getConfiguracionIdGiro($pdo);
            if ($idGiro === null) {
                echo json_encode(['ok' => false, 'msg' => 'No hay giro configurado en el sistema.']);
                exit;
            }

            $stmtAllowed = $pdo->prepare(
                "SELECT m.id_menu FROM menus_admin m
                 INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = :id_giro
                 WHERE m.estado = 'activo'"
            );
            $stmtAllowed->execute([':id_giro' => $idGiro]);
            $allowedMenuIds = array_map('intval', $stmtAllowed->fetchAll(PDO::FETCH_COLUMN));
            $allowedSet = array_flip($allowedMenuIds);

            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM usuario_menus_admin WHERE id_usuario = :id')
                    ->execute([':id' => $idUsuario]);

                if (is_array($menus) && !empty($menus)) {
                    $stmtIns = $pdo->prepare("INSERT INTO usuario_menus_admin (id_usuario, id_menu, puede_ver, puede_editar)
                                              VALUES (:id_usuario, :id_menu, :puede_ver, :puede_editar)");
                    foreach ($menus as $idMenu => $perm) {
                        $idMenuInt = (int)$idMenu;
                        if ($idMenuInt <= 0 || !is_array($perm) || !isset($allowedSet[$idMenuInt])) {
                            continue;
                        }
                        $puedeVer = isset($perm['ver']) ? 1 : 0;
                        $puedeEditar = isset($perm['editar']) ? 1 : 0;
                        if ($puedeVer === 0) {
                            $puedeEditar = 0;
                        }
                        if ($puedeVer === 1) {
                            $stmtIns->execute([
                                ':id_usuario' => $idUsuario,
                                ':id_menu' => $idMenuInt,
                                ':puede_ver' => $puedeVer,
                                ':puede_editar' => $puedeEditar
                            ]);
                        }
                    }
                }

                $pdo->commit();
                echo json_encode(['ok' => true, 'msg' => 'Permisos de menú guardados.']);
            } catch (Throwable $e) {
    security_json_error($e);
}
            exit;
        }

        if ($method === 'POST' && $action === 'toggle_status') {
            $id = (int)($_POST['id_usuario'] ?? 0);
            $estadoActual = $_POST['estado'] ?? 'activo';
            $nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';
            $stmt = $pdo->prepare("UPDATE usuario SET estado = :est WHERE id_usuario = :id");
            $stmt->execute([':est' => $nuevoEstado, ':id' => $id]);
            echo json_encode(['ok' => true, 'msg' => 'Estado actualizado a ' . $nuevoEstado]);
            exit;
        }

        if ($method === 'GET' && $action === 'list_establecimientos') {
            $id_usuario = (int)($_GET['id_usuario'] ?? 0);
            $todos = $pdo->query("SELECT id_establecimiento, nombre FROM establecimientos WHERE estado = 1 ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
            $stmtAcc = $pdo->prepare("SELECT id_establecimiento, es_principal FROM usuario_establecimientos WHERE id_usuario = :id");
            $stmtAcc->execute([':id' => $id_usuario]);
            $accesos = $stmtAcc->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['ok' => true, 'todos' => $todos, 'accesos' => $accesos]);
            exit;
        }

        if ($method === 'POST' && $action === 'save_establecimientos') {
            $id_usuario = (int)($_POST['id_usuario'] ?? 0);
            $establecimientos = $_POST['establecimientos'] ?? [];
            $principal = (int)($_POST['id_principal'] ?? 0);
            $pdo->beginTransaction();
            try {
                $pdo->prepare("DELETE FROM usuario_establecimientos WHERE id_usuario = :id")->execute([':id' => $id_usuario]);
                if (!empty($establecimientos)) {
                    $stmtIns = $pdo->prepare("INSERT INTO usuario_establecimientos (id_usuario, id_establecimiento, es_principal) VALUES (:u, :e, :p)");
                    foreach ($establecimientos as $id_est) {
                        $es_p = ((int)$id_est === $principal) ? 1 : 0;
                        $stmtIns->execute([':u' => $id_usuario, ':e' => $id_est, ':p' => $es_p]);
                    }
                }
                $pdo->commit();
                echo json_encode(['ok' => true, 'msg' => 'Accesos actualizados correctamente.']);
            } catch (Exception $e) { $pdo->rollBack(); throw $e; }
            exit;
        }

        if ($method === 'POST' && $action === 'delete') {
            $id = (int)($_POST['id_usuario'] ?? 0);
            if ($id === (int)($_SESSION['usuario']['id_usuario'] ?? 0)) { echo json_encode(['ok' => false, 'msg' => 'No puedes eliminar tu propia cuenta.']); exit; }
            $pdo->prepare("DELETE FROM usuario WHERE id_usuario = :id")->execute([':id' => $id]);
            echo json_encode(['ok' => true, 'msg' => 'Usuario eliminado.']);
            exit;
        }

        if ($method === 'GET' && $action === 'listar_roles') {
            if (!usuario_roles_catalogo_tabla_existe($pdo)) {
                usuario_roles_catalogo_seed($pdo);
            }
            $rows = usuario_roles_catalogo_listar($pdo, false);
            $labels = [];
            foreach ($rows as $row) {
                if (($row['estado'] ?? '') === 'activo') {
                    $labels[(string) $row['codigo']] = (string) $row['nombre'];
                }
            }
            echo json_encode(['ok' => true, 'data' => $rows, 'labels' => $labels], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($method === 'POST' && $action === 'guardar_rol') {
            if (!usuario_roles_catalogo_tabla_existe($pdo)) {
                echo json_encode(['ok' => false, 'msg' => 'Ejecute core/migrations/apply_usuario_rol_catalogo.php']);
                exit;
            }

            $idRol = (int) ($_POST['id_rol'] ?? 0);
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $codigoRaw = trim((string) ($_POST['codigo'] ?? ''));
            $estado = ($_POST['estado'] ?? 'activo') === 'inactivo' ? 'inactivo' : 'activo';

            if ($nombre === '') {
                echo json_encode(['ok' => false, 'msg' => 'El nombre del rol es obligatorio']);
                exit;
            }
            if (mb_strlen($nombre) > 100) {
                echo json_encode(['ok' => false, 'msg' => 'El nombre no puede superar 100 caracteres']);
                exit;
            }

            if ($idRol > 0) {
                $stOld = $pdo->prepare('SELECT codigo, es_sistema FROM usuario_rol_catalogo WHERE id_rol = ? LIMIT 1');
                $stOld->execute([$idRol]);
                $old = $stOld->fetch(PDO::FETCH_ASSOC);
                if (!$old) {
                    echo json_encode(['ok' => false, 'msg' => 'Rol no encontrado']);
                    exit;
                }
                if ((int) ($old['es_sistema'] ?? 0) === 1 && $estado === 'inactivo') {
                    echo json_encode(['ok' => false, 'msg' => 'Los roles de sistema no pueden desactivarse']);
                    exit;
                }
                $pdo->prepare('UPDATE usuario_rol_catalogo SET nombre = ?, estado = ? WHERE id_rol = ?')
                    ->execute([$nombre, $estado, $idRol]);
                $msg = 'Rol actualizado';
            } else {
                $codigo = $codigoRaw !== '' ? usuario_rol_normalizar_codigo($codigoRaw) : usuario_rol_normalizar_codigo($nombre);
                if (!preg_match('/^[a-z][a-z0-9_]{1,30}$/', $codigo)) {
                    echo json_encode(['ok' => false, 'msg' => 'Código inválido (minúsculas, números y guión bajo, mín. 2 caracteres)']);
                    exit;
                }
                $dup = $pdo->prepare('SELECT id_rol FROM usuario_rol_catalogo WHERE codigo = ? LIMIT 1');
                $dup->execute([$codigo]);
                if ($dup->fetchColumn()) {
                    echo json_encode(['ok' => false, 'msg' => 'Ya existe un rol con ese código']);
                    exit;
                }
                $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM usuario_rol_catalogo')->fetchColumn();
                $pdo->prepare(
                    'INSERT INTO usuario_rol_catalogo (codigo, nombre, orden, estado, es_sistema) VALUES (?, ?, ?, ?, 0)'
                )->execute([$codigo, $nombre, $orden, $estado]);
                $msg = 'Rol registrado';
            }

            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($method === 'POST' && $action === 'eliminar_rol') {
            if (!usuario_roles_catalogo_tabla_existe($pdo)) {
                echo json_encode(['ok' => false, 'msg' => 'Catálogo de roles no disponible']);
                exit;
            }

            $idRol = (int) ($_POST['id_rol'] ?? 0);
            if ($idRol <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
                exit;
            }

            $st = $pdo->prepare('SELECT codigo, es_sistema FROM usuario_rol_catalogo WHERE id_rol = ? LIMIT 1');
            $st->execute([$idRol]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                echo json_encode(['ok' => false, 'msg' => 'Rol no encontrado']);
                exit;
            }

            $codigo = (string) ($row['codigo'] ?? '');
            if ((int) ($row['es_sistema'] ?? 0) === 1 || in_array($codigo, USUARIO_ROLES_SISTEMA, true)) {
                echo json_encode(['ok' => false, 'msg' => 'Los roles de sistema no pueden eliminarse']);
                exit;
            }

            $stUse = $pdo->prepare('SELECT COUNT(*) FROM usuario WHERE rol = ?');
            $stUse->execute([$codigo]);
            $enUso = (int) $stUse->fetchColumn();

            if ($enUso > 0) {
                $pdo->prepare("UPDATE usuario_rol_catalogo SET estado = 'inactivo' WHERE id_rol = ?")->execute([$idRol]);
                $msg = 'El rol tiene usuarios asignados; se desactivó en lugar de eliminar.';
            } else {
                $pdo->prepare('DELETE FROM usuario_rol_catalogo WHERE id_rol = ?')->execute([$idRol]);
                $msg = 'Rol eliminado';
            }

            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
    }
?>