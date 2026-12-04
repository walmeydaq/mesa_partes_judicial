<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../../includes/image_upload_helper.php';
require_once __DIR__ . '/../../../../includes/banner_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? $_POST['action'] ?? 'list';

    try {
        // Aumentar memoria para imágenes HD
        ini_set('memory_limit', '256M');

        // --- LISTAR BANNERS ---
        if ($method === 'GET' && $action === 'list') {
            $sortCol = $_GET['sort'] ?? 'orden';
            $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));

            $allowedSorts = [
                'id_banner' => 'id_banner',
                'titulo' => 'titulo',
                'ubicacion' => 'ubicacion',
                'orden' => 'orden',
                'estado' => 'estado',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'orden';
            }
            $orderColSql = $allowedSorts[$sortCol];
            if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
                $sortDir = 'ASC';
            }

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

            $where = [];
            $params = [];

            $ubicacionFiltro = trim((string) ($_GET['ubicacion'] ?? ''));
            $ubicacionesValidas = ['principal', 'ofertas', 'pie_pagina', 'cuenta_usuario', 'login', 'noticias_sidebar', 'perfil_afiliado'];
            if ($ubicacionFiltro !== '' && in_array($ubicacionFiltro, $ubicacionesValidas, true)) {
                $where[] = 'ubicacion = :ubicacion';
                $params[':ubicacion'] = $ubicacionFiltro;
            }

            $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
            if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
                $where[] = 'estado = :estado';
                $params[':estado'] = $estadoFiltro;
            }

            $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

            $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM banner' . $whereSql);
            $stmtCount->execute($params);
            $totalItems = (int) $stmtCount->fetchColumn();
            $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

            $sql = 'SELECT * FROM banner' . $whereSql
                . ' ORDER BY ' . $orderColSql . ' ' . $sortDir
                . ', id_banner DESC LIMIT '
                . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode([
                'ok' => true,
                'data' => $banners,
                'total_items' => $meta['total_items'],
                'per_page' => $meta['per_page'],
                'page' => $meta['page'],
                'total_pages' => $meta['total_pages'],
                'pages' => $meta['total_pages'],
                'current' => $meta['page'],
            ]);
            exit;
        }

        // --- GUARDAR / ACTUALIZAR ---
        if ($method === 'POST' && $action === 'save') {
            $id = (int)($_POST['id_banner'] ?? 0);
            $titulo = trim($_POST['titulo'] ?? '');
            // RECIBIMOS LA URL AQUÍ
            $urlSeccion = trim($_POST['url_seccion'] ?? ''); 
            
            $ubicacion = $_POST['ubicacion'] ?? 'principal';
            $ubicacionesValidasSave = ['principal', 'ofertas', 'pie_pagina', 'cuenta_usuario', 'login', 'noticias_sidebar', 'perfil_afiliado'];
            if (!in_array($ubicacion, $ubicacionesValidasSave, true)) {
                $ubicacion = 'principal';
            }
            $orden = (int)($_POST['orden'] ?? 0);
            $estado = $_POST['estado'] ?? 'activo';
            $eliminarImagen = (string) ($_POST['eliminar_imagen'] ?? '0') === '1';

            if ($titulo === '') {
                echo json_encode(['ok' => false, 'msg' => 'El título es obligatorio']);
                exit;
            }

            // --- PROCESAR IMAGEN ---
            $urlImagen = null;

            if (!empty($_FILES['imagen']['name'])) {
                if ($ubicacion === 'principal') {
                    $maxAncho = 1366;
                } elseif ($ubicacion === 'perfil_afiliado') {
                    $maxAncho = 620;
                } elseif ($ubicacion === 'login') {
                    $maxAncho = 800;
                } else {
                    $maxAncho = 600;
                }
                $resImg = image_upload_procesar(
                    $_FILES['imagen'],
                    'img/banners/',
                    'ban_',
                    $maxAncho
                );
                if (!$resImg['ok']) {
                    echo json_encode(['ok' => false, 'msg' => $resImg['msg']], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $urlImagen = $resImg['db_url'];
            }

            if ($id > 0 && $eliminarImagen && !$urlImagen) {
                echo json_encode(['ok' => false, 'msg' => 'Seleccione una nueva imagen para el banner.']);
                exit;
            }

            // --- UPDATE O INSERT ---
            if ($id > 0) {
                if ($urlImagen) {
                    // Borrar anterior
                    $stmt = $pdo->prepare("SELECT url_imagen FROM banner WHERE id_banner = :id");
                    $stmt->execute([':id' => $id]);
                    $oldUrl = $stmt->fetchColumn();
                    
                    if ($oldUrl && file_exists(__DIR__ . '/../../../../' . ltrim(str_replace(['../', './'], '', (string) $oldUrl), '/'))) {
                        @unlink(__DIR__ . '/../../../../' . ltrim(str_replace(['../', './'], '', (string) $oldUrl), '/'));
                    }
                    
                    // ACTUALIZAMOS TAMBIÉN LA URL_SECCION
                    $sql = "UPDATE banner SET titulo=:t, url_seccion=:url, ubicacion=:u, orden=:o, estado=:e, url_imagen=:img WHERE id_banner=:id";
                    $params = [':t'=>$titulo, ':url'=>$urlSeccion, ':u'=>$ubicacion, ':o'=>$orden, ':e'=>$estado, ':img'=>$urlImagen, ':id'=>$id];
                } else {
                    // ACTUALIZAMOS TAMBIÉN LA URL_SECCION
                    $sql = "UPDATE banner SET titulo=:t, url_seccion=:url, ubicacion=:u, orden=:o, estado=:e WHERE id_banner=:id";
                    $params = [':t'=>$titulo, ':url'=>$urlSeccion, ':u'=>$ubicacion, ':o'=>$orden, ':e'=>$estado, ':id'=>$id];
                }
                $pdo->prepare($sql)->execute($params);
                banner_invalidar_cache();
                echo json_encode(['ok' => true, 'msg' => 'Banner actualizado correctamente']);

            } else {
                if (!$urlImagen) {
                    echo json_encode(['ok' => false, 'msg' => 'La imagen es obligatoria para nuevos banners']); exit;
                }
                // INSERTAMOS TAMBIÉN LA URL_SECCION
                $sql = "INSERT INTO banner (titulo, url_seccion, ubicacion, orden, estado, url_imagen) VALUES (:t, :url, :u, :o, :e, :img)";
                $pdo->prepare($sql)->execute([
                    ':t'=>$titulo, 
                    ':url'=>$urlSeccion, 
                    ':u'=>$ubicacion, 
                    ':o'=>$orden, 
                    ':e'=>$estado, 
                    ':img'=>$urlImagen
                ]);
                banner_invalidar_cache($ubicacion);
                echo json_encode(['ok' => true, 'msg' => 'Banner registrado correctamente']);
            }
            exit;
        }

        // --- SUBIR / BAJAR ORDEN (misma ubicación) ---
        if ($method === 'POST' && $action === 'move_orden') {
            $idBanner = (int) ($_POST['id_banner'] ?? 0);
            $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));

            if ($idBanner <= 0 || !in_array($direction, ['up', 'down'], true)) {
                echo json_encode(['ok' => false, 'msg' => 'Solicitud de orden inválida.']);
                exit;
            }

            $stmtBanner = $pdo->prepare('SELECT id_banner, ubicacion, orden FROM banner WHERE id_banner = :id');
            $stmtBanner->execute([':id' => $idBanner]);
            $banner = $stmtBanner->fetch(PDO::FETCH_ASSOC);

            if (!$banner) {
                echo json_encode(['ok' => false, 'msg' => 'Banner no encontrado.']);
                exit;
            }

            $stmtList = $pdo->prepare(
                'SELECT id_banner, orden FROM banner WHERE ubicacion = :u ORDER BY orden ASC, id_banner ASC'
            );
            $stmtList->execute([':u' => $banner['ubicacion']]);
            $rows = $stmtList->fetchAll(PDO::FETCH_ASSOC);

            $index = null;
            foreach ($rows as $i => $row) {
                if ((int) $row['id_banner'] === $idBanner) {
                    $index = $i;
                    break;
                }
            }

            if ($index === null) {
                echo json_encode(['ok' => false, 'msg' => 'Banner no encontrado en su ubicación.']);
                exit;
            }

            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swapIndex < 0 || $swapIndex >= count($rows)) {
                echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.']);
                exit;
            }

            $current = $rows[$index];
            $neighbor = $rows[$swapIndex];

            $pdo->beginTransaction();
            $stmtSwap = $pdo->prepare('UPDATE banner SET orden = :orden WHERE id_banner = :id');
            $stmtSwap->execute([':orden' => (int) $neighbor['orden'], ':id' => (int) $current['id_banner']]);
            $stmtSwap->execute([':orden' => (int) $current['orden'], ':id' => (int) $neighbor['id_banner']]);
            $pdo->commit();

            banner_invalidar_cache((string) ($banner['ubicacion'] ?? ''));
            echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.']);
            exit;
        }

        // --- ELIMINAR ---
        if ($method === 'POST' && $action === 'delete') {
            $id = (int)$_POST['id_banner'];
            
            $stmt = $pdo->prepare("SELECT url_imagen, ubicacion FROM banner WHERE id_banner = :id");
            $stmt->execute([':id' => $id]);
            $rowBanner = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $url = $rowBanner['url_imagen'] ?? null;
            $ubicacionDel = (string) ($rowBanner['ubicacion'] ?? '');

            if ($url && file_exists(__DIR__ . '/../../../../' . ltrim(str_replace(['../', './'], '', (string) $url), '/'))) {
                @unlink(__DIR__ . '/../../../../' . ltrim(str_replace(['../', './'], '', (string) $url), '/'));
            }

            $pdo->prepare("DELETE FROM banner WHERE id_banner = :id")->execute([':id' => $id]);
            banner_invalidar_cache($ubicacionDel !== '' ? $ubicacionDel : null);
            echo json_encode(['ok' => true, 'msg' => 'Banner eliminado']);
            exit;
        }

    } catch (Throwable $e) {
        security_json_error($e);
    }
?>