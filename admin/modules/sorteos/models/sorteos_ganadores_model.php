<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../../includes/image_upload_helper.php';
require_once __DIR__ . '/../../../../includes/sorteos_media_helper.php';

    $action = $_REQUEST['action'] ?? '';

    try {
        if ($action === 'list') {
            $id = (int)$_GET['id_sorteo'];
            $stmt = $pdo->prepare("SELECT * FROM sorteo_ganadores_fotos WHERE id_sorteo = ? ORDER BY id_foto DESC");
            $stmt->execute([$id]);
            echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        if ($action === 'upload') {
            $id_sorteo = (int)$_POST['id_sorteo'];
            
            // CORRECCIÓN: Se cambió 'token' por 'token_unico'
            $stmtSorteo = $pdo->prepare("SELECT token_unico FROM sorteos WHERE id_sorteo = ?");
            $stmtSorteo->execute([$id_sorteo]);
            $sorteo = $stmtSorteo->fetch();
            if (!$sorteo) throw new Exception("Sorteo no encontrado");
            
            $tokenSorteo = $sorteo['token_unico'];

            if (!isset($_FILES['foto'])) throw new Exception("No se cargó ninguna imagen");

            $resImg = image_upload_procesar(
                $_FILES['foto'],
                sorteos_media_path('ganadores'),
                'ganador_' . $id_sorteo . '_',
                1000
            );
            if (!$resImg['ok']) {
                throw new Exception($resImg['msg']);
            }
            $urlRelativa = $resImg['db_url'];

            $sql = "INSERT INTO sorteo_ganadores_fotos (id_sorteo, url_foto, token_unico) VALUES (?, ?, ?)";
            $pdo->prepare($sql)->execute([$id_sorteo, $urlRelativa, $tokenSorteo]);

            echo json_encode(['ok' => true]);
        }

        if ($action === 'delete') {
            $id_foto = (int)$_POST['id_foto'];
            $stmt = $pdo->prepare("SELECT url_foto FROM sorteo_ganadores_fotos WHERE id_foto = ?");
            $stmt->execute([$id_foto]);
            $foto = $stmt->fetch();
            
            if ($foto) {
                $path = __DIR__ . '/../../../../' . ltrim(str_replace(['../', './'], '', (string) $foto['url_foto']), '/');
                if (file_exists($path)) {
                    unlink($path);
                }
                $pdo->prepare("DELETE FROM sorteo_ganadores_fotos WHERE id_foto = ?")->execute([$id_foto]);
            }
            echo json_encode(['ok' => true]);
        }
    } catch (Throwable $e) {
        security_json_error($e);
    }
?>