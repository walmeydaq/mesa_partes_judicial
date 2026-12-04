<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/legajo_helper.php';

$pdo = $GLOBALS['pdo'];
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'listar');

function cat_tabla(): string
{
    $tabla = (string) ($_GET['tabla'] ?? $_POST['tabla'] ?? '');
    if ($tabla !== 'personal' && $tabla !== 'parte' && !legajo_tabla_catalogo($tabla)) {
        throw new RuntimeException('Catálogo no válido.');
    }

    return $tabla;
}

function cat_txt(string $key, int $max): string
{
    $txt = trim((string) ($_POST[$key] ?? ''));
    if (mb_strlen($txt) > $max) {
        $txt = mb_substr($txt, 0, $max);
    }

    return $txt;
}

try {
    if ($action === 'tablas') {
        $lista = legajo_catalogos_simples();
        $lista['personal'] = 'Personal';
        $lista['parte'] = 'Partes';
        $out = [];
        foreach ($lista as $id => $nombre) {
            $out[] = ['id' => $id, 'nombre' => $nombre];
        }
        echo json_encode(['ok' => true, 'data' => $out], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $tabla = cat_tabla();

    if ($action === 'opciones') {
        echo json_encode([
            'ok' => true,
            'areas' => legajo_opciones($pdo, 'area_trabajo'),
            'cargos' => legajo_opciones($pdo, 'cargo'),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'listar') {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? 15));
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = '1=1';
        $params = [];
        if ($q !== '') {
            if ($tabla === 'personal') {
                $where = '(codigo LIKE ? OR nombres LIKE ? OR apellido_paterno LIKE ?)';
                $like = '%' . $q . '%';
                $params = [$like, $like, $like];
            } elseif ($tabla === 'parte') {
                $where = '(codigo LIKE ? OR razon_social LIKE ? OR nombres LIKE ? OR numero_doc LIKE ?)';
                $like = '%' . $q . '%';
                $params = [$like, $like, $like, $like];
            } else {
                $where = '(codigo LIKE ? OR descripcion LIKE ?)';
                $like = '%' . $q . '%';
                $params = [$like, $like];
            }
        }
        $stCount = $pdo->prepare("SELECT COUNT(*) FROM `{$tabla}` WHERE {$where}");
        $stCount->execute($params);
        $meta = admin_pagination_meta($page, $perPage, (int) $stCount->fetchColumn());
        $st = $pdo->prepare(
            "SELECT * FROM `{$tabla}` WHERE {$where} ORDER BY id DESC LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
        );
        $st->execute($params);
        echo json_encode([
            'ok' => true,
            'data' => $st->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'pagination' => $meta,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar') {
        $id = (int) ($_POST['id'] ?? 0);
        $codigo = cat_txt('codigo', $tabla === 'parte' ? 8 : 12);
        $estado = ($_POST['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
        if ($codigo === '' || !preg_match('/^[A-Za-z0-9]+$/', $codigo)) {
            throw new RuntimeException('El código solo admite letras y números.');
        }
        if ($tabla === 'parte') {
            $codigo = str_pad($codigo, 8, '0', STR_PAD_LEFT);
        }
        $dup = $pdo->prepare("SELECT id FROM `{$tabla}` WHERE codigo = ? AND id <> ? LIMIT 1");
        $dup->execute([$codigo, $id]);
        if ((int) $dup->fetchColumn() > 0) {
            throw new RuntimeException('Ese código ya existe.');
        }

        if ($tabla === 'personal') {
            $nombres = cat_txt('nombres', 80);
            if ($nombres === '') {
                throw new RuntimeException('Indique los nombres.');
            }
            $vals = [
                $codigo, $nombres, cat_txt('apellido_paterno', 80), cat_txt('apellido_materno', 80),
                (int) ($_POST['id_area_trabajo'] ?? 0) ?: null,
                (int) ($_POST['id_cargo'] ?? 0) ?: null,
                $estado,
            ];
            if ($id > 0) {
                $vals[] = $id;
                $pdo->prepare(
                    'UPDATE personal SET codigo=?, nombres=?, apellido_paterno=?, apellido_materno=?, id_area_trabajo=?, id_cargo=?, estado=? WHERE id=?'
                )->execute($vals);
            } else {
                $pdo->prepare(
                    'INSERT INTO personal (codigo, nombres, apellido_paterno, apellido_materno, id_area_trabajo, id_cargo, estado) VALUES (?,?,?,?,?,?,?)'
                )->execute($vals);
            }
        } elseif ($tabla === 'parte') {
            $tipo = ($_POST['tipo_persona'] ?? '') === 'juridica' ? 'juridica' : 'natural';
            $vals = [
                $codigo, $tipo, cat_txt('numero_doc', 11), cat_txt('ape_paterno', 150), cat_txt('ape_materno', 150),
                cat_txt('nombres', 150), cat_txt('razon_social', 150), cat_txt('direccion', 120),
                cat_txt('telefono', 120), cat_txt('correo', 120), $estado,
            ];
            if ($id > 0) {
                $vals[] = $id;
                $pdo->prepare(
                    'UPDATE parte SET codigo=?, tipo_persona=?, numero_doc=?, ape_paterno=?, ape_materno=?, nombres=?, razon_social=?, direccion=?, telefono=?, correo=?, estado=? WHERE id=?'
                )->execute($vals);
            } else {
                $pdo->prepare(
                    'INSERT INTO parte (codigo, tipo_persona, numero_doc, ape_paterno, ape_materno, nombres, razon_social, direccion, telefono, correo, estado) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
                )->execute($vals);
            }
        } else {
            $desc = cat_txt('descripcion', 200);
            if ($desc === '') {
                throw new RuntimeException('Indique la descripción.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE `{$tabla}` SET codigo = ?, descripcion = ?, estado = ? WHERE id = ?")
                    ->execute([$codigo, $desc, $estado, $id]);
            } else {
                $pdo->prepare("INSERT INTO `{$tabla}` (codigo, descripcion, estado) VALUES (?, ?, ?)")
                    ->execute([$codigo, $desc, $estado]);
            }
        }
        echo json_encode(['ok' => true, 'msg' => 'Catálogo guardado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e);
}
