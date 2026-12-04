<?php
require_once __DIR__ . '/../includes/security_helper.php';
// models/celebracion.php

security_session_start();

if (file_exists(__DIR__ . '/../core/db.php')) {
    require_once __DIR__ . '/../core/db.php';
}
require_once __DIR__ . '/../includes/image_upload_helper.php';

function celebracion_id_from_post(): int
{
    return (int) ($_POST['id_celebracion'] ?? $_POST['id_evento'] ?? 0);
}

/**
 * Valida el token CSRF para las acciones que mutan estado.
 * Lanza Exception si falla.
 */
function evento_require_csrf(): void
{
    $tokenPost    = $_POST['csrf_token'] ?? '';
    $tokenSession = $_SESSION['csrf_token'] ?? '';
    if ($tokenPost === '' || $tokenSession === '' || !hash_equals((string) $tokenSession, (string) $tokenPost)) {
        throw new Exception('Sesión no válida. Recarga la página e inténtalo de nuevo.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    header('Content-Type: application/json');
    $res = ['ok' => false, 'msg' => 'Error desconocido'];

    $accionesMutables = [
        'crear_evento', 'editar_evento', 'agregar_regalo', 'eliminar_regalo',
        'agregar_invitado', 'eliminar_invitado', 'reservar_regalo', 'editar_cantidad_solicitada',
        'realizar_regalo'
    ];

    try {
        if (in_array($_POST['accion'], $accionesMutables, true)) {
            evento_require_csrf();
        }

        // ---------------------------------------------------------
        // 1. CREAR EVENTO
        // ---------------------------------------------------------
        if ($_POST['accion'] === 'crear_evento') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Debes iniciar sesión");
            
            $uid = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
            $titulo = trim((string) ($_POST['titulo'] ?? ''));
            $idSexoRaw = (string) ($_POST['id_sexo'] ?? 'M');
            $idSexo = in_array($idSexoRaw, ['M', 'F'], true) ? $idSexoRaw : 'M';
            $idTipo = !empty($_POST['id_tipo']) ? intval($_POST['id_tipo']) : 6;
            $fecha = (string) ($_POST['fecha'] ?? '');
            $fechaEntrega = !empty($_POST['fecha_entrega']) ? (string) $_POST['fecha_entrega'] : null;
            $desc = trim((string) ($_POST['descripcion'] ?? ''));
            $privRaw = (string) ($_POST['privacidad'] ?? 'publico');
            $priv = in_array($privRaw, ['publico', 'privado'], true) ? $privRaw : 'publico';

            if ($titulo === '' || $fecha === '') {
                throw new Exception('Título y fecha son obligatorios.');
            }

            $codigo = strtoupper(substr(md5(uniqid('', true)), 0, 6));

            $urlImagen = '';
            if (isset($_FILES['imagen']) && (int) $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
                $resImg = image_upload_procesar($_FILES['imagen'], 'img/eventos/', 'evt_', 1280);
                if (!$resImg['ok']) {
                    throw new Exception($resImg['msg']);
                }
                $urlImagen = $resImg['db_url'];
            }

            $stmt = $pdo->prepare("INSERT INTO celebracion (id_usuario_creador, id_tipo, codigo_corto, titulo, id_sexo, fecha_evento, fecha_entrega, descripcion, privacidad, url_imagen_portada) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$uid, $idTipo, $codigo, $titulo, $idSexo, $fecha, $fechaEntrega, $desc, $priv, $urlImagen]);

            $res['ok'] = true;
            $res['msg'] = 'Celebración creada con éxito';
        }

        // ---------------------------------------------------------
        // 1.5 EDITAR EVENTO (ACTUALIZADO)
        // ---------------------------------------------------------
        elseif ($_POST['accion'] === 'editar_evento') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Acceso denegado");
            
            $uid = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
            $idEvento = celebracion_id_from_post();
            
            // Validar propiedad
            $check = $pdo->prepare("SELECT id_celebracion FROM celebracion WHERE id_celebracion = ? AND id_usuario_creador = ?");
            $check->execute([$idEvento, $uid]);
            if (!$check->fetch()) throw new Exception("No tienes permiso para editar esta celebración.");

            $titulo = trim((string) ($_POST['titulo'] ?? ''));
            $idSexoRaw = (string) ($_POST['id_sexo'] ?? 'M');
            $idSexo = in_array($idSexoRaw, ['M', 'F'], true) ? $idSexoRaw : 'M';
            $idTipo = !empty($_POST['id_tipo']) ? intval($_POST['id_tipo']) : 6;
            $fecha = (string) ($_POST['fecha'] ?? '');
            $fechaEntrega = !empty($_POST['fecha_entrega']) ? (string) $_POST['fecha_entrega'] : null;
            $desc = trim((string) ($_POST['descripcion'] ?? ''));
            $privRaw = (string) ($_POST['privacidad'] ?? 'publico');
            $priv = in_array($privRaw, ['publico', 'privado'], true) ? $privRaw : 'publico';

            if ($titulo === '' || $fecha === '') {
                throw new Exception('Título y fecha son obligatorios.');
            }

            $sqlImg = "";
            $params = [$titulo, $idSexo, $idTipo, $fecha, $fechaEntrega, $desc, $priv];

            if (isset($_FILES['imagen']) && (int) $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
                $resImg = image_upload_procesar($_FILES['imagen'], 'img/eventos/', 'evt_', 1280);
                if (!$resImg['ok']) {
                    throw new Exception($resImg['msg']);
                }
                $sqlImg = ", url_imagen_portada = ?";
                $params[] = $resImg['db_url'];
            }
            
            // Agregar ID al final
            $params[] = $idEvento;

            $sql = "UPDATE celebracion 
                    SET titulo = ?, id_sexo = ?, id_tipo = ?, fecha_evento = ?, fecha_entrega = ?, descripcion = ?, privacidad = ? $sqlImg
                    WHERE id_celebracion = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $res['ok'] = true;
            $res['msg'] = 'Celebración actualizada correctamente';
        }

        // 2. OBTENER TIPOS
        elseif ($_POST['accion'] === 'obtener_tipos_evento') {
            $stmt = $pdo->query("SELECT * FROM celebracion_tipo ORDER BY nombre ASC");
            $res['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $res['ok'] = true;
        }

        // 3. OBTENER CATEGORÍAS
        elseif ($_POST['accion'] === 'obtener_categorias') {
            $stmt = $pdo->query("SELECT id_categoria, nombre FROM categoria WHERE estado = 'activo' ORDER BY nombre ASC");
            $res['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $res['ok'] = true;
        }

        // 4. OBTENER MIS EVENTOS
        elseif ($_POST['accion'] === 'obtener_mis_eventos' || $_POST['accion'] === 'obtener_mis_celebraciones') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Acceso denegado");
            $uid = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
            require_once __DIR__ . '/../admin/includes/pagination_helper.php';

            $pageReq = max(1, (int) ($_POST['page'] ?? 1));
            $perPage = admin_pagination_allowed_per_page(
                isset($_POST['per_page']) ? (int) $_POST['per_page'] : null
            );

            $stmtCount = $pdo->prepare(
                'SELECT COUNT(*) FROM celebracion WHERE id_usuario_creador = ?'
            );
            $stmtCount->execute([$uid]);
            $totalRecords = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);

            $stmt = $pdo->prepare(
                "SELECT e.*, t.nombre as nombre_tipo, t.url_imagen_m, t.url_imagen_f
                 FROM celebracion e
                 LEFT JOIN celebracion_tipo t ON e.id_tipo = t.id_tipo
                 WHERE e.id_usuario_creador = :uid
                 ORDER BY e.fecha_creacion DESC
                 LIMIT :limit OFFSET :offset"
            );
            $stmt->bindValue(':uid', $uid, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $meta['per_page'], PDO::PARAM_INT);
            $stmt->bindValue(':offset', $meta['offset'], PDO::PARAM_INT);
            $stmt->execute();
            $res['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $res['page'] = $meta['page'];
            $res['per_page'] = $meta['per_page'];
            $res['total_items'] = $meta['total_items'];
            $res['total_pages'] = $meta['total_pages'];
            $res['ok'] = true;
        }

        // 5. OBTENER DETALLE EVENTO
        elseif ($_POST['accion'] === 'obtener_detalle_evento' || $_POST['accion'] === 'obtener_detalle_celebracion') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Acceso denegado");
            $uid = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
            $idEvento = celebracion_id_from_post();

            // LEFT JOIN para imágenes
            $stmt = $pdo->prepare("SELECT e.*, t.url_imagen_m, t.url_imagen_f, t.nombre as nombre_tipo FROM celebracion e LEFT JOIN celebracion_tipo t ON e.id_tipo = t.id_tipo WHERE e.id_celebracion = ? AND e.id_usuario_creador = ?");
            $stmt->execute([$idEvento, $uid]);
            $evento = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$evento) throw new Exception("Celebración no encontrada");

            // Traer dedicatoria de la reserva
            $stmtRegalos = $pdo->prepare("
                SELECT 
                    l.*, 
                    p.nombre as nombre_producto, 
                    p.url_imagen,
                    p.precio,
                    p.stock,
                    u.nombres as nombre_reserva,
                    u.apellidos as apellido_reserva,
                    u.whatsapp as telefono_reserva,
                    u.email as email_reserva,
                    r.estado as estado_reserva,
                    r.dedicatoria,
                    (SELECT COUNT(*) FROM celebracion_reserva sub 
                     WHERE sub.id_celebracion = l.id_celebracion 
                     AND sub.id_producto = l.id_producto 
                     AND sub.estado NOT IN ('rechazado', 'cancelado')
                    ) as cantidad_regalada_real
                FROM celebracion_lista_regalos l
                JOIN producto p ON l.id_producto = p.id_producto
                LEFT JOIN celebracion_reserva r ON (l.id_celebracion = r.id_celebracion AND l.id_producto = r.id_producto AND r.estado != 'cancelado')
                LEFT JOIN usuario u ON r.id_usuario_interesado = u.id_usuario
                WHERE l.id_celebracion = ?
            ");
            $stmtRegalos->execute([$idEvento]);
            $listaRegalos = $stmtRegalos->fetchAll(PDO::FETCH_ASSOC);

            $stmtInv = $pdo->prepare("SELECT * FROM celebracion_invitado WHERE id_celebracion = ?");
            $stmtInv->execute([$idEvento]);
            $listaInvitados = $stmtInv->fetchAll(PDO::FETCH_ASSOC);

            $res['ok'] = true;
            $res['evento'] = $evento;
            $res['regalos'] = $listaRegalos;
            $res['invitados'] = $listaInvitados;
        }

        // 6. BUSCAR PRODUCTOS
        elseif ($_POST['accion'] === 'buscar_producto') {
            $q = trim($_POST['query'] ?? '');
            $cat = !empty($_POST['id_categoria']) ? intval($_POST['id_categoria']) : 0;
            
            if (strlen($q) > 2) {
                $sql = "SELECT id_producto, nombre, url_imagen, precio 
                        FROM producto 
                        WHERE nombre LIKE ? 
                        AND estado = 'activo' 
                        AND precio > 0 
                        AND stock > 0 
                        AND url_imagen IS NOT NULL AND url_imagen != '' ";

                $params = ["%$q%"];

                if ($cat > 0) {
                    $sql .= " AND id_categoria = ? ";
                    $params[] = $cat;
                }

                $sql .= " LIMIT 20";

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $res['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $res['ok'] = true;
            } else {
                $res['data'] = [];
            }
        }

        // 7. AGREGAR REGALO
        elseif ($_POST['accion'] === 'agregar_regalo') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Acceso denegado");
            $idEvento = celebracion_id_from_post();
            $idProd = intval($_POST['id_producto']);
            
            $check = $pdo->prepare("SELECT 1 FROM celebracion_lista_regalos WHERE id_celebracion=? AND id_producto=?");
            $check->execute([$idEvento, $idProd]);
            if ($check->fetch()) throw new Exception("Este producto ya está en tu lista");

            $stmt = $pdo->prepare("INSERT INTO celebracion_lista_regalos (id_celebracion, id_producto) VALUES (?, ?)");
            $stmt->execute([$idEvento, $idProd]);
            $res['ok'] = true;
        }

        // 8. ELIMINAR REGALO
        elseif ($_POST['accion'] === 'eliminar_regalo') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Acceso denegado");
            $idEvento = celebracion_id_from_post();
            $idProducto = intval($_POST['id_producto']);
            
            $stmtReserva = $pdo->prepare("SELECT COUNT(*) FROM celebracion_reserva WHERE id_celebracion = ? AND id_producto = ? AND estado != 'cancelado'");
            $stmtReserva->execute([$idEvento, $idProducto]);
            if ($stmtReserva->fetchColumn() > 0) {
                throw new Exception("No se puede eliminar: Ya reservado.");
            }

            $stmt = $pdo->prepare("DELETE FROM celebracion_lista_regalos WHERE id_celebracion = ? AND id_producto = ?");
            $stmt->execute([$idEvento, $idProducto]); 
            $res['ok'] = true;
        }

        // 9. AGREGAR INVITADO
        elseif ($_POST['accion'] === 'agregar_invitado') {
            $idEvento = celebracion_id_from_post();
            $email = trim($_POST['email']);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO celebracion_invitado (id_celebracion, email_invitado) VALUES (?, ?)");
                    $stmt->execute([$idEvento, $email]);
                    $res['ok'] = true;
                } catch (PDOException $e) {
                    throw new Exception("Error al invitar.");
                }
            } else {
                throw new Exception("Correo inválido");
            }
        }

        // 9.5. ELIMINAR INVITADO
        elseif ($_POST['accion'] === 'eliminar_invitado') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Acceso denegado");
            
            $idEvento = celebracion_id_from_post();
            $email = trim($_POST['email']);

            try {
                $stmt = $pdo->prepare("DELETE FROM celebracion_invitado WHERE id_celebracion = ? AND email_invitado = ?");
                $stmt->execute([$idEvento, $email]);
                
                $res['ok'] = true;
                $res['msg'] = 'Invitado eliminado correctamente';
            } catch (PDOException $e) {
                throw new Exception("Error al eliminar el invitado.");
            }
        }
        
        // 10. RESERVAR REGALO (CON CANTIDAD MÚLTIPLE)
        elseif ($_POST['accion'] === 'reservar_regalo') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Debes iniciar sesión para reservar.");

            $idUsuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['usuario']['id'];
            $idEvento = celebracion_id_from_post();
            $idProducto = intval($_POST['id_producto']);
            $dedicatoria = $_POST['dedicatoria'] ?? '';
            // Nueva variable: Cantidad a reservar (por defecto 1)
            $cantidadReservar = isset($_POST['cantidad_reserva']) ? intval($_POST['cantidad_reserva']) : 1;

            if ($cantidadReservar <= 0) throw new Exception("Cantidad inválida.");

            $stmtUser = $pdo->prepare("SELECT telefono FROM usuario WHERE id_usuario = ?");
            $stmtUser->execute([$idUsuario]);
            $telefono = $stmtUser->fetchColumn();

            if (empty($telefono)) {
                echo json_encode(['ok' => false, 'msg' => 'FaltaTelefono']);
                exit;
            }

            $stmtReal = $pdo->prepare("SELECT COUNT(*) FROM celebracion_reserva WHERE id_celebracion = ? AND id_producto = ? AND estado NOT IN ('rechazado', 'cancelado')");
            $stmtReal->execute([$idEvento, $idProducto]);
            $cantidadReservadaReal = $stmtReal->fetchColumn();

            $stmtSol = $pdo->prepare("SELECT cantidad_solicitada FROM celebracion_lista_regalos WHERE id_celebracion = ? AND id_producto = ?");
            $stmtSol->execute([$idEvento, $idProducto]);
            $cantidadSolicitada = $stmtSol->fetchColumn();

            if (!$cantidadSolicitada) throw new Exception("Producto no encontrado en la lista.");
            
            // Verificar si hay espacio suficiente para la cantidad solicitada
            $espacioDisponible = $cantidadSolicitada - $cantidadReservadaReal;
            if ($cantidadReservar > $espacioDisponible) {
                throw new Exception("Solo quedan disponibles $espacioDisponible unidades de este regalo.");
            }

            // Crear registros por CADA unidad reservada
            $stmtInsert = $pdo->prepare("INSERT INTO celebracion_reserva (id_celebracion, id_producto, id_usuario_interesado, estado, dedicatoria) VALUES (?, ?, ?, 'reservado', ?)");
            
            for ($i = 0; $i < $cantidadReservar; $i++) {
                $stmtInsert->execute([$idEvento, $idProducto, $idUsuario, $dedicatoria]);
            }

            // Actualizar caché sumando la cantidad exacta
            $stmtUpdate = $pdo->prepare("UPDATE celebracion_lista_regalos SET cantidad_regalada = cantidad_regalada + ? WHERE id_celebracion = ? AND id_producto = ?");
            $stmtUpdate->execute([$cantidadReservar, $idEvento, $idProducto]);

            $res['ok'] = true;
            $res['msg'] = '¡Reserva exitosa! Te contactaremos al WhatsApp.';
        }

        // 11. EDITAR CANTIDAD SOLICITADA
        elseif ($_POST['accion'] === 'editar_cantidad_solicitada') {
            if (!isset($_SESSION['usuario'])) throw new Exception("Acceso denegado");

            $idEvento = celebracion_id_from_post();
            $idProducto = intval($_POST['id_producto']);
            $nuevaCantidad = intval($_POST['cantidad']);

            if ($nuevaCantidad < 1) throw new Exception("La cantidad debe ser al menos 1.");

            // Validar reservas reales
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM celebracion_reserva WHERE id_celebracion = ? AND id_producto = ? AND estado NOT IN ('rechazado', 'cancelado')");
            $stmtCount->execute([$idEvento, $idProducto]);
            $regaladosReales = $stmtCount->fetchColumn();

            if ($regaladosReales > 0) {
                throw new Exception("No puedes modificar la cantidad porque ya hay reservas activas ($regaladosReales).");
            }

            $stmt = $pdo->prepare("UPDATE celebracion_lista_regalos SET cantidad_solicitada = ? WHERE id_celebracion = ? AND id_producto = ?");
            $stmt->execute([$nuevaCantidad, $idEvento, $idProducto]);

            $res['ok'] = true;
            $res['msg'] = 'Cantidad actualizada correctamente.';
        }

        elseif ($_POST['accion'] === 'obtener_ultimos_eventos') {
            $eventos = obtenerUltimosEventosPublicos($pdo, 5);
            $res['data'] = $eventos;
            $res['ok'] = true;
        }

    } catch (Exception $e) {
        $res['msg'] = $e->getMessage();
    }

    echo json_encode($res);
    exit;
}

function obtenerEventoPorCodigo($pdo, $codigo) {
    $stmt = $pdo->prepare("SELECT e.*, t.nombre as nombre_tipo, t.url_imagen_m, t.url_imagen_f, u.nombres, u.apellidos FROM celebracion e JOIN usuario u ON e.id_usuario_creador=u.id_usuario LEFT JOIN celebracion_tipo t ON e.id_tipo = t.id_tipo WHERE e.codigo_corto=?");
    $stmt->execute([$codigo]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function obtenerRegalosPublicos($pdo, $idEvento) {
    // Calculamos 'cantidad_regalada_real' al vuelo
    $sql = "
        SELECT 
            l.*, 
            p.nombre, p.precio, p.url_imagen, p.descripcion,
            (SELECT COUNT(*) 
             FROM celebracion_reserva r 
             WHERE r.id_celebracion = l.id_celebracion 
               AND r.id_producto = l.id_producto 
               AND r.estado NOT IN ('rechazado', 'cancelado')
            ) as cantidad_regalada_real
        FROM celebracion_lista_regalos l 
        JOIN producto p ON l.id_producto = p.id_producto 
        WHERE l.id_celebracion = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idEvento]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerUltimosEventosPublicos($pdo, $limite = 5) {
    try {
        $sql = "SELECT 
                    e.titulo, 
                    e.codigo_corto as codigo_acceso, 
                    e.fecha_evento, 
                    e.url_imagen_portada,
                    e.id_sexo,  /* <--- ESTA LÍNEA ES OBLIGATORIA */
                    u.nombres as organizador,
                    t.url_imagen_m,
                    t.url_imagen_f
                FROM celebracion e
                INNER JOIN usuario u ON e.id_usuario_creador = u.id_usuario
                LEFT JOIN celebracion_tipo t ON e.id_tipo = t.id_tipo
                WHERE e.privacidad = 'publico' 
                AND e.estado = 'activo' 
                ORDER BY e.id_celebracion DESC 
                LIMIT :limite";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

?>