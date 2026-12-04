<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_plan_helper.php';
require_once __DIR__ . '/directorio_horario_helper.php';
require_once __DIR__ . '/directorio_social_helper.php';
require_once __DIR__ . '/image_upload_helper.php';

date_default_timezone_set('America/Lima');

function directorio_catalogo_url(string $slug): string
{
    $slug = trim($slug);
    if ($slug === '') {
        return '';
    }

    return '/' . rawurlencode($slug) . '/catalogo';
}

/**
 * @return array<string, array{label:string, css_class:string, preview:string}>
 */
function directorio_catalogo_fondos_presets(): array
{
    return [
        'clasico' => [
            'label' => 'Clásico',
            'css_class' => 'af-cat-bg--clasico',
            'preview' => 'img/catalogo_fondos/clasico.webp',
        ],
        'elegante' => [
            'label' => 'Elegante',
            'css_class' => 'af-cat-bg--elegante',
            'preview' => 'img/catalogo_fondos/elegante.webp',
        ],
        'moderno' => [
            'label' => 'Moderno',
            'css_class' => 'af-cat-bg--moderno',
            'preview' => 'img/catalogo_fondos/moderno.webp',
        ],
        'natural' => [
            'label' => 'Natural',
            'css_class' => 'af-cat-bg--natural',
            'preview' => 'img/catalogo_fondos/natural.webp',
        ],
    ];
}

function directorio_catalogo_config_obtener(PDO $pdo, int $idAfiliado): array
{
    $st = $pdo->prepare(
        'SELECT id_afiliado, catalogo_activo, pedido_activo, vista_categorias, visitas, fondo_tipo, fondo_preset, fondo_personalizado, titulo_catalogo, fecha_actualizacion
         FROM directorio_afiliado_catalogo_config WHERE id_afiliado = ? LIMIT 1'
    );
    $st->execute([$idAfiliado]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return [
            'id_afiliado' => $idAfiliado,
            'catalogo_activo' => 0,
            'pedido_activo' => 1,
            'vista_categorias' => 'combo',
            'visitas' => 0,
            'fondo_tipo' => 'predeterminado',
            'fondo_preset' => 'clasico',
            'fondo_personalizado' => null,
            'titulo_catalogo' => null,
            'fecha_actualizacion' => null,
        ];
    }

    $row['catalogo_activo'] = (int) ($row['catalogo_activo'] ?? 0);
    $row['pedido_activo'] = (int) ($row['pedido_activo'] ?? 1);
    $vista = (string) ($row['vista_categorias'] ?? 'combo');
    $row['vista_categorias'] = in_array($vista, ['combo', 'acordeon'], true) ? $vista : 'combo';
    $row['visitas'] = (int) ($row['visitas'] ?? 0);
    if (empty($row['fondo_preset'])) {
        $row['fondo_preset'] = 'clasico';
    }

    return $row;
}

function directorio_catalogo_format_visitas_label(int $visitas): string
{
    return directorio_format_visitas_label($visitas);
}

function directorio_catalogo_config_asegurar(PDO $pdo, int $idAfiliado): void
{
    $st = $pdo->prepare('SELECT 1 FROM directorio_afiliado_catalogo_config WHERE id_afiliado = ? LIMIT 1');
    $st->execute([$idAfiliado]);
    if ($st->fetchColumn()) {
        return;
    }

    $pdo->prepare(
        'INSERT INTO directorio_afiliado_catalogo_config (id_afiliado, catalogo_activo, pedido_activo, vista_categorias, fondo_tipo, fondo_preset)
         VALUES (?, 0, 1, \'combo\', \'predeterminado\', \'clasico\')'
    )->execute([$idAfiliado]);
}

/**
 * @param array<string,mixed> $afiliadoRow
 */
function directorio_catalogo_plan_habilitado(PDO $pdo, array $afiliadoRow): bool
{
    $features = directorio_afiliado_plan_features($pdo, $afiliadoRow);

    return !empty($features['catalogo']);
}

/**
 * @param array<string,mixed> $afiliadoRow
 */
function directorio_catalogo_publico_habilitado(PDO $pdo, array $afiliadoRow): bool
{
    if (($afiliadoRow['estado'] ?? '') !== 'activo') {
        return false;
    }

    $features = directorio_afiliado_plan_features($pdo, $afiliadoRow);
    if (empty($features['perfil_publico']) || empty($features['catalogo'])) {
        return false;
    }

    $idAfiliado = (int) ($afiliadoRow['id_afiliado'] ?? 0);
    if ($idAfiliado <= 0) {
        return false;
    }

    $cfg = directorio_catalogo_config_obtener($pdo, $idAfiliado);

    return (int) ($cfg['catalogo_activo'] ?? 0) === 1;
}

function directorio_catalogo_slug_item(string $nombre): string
{
    $slug = directorio_slugify($nombre);
    if (mb_strlen($slug) > 180) {
        $slug = mb_substr($slug, 0, 180, 'UTF-8');
        $slug = rtrim($slug, '-');
    }

    return $slug !== '' ? $slug : 'item';
}

function directorio_catalogo_item_slug_validar(PDO $pdo, int $idAfiliado, string $slugRaw, int $excludeId = 0): string
{
    $slug = directorio_catalogo_slug_item($slugRaw);
    $base = $slug;
    $i = 2;

    while (true) {
        $sql = 'SELECT id_item FROM directorio_afiliado_catalogo_item WHERE id_afiliado = ? AND slug = ?';
        $params = [$idAfiliado, $slug];
        if ($excludeId > 0) {
            $sql .= ' AND id_item <> ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if (!$st->fetchColumn()) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
    }
}

function directorio_catalogo_categoria_slug_validar(PDO $pdo, int $idAfiliado, string $slugRaw, int $excludeId = 0): string
{
    $slug = directorio_catalogo_slug_item($slugRaw);
    $base = $slug;
    $i = 2;

    while (true) {
        $sql = 'SELECT id_categoria FROM directorio_afiliado_catalogo_categoria WHERE id_afiliado = ? AND slug = ?';
        $params = [$idAfiliado, $slug];
        if ($excludeId > 0) {
            $sql .= ' AND id_categoria <> ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if (!$st->fetchColumn()) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
    }
}

function directorio_catalogo_upload_dir(int $idAfiliado): string
{
    return 'img/afiliados/catalogo/' . max(1, $idAfiliado);
}

function directorio_catalogo_subir_imagen(string $field, int $idAfiliado, string $prefix = 'cat_'): array
{
    if (empty($_FILES[$field]) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'msg' => 'Sin archivo', 'db_url' => null];
    }

    return image_upload_procesar(
        $_FILES[$field],
        directorio_catalogo_upload_dir($idAfiliado) . '/',
        $prefix,
        1600,
        5 * 1024 * 1024
    );
}

function directorio_catalogo_eliminar_imagen(?string $path): void
{
    if ($path === null || trim($path) === '') {
        return;
    }
    $path = str_replace(['\\', '..'], ['/', ''], trim($path));
    if (!str_starts_with($path, 'img/afiliados/catalogo/')) {
        return;
    }
    $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * @param list<array{nombre:string,cantidad:int,precio:?float,subtotal:?float}> $lineas
 */
function directorio_catalogo_pedido_whatsapp_url(
    string $whatsapp,
    string $nombreComercial,
    array $lineas,
    string $notas = ''
): string {
    $phone = directorio_afiliado_whatsapp_digits($whatsapp);
    if ($phone === '') {
        return '';
    }

    $nombre = trim($nombreComercial) !== '' ? trim($nombreComercial) : 'su negocio';
    $msg = "Hola, vi el catálogo de {$nombre} y deseo realizar el siguiente pedido:\n\n";
    $total = 0.0;
    $tienePrecio = false;

    foreach ($lineas as $linea) {
        $cant = max(1, (int) ($linea['cantidad'] ?? 1));
        $nom = trim((string) ($linea['nombre'] ?? 'Ítem'));
        $precio = isset($linea['precio']) && $linea['precio'] !== null && $linea['precio'] !== ''
            ? (float) $linea['precio']
            : null;
        $sub = $precio !== null ? round($precio * $cant, 2) : null;

        if ($sub !== null) {
            $tienePrecio = true;
            $total += $sub;
            $msg .= "• {$cant}x {$nom} — S/ " . number_format($sub, 2, '.', '') . "\n";
        } else {
            $msg .= "• {$cant}x {$nom}\n";
        }
    }

    if ($tienePrecio) {
        $msg .= "\nTotal referencial: S/ " . number_format($total, 2, '.', '');
    }

    $notas = trim($notas);
    if ($notas !== '') {
        $msg .= "\nNotas: {$notas}";
    }

    return 'https://api.whatsapp.com/send?phone=' . rawurlencode($phone)
        . '&text=' . rawurlencode($msg);
}

/**
 * @param array<string,mixed> $afiliadoRow
 * @return array{abierto:bool,estado_texto:string,puede_enviar_pedido:bool,whatsapp:string}
 */
function directorio_catalogo_estado_publico(PDO $pdo, array $afiliadoRow): array
{
    $features = directorio_afiliado_plan_features($pdo, $afiliadoRow);
    $idAfiliado = (int) ($afiliadoRow['id_afiliado'] ?? 0);
    $cfg = directorio_catalogo_config_obtener($pdo, $idAfiliado);
    $pedidoActivo = (int) ($cfg['pedido_activo'] ?? 1) === 1;
    $mostrarHorario = !empty($features['horarios']);
    $abierto = !$mostrarHorario || directorio_afiliado_en_horario_activo($pdo, $idAfiliado);
    $estadoTexto = $abierto ? 'Abierto ahora' : 'Fuera de horario de atención';
    $whatsapp = !empty($features['whatsapp_celular']) ? trim((string) ($afiliadoRow['whatsapp'] ?? '')) : '';

    return [
        'abierto' => $abierto,
        'estado_texto' => $estadoTexto,
        'pedido_activo' => $pedidoActivo,
        'puede_enviar_pedido' => $pedidoActivo && $abierto && $whatsapp !== '',
        'whatsapp' => $whatsapp,
    ];
}

/**
 * @param array<string,mixed> $config
 * @return array{tipo:string,clase:string,imagen:?string}
 */
function directorio_catalogo_fondo_publico(array $config): array
{
    $presets = directorio_catalogo_fondos_presets();
    $tipo = (string) ($config['fondo_tipo'] ?? 'predeterminado');
    $preset = (string) ($config['fondo_preset'] ?? 'clasico');
    if (!isset($presets[$preset])) {
        $preset = 'clasico';
    }

    if ($tipo === 'personalizado' && !empty($config['fondo_personalizado'])) {
        return [
            'tipo' => 'personalizado',
            'clase' => 'af-cat-bg--custom',
            'imagen' => directorio_imagen_url((string) $config['fondo_personalizado']),
        ];
    }

    return [
        'tipo' => 'predeterminado',
        'clase' => $presets[$preset]['css_class'],
        'imagen' => null,
    ];
}

/**
 * @param list<int> $idsItem
 * @return array{
 *   atributos: array<int, list<array{titulo:string,valor:string}>>,
 *   galeria: array<int, list<string>>
 * }
 */
function directorio_catalogo_items_batch_context(PDO $pdo, array $idsItem): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $idsItem), static fn(int $id): bool => $id > 0)));
    $context = [
        'atributos' => [],
        'galeria' => [],
    ];

    if ($ids === []) {
        return $context;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stAttr = $pdo->prepare(
        "SELECT id_item, titulo, valor FROM directorio_afiliado_catalogo_atributo
         WHERE id_item IN ($placeholders)
         ORDER BY id_item ASC, orden ASC, id_atributo ASC"
    );
    $stAttr->execute($ids);
    while ($row = $stAttr->fetch(PDO::FETCH_ASSOC)) {
        $idItem = (int) ($row['id_item'] ?? 0);
        if ($idItem <= 0) {
            continue;
        }
        $context['atributos'][$idItem][] = [
            'titulo' => (string) ($row['titulo'] ?? ''),
            'valor' => (string) ($row['valor'] ?? ''),
        ];
    }

    $stGal = $pdo->prepare(
        "SELECT id_item, url_imagen FROM directorio_afiliado_catalogo_imagen
         WHERE id_item IN ($placeholders)
         ORDER BY id_item ASC, orden ASC, id_imagen ASC"
    );
    $stGal->execute($ids);
    $galCount = [];
    while ($row = $stGal->fetch(PDO::FETCH_ASSOC)) {
        $idItem = (int) ($row['id_item'] ?? 0);
        if ($idItem <= 0) {
            continue;
        }
        $galCount[$idItem] = ($galCount[$idItem] ?? 0);
        if ($galCount[$idItem] >= 4) {
            continue;
        }
        $context['galeria'][$idItem][] = directorio_imagen_url((string) ($row['url_imagen'] ?? ''));
        $galCount[$idItem]++;
    }

    return $context;
}

/**
 * @param array<string,mixed> $row
 * @param array<string,mixed>|null $batchContext
 * @return array<string,mixed>
 */
function directorio_catalogo_formatear_item(PDO $pdo, array $row, bool $publico = true, ?array $batchContext = null): array
{
    $idItem = (int) ($row['id_item'] ?? 0);
    $atributos = [];
    $galeria = [];

    if ($idItem > 0) {
        if (is_array($batchContext)) {
            $atributos = $batchContext['atributos'][$idItem] ?? [];
            $galeria = $batchContext['galeria'][$idItem] ?? [];
        } else {
            $stAttr = $pdo->prepare(
                'SELECT titulo, valor FROM directorio_afiliado_catalogo_atributo
                 WHERE id_item = ? ORDER BY orden ASC, id_atributo ASC'
            );
            $stAttr->execute([$idItem]);
            $atributos = $stAttr->fetchAll(PDO::FETCH_ASSOC);

            $stGal = $pdo->prepare(
                'SELECT id_imagen, url_imagen FROM directorio_afiliado_catalogo_imagen
                 WHERE id_item = ? ORDER BY orden ASC, id_imagen ASC LIMIT 4'
            );
            $stGal->execute([$idItem]);
            $galRows = $stGal->fetchAll(PDO::FETCH_ASSOC);
            if ($publico) {
                $galeria = array_map(
                    static fn(array $g): string => directorio_imagen_url($g['url_imagen']),
                    $galRows
                );
            } else {
                $galeria = array_map(
                    static fn(array $g): array => [
                        'id_imagen' => (int) ($g['id_imagen'] ?? 0),
                        'url' => directorio_imagen_url((string) ($g['url_imagen'] ?? '')),
                    ],
                    $galRows
                );
            }
        }
    }

    $precio = isset($row['precio']) && $row['precio'] !== null && $row['precio'] !== ''
        ? (float) $row['precio']
        : null;

    return [
        'id_item' => $idItem,
        'id_categoria' => isset($row['id_categoria']) ? (int) $row['id_categoria'] : null,
        'categoria_nombre' => (string) ($row['categoria_nombre'] ?? ''),
        'tipo' => (string) ($row['tipo'] ?? 'producto'),
        'nombre' => (string) ($row['nombre'] ?? ''),
        'slug' => (string) ($row['slug'] ?? ''),
        'descripcion' => $publico ? (string) ($row['descripcion'] ?? '') : (string) ($row['descripcion'] ?? ''),
        'precio' => $precio,
        'precio_label' => $precio !== null ? 'S/ ' . number_format($precio, 2, '.', '') : '',
        'url_imagen' => !empty($row['url_imagen']) ? directorio_imagen_url((string) $row['url_imagen']) : '',
        'imagen_raw' => (string) ($row['url_imagen'] ?? ''),
        'orden' => (int) ($row['orden'] ?? 0),
        'estado' => (string) ($row['estado'] ?? 'activo'),
        'atributos' => $atributos,
        'galeria' => $galeria,
    ];
}

function directorio_catalogo_afiliado_por_usuario(PDO $pdo, int $idUsuario): ?array
{
    $st = $pdo->prepare(
        "SELECT a.*, p.slug AS plan_slug, p.caracteristicas_json, r.nombre AS rubro_nombre, r.slug AS rubro_slug
         FROM directorio_afiliados a
         LEFT JOIN directorio_plan p ON p.id_plan = a.id_plan
         LEFT JOIN directorio_rubro r ON r.id_rubro = a.id_rubro
         WHERE a.id_usuario = ? AND a.estado = 'activo' LIMIT 1"
    );
    $st->execute([$idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}
