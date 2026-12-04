<?php
declare(strict_types=1);

/**
 * Marketplace: anuncios de productos (contacto WhatsApp/tel, sin carrito).
 * Pueden publicar: admin, miembros activos de la Comunidad o afiliados con negocio activo.
 */

require_once __DIR__ . '/comunidad_helper.php';
require_once __DIR__ . '/image_upload_helper.php';
require_once __DIR__ . '/directorio_publicacion_helper.php';
require_once __DIR__ . '/directorio_plan_helper.php';

function marketplace_imagen_dir_rel(): string
{
    return 'img/marketplace';
}

function marketplace_imagen_dir_abs(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'marketplace';
}

function marketplace_imagen_path_valida(string $path): bool
{
    $path = trim($path);
    if ($path === '') {
        return false;
    }

    return (bool) preg_match('#^img/marketplace/[A-Za-z0-9._-]+\.webp$#', $path);
}

function marketplace_imagen_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    return '/' . ltrim(str_replace('\\', '/', $path), '/');
}

function marketplace_eliminar_imagen(?string $path): void
{
    $path = trim((string) $path);
    if (!marketplace_imagen_path_valida($path)) {
        return;
    }
    $base = realpath(marketplace_imagen_dir_abs());
    if (!$base) {
        return;
    }
    $full = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
    if ($full && str_starts_with($full, $base) && is_file($full)) {
        @unlink($full);
    }
}

/**
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function marketplace_subir_imagen(array $file, string $prefix = 'mp_', int $maxBytes = 5 * 1024 * 1024): array
{
    $dir = marketplace_imagen_dir_abs();
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    return image_upload_procesar($file, marketplace_imagen_dir_rel() . '/', $prefix, 1200, $maxBytes);
}

function marketplace_max_imagenes(): int
{
    return 3;
}

function marketplace_count_nuevos_admin(PDO $pdo): int
{
    try {
        return (int) $pdo->query(
            'SELECT COUNT(*) FROM marketplace_producto WHERE visto_admin = 0'
        )->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function marketplace_marcar_visto_admin(PDO $pdo, int $idProducto): bool
{
    if ($idProducto <= 0) {
        return false;
    }
    try {
        $st = $pdo->prepare(
            'UPDATE marketplace_producto SET visto_admin = 1 WHERE id_producto = ? AND visto_admin = 0'
        );
        $st->execute([$idProducto]);

        return $st->rowCount() > 0;
    } catch (Throwable $e) {
        error_log('marketplace_marcar_visto_admin: ' . $e->getMessage());

        return false;
    }
}

/**
 * @return array{activo:bool,max_publicaciones:int}
 */
function marketplace_config(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $activo = true;
    $max = 20;
    try {
        $cfg = null;
        global $webConfig;
        if (isset($webConfig) && is_array($webConfig) && $webConfig !== []) {
            $cfg = $webConfig;
        } elseif (function_exists('obtenerConfiguracion')) {
            $cfg = obtenerConfiguracion();
        } else {
            require_once __DIR__ . '/cache_helper.php';
            $cached = cache_get('config_web:v1');
            if (is_array($cached)) {
                $cfg = $cached;
            }
        }

        if (!is_array($cfg)) {
            $cfg = $pdo->query('SELECT marketplace_activo, marketplace_max_publicaciones FROM configuracion LIMIT 1')
                ->fetch(PDO::FETCH_ASSOC) ?: [];
        }

        $activo = (int) ($cfg['marketplace_activo'] ?? 1) === 1;
        $max = max(1, (int) ($cfg['marketplace_max_publicaciones'] ?? 20));
    } catch (Throwable $e) {
        // Columnas ausentes → defaults
    }
    $cache = ['activo' => $activo, 'max_publicaciones' => $max];

    return $cache;
}

function marketplace_puede_publicar(PDO $pdo, int $idUsuario): bool
{
    if ($idUsuario <= 0) {
        return false;
    }
    $cfg = marketplace_config($pdo);
    if (!$cfg['activo']) {
        return false;
    }

    $stRol = $pdo->prepare('SELECT rol FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stRol->execute([$idUsuario]);
    $rol = strtolower(trim((string) ($stRol->fetchColumn() ?: '')));
    if ($rol === 'admin') {
        return true;
    }

    if (comunidad_es_miembro_activo($pdo, $idUsuario)) {
        return true;
    }

    return directorio_usuario_tiene_caracteristica_plan($pdo, $idUsuario, 'marketplace');
}

function marketplace_slugify(string $texto): string
{
    $texto = trim(mb_strtolower($texto, 'UTF-8'));
    $map = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
    ];
    $texto = strtr($texto, $map);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';
    $texto = trim($texto, '-');

    return $texto !== '' ? $texto : 'producto';
}

function marketplace_slug_unico(PDO $pdo, string $titulo, int $excluirId = 0): string
{
    $base = marketplace_slugify($titulo);
    $slug = $base;
    $n = 1;
    while (true) {
        $sql = 'SELECT COUNT(*) FROM marketplace_producto WHERE slug = ?';
        $params = [$slug];
        if ($excluirId > 0) {
            $sql .= ' AND id_producto <> ?';
            $params[] = $excluirId;
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if ((int) $st->fetchColumn() === 0) {
            return $slug;
        }
        $n++;
        $slug = $base . '-' . $n;
    }
}

function marketplace_solo_digitos(string $s): string
{
    return preg_replace('/\D+/', '', $s) ?? '';
}

function marketplace_wa_link(string $num, string $texto = ''): string
{
    $d = marketplace_solo_digitos($num);
    if ($d === '') {
        return '';
    }
    if (strlen($d) === 9) {
        $d = '51' . $d;
    }
    $url = 'https://wa.me/' . $d;
    if ($texto !== '') {
        $url .= '?text=' . rawurlencode($texto);
    }

    return $url;
}

function marketplace_public_url(string $slug): string
{
    $slug = trim($slug);

    return '/marketplace/' . rawurlencode($slug);
}

/**
 * @return list<array<string,mixed>>
 */
function marketplace_categorias_activas(PDO $pdo): array
{
    try {
        $st = $pdo->query(
            "SELECT id_categoria, nombre, slug, icono, orden
             FROM marketplace_categoria WHERE estado = 'activo'
             ORDER BY orden ASC, nombre ASC"
        );

        return $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @param array{q?:string,categoria?:int,condicion?:string,distrito?:string,id_distrito?:int,distrito_nombre?:string,estado?:string,id_usuario?:int,precio_min?:float|null,precio_max?:float|null,sort?:string,dir?:string,visto_admin?:int|string} $filtros
 * @return array{where:string,params:array<string,mixed>}
 */
function marketplace_filtros_sql(array $filtros, bool $soloPublicos = true): array
{
    $w = [];
    $params = [];

    if ($soloPublicos) {
        $w[] = "p.estado = 'activo'";
    } elseif (!empty($filtros['estado'])) {
        $est = (string) $filtros['estado'];
        if (in_array($est, ['activo', 'pausado', 'suspendido'], true)) {
            $w[] = 'p.estado = :estado';
            $params[':estado'] = $est;
        }
    }

    if (isset($filtros['visto_admin']) && $filtros['visto_admin'] !== '' && $filtros['visto_admin'] !== null) {
        $w[] = 'p.visto_admin = :visto_admin';
        $params[':visto_admin'] = ((int) $filtros['visto_admin']) === 1 ? 1 : 0;
    }

    if (!empty($filtros['id_usuario'])) {
        $w[] = 'p.id_usuario = :id_usuario';
        $params[':id_usuario'] = (int) $filtros['id_usuario'];
    }

    if (!empty($filtros['categoria'])) {
        $w[] = 'p.id_categoria = :categoria';
        $params[':categoria'] = (int) $filtros['categoria'];
    }

    if (!empty($filtros['condicion']) && in_array($filtros['condicion'], ['nuevo', 'usado'], true)) {
        $w[] = 'p.condicion = :condicion';
        $params[':condicion'] = $filtros['condicion'];
    }

    $q = trim((string) ($filtros['q'] ?? ''));
    if ($q !== '') {
        $w[] = '(p.titulo LIKE :q OR p.descripcion LIKE :q OR p.distrito LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    $distrito = trim((string) ($filtros['distrito'] ?? ''));
    $idDistrito = (int) ($filtros['id_distrito'] ?? 0);
    if ($idDistrito > 0) {
        // Incluye anuncios antiguos solo con nombre de distrito (sin id_distrito).
        $nombreDist = '';
        if (isset($filtros['distrito_nombre']) && is_string($filtros['distrito_nombre'])) {
            $nombreDist = trim($filtros['distrito_nombre']);
        }
        if ($nombreDist !== '') {
            $w[] = '(p.id_distrito = :id_distrito OR (p.id_distrito IS NULL AND p.distrito = :distrito_nombre))';
            $params[':id_distrito'] = $idDistrito;
            $params[':distrito_nombre'] = $nombreDist;
        } else {
            $w[] = 'p.id_distrito = :id_distrito';
            $params[':id_distrito'] = $idDistrito;
        }
    } elseif ($distrito !== '') {
        if (ctype_digit($distrito) && (int) $distrito > 0) {
            $w[] = 'p.id_distrito = :id_distrito';
            $params[':id_distrito'] = (int) $distrito;
        } else {
            $w[] = 'p.distrito LIKE :distrito';
            $params[':distrito'] = '%' . $distrito . '%';
        }
    }

    if (isset($filtros['precio_min']) && $filtros['precio_min'] !== null && $filtros['precio_min'] !== '') {
        $w[] = 'p.precio IS NOT NULL AND p.precio >= :precio_min';
        $params[':precio_min'] = (float) $filtros['precio_min'];
    }
    if (isset($filtros['precio_max']) && $filtros['precio_max'] !== null && $filtros['precio_max'] !== '') {
        $w[] = 'p.precio IS NOT NULL AND p.precio <= :precio_max';
        $params[':precio_max'] = (float) $filtros['precio_max'];
    }

    $where = $w ? ('WHERE ' . implode(' AND ', $w)) : '';

    return ['where' => $where, 'params' => $params];
}

function marketplace_orden_sql(array $filtros): string
{
    $sort = (string) ($filtros['sort'] ?? 'fecha_registro');
    $dir = strtoupper((string) ($filtros['dir'] ?? 'DESC'));
    if ($dir !== 'ASC' && $dir !== 'DESC') {
        $dir = 'DESC';
    }
    // Solo cronológico (portada / “últimos”), sin priorizar destacados.
    if ($sort === 'recientes') {
        return 'ORDER BY p.fecha_registro DESC, p.id_producto DESC';
    }
    if ($sort === 'nuevos_admin') {
        return 'ORDER BY p.visto_admin ASC, p.fecha_registro DESC, p.id_producto DESC';
    }
    $allowed = [
        'fecha_registro' => 'p.fecha_registro',
        'precio' => 'p.precio',
        'titulo' => 'p.titulo',
        'visitas' => 'p.visitas',
        'destacado' => 'p.destacado',
    ];
    $col = $allowed[$sort] ?? 'p.fecha_registro';

    return "ORDER BY p.destacado DESC, {$col} {$dir}, p.id_producto DESC";
}

function marketplace_listar_count(PDO $pdo, array $filtros, bool $soloPublicos = true): int
{
    $f = marketplace_filtros_sql($filtros, $soloPublicos);
    $sql = "SELECT COUNT(*) FROM marketplace_producto p {$f['where']}";
    $st = $pdo->prepare($sql);
    foreach ($f['params'] as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->execute();

    return (int) $st->fetchColumn();
}

/**
 * @return list<array<string,mixed>>
 */
function marketplace_listar(PDO $pdo, array $filtros, int $limit, int $offset, bool $soloPublicos = true): array
{
    $f = marketplace_filtros_sql($filtros, $soloPublicos);
    $orden = marketplace_orden_sql($filtros);
    $sql = "SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug,
                   CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS vendedor_nombre,
                   (SELECT i.url_imagen FROM marketplace_producto_imagen i
                    WHERE i.id_producto = p.id_producto ORDER BY i.orden ASC, i.id_imagen ASC LIMIT 1) AS imagen_principal
            FROM marketplace_producto p
            INNER JOIN marketplace_categoria c ON c.id_categoria = p.id_categoria
            INNER JOIN usuario u ON u.id_usuario = p.id_usuario
            {$f['where']}
            {$orden}
            LIMIT :limit OFFSET :offset";
    $st = $pdo->prepare($sql);
    foreach ($f['params'] as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->bindValue(':limit', $limit, PDO::PARAM_INT);
    $st->bindValue(':offset', $offset, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$row) {
        $row['imagen_principal_url'] = marketplace_imagen_url($row['imagen_principal'] ?? '');
        $row['url_publica'] = marketplace_public_url((string) ($row['slug'] ?? ''));
    }
    unset($row);

    return $rows;
}

/**
 * @return array<string,mixed>|null
 */
function marketplace_obtener_por_slug(PDO $pdo, string $slug, bool $incluirContacto = false): ?array
{
    $st = $pdo->prepare(
        "SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug,
                TRIM(IFNULL(u.nombres,'')) AS vendedor_nombre,
                u.fecha_registro AS vendedor_fecha_registro
         FROM marketplace_producto p
         INNER JOIN marketplace_categoria c ON c.id_categoria = p.id_categoria
         INNER JOIN usuario u ON u.id_usuario = p.id_usuario
         WHERE p.slug = ? LIMIT 1"
    );
    $st->execute([$slug]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    return marketplace_enriquecer_producto($pdo, $row, $incluirContacto);
}

/**
 * @return array<string,mixed>|null
 */
function marketplace_obtener_por_id(PDO $pdo, int $id, bool $incluirContacto = false): ?array
{
    $st = $pdo->prepare(
        "SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug,
                TRIM(IFNULL(u.nombres,'')) AS vendedor_nombre,
                u.fecha_registro AS vendedor_fecha_registro
         FROM marketplace_producto p
         INNER JOIN marketplace_categoria c ON c.id_categoria = p.id_categoria
         INNER JOIN usuario u ON u.id_usuario = p.id_usuario
         WHERE p.id_producto = ? LIMIT 1"
    );
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    return marketplace_enriquecer_producto($pdo, $row, $incluirContacto);
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function marketplace_enriquecer_producto(PDO $pdo, array $row, bool $incluirContacto): array
{
    $id = (int) ($row['id_producto'] ?? 0);
    $stImg = $pdo->prepare(
        'SELECT id_imagen, url_imagen, orden FROM marketplace_producto_imagen
         WHERE id_producto = ? ORDER BY orden ASC, id_imagen ASC'
    );
    $stImg->execute([$id]);
    $imgs = $stImg->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($imgs as &$im) {
        $im['url_publica'] = marketplace_imagen_url((string) ($im['url_imagen'] ?? ''));
    }
    unset($im);
    $row['imagenes'] = $imgs;
    $row['imagen_principal_url'] = $imgs[0]['url_publica'] ?? '';
    $row['url_publica'] = marketplace_public_url((string) ($row['slug'] ?? ''));

    if (!$incluirContacto) {
        unset($row['whatsapp'], $row['telefono']);
        $row['contacto_disponible'] = false;
    } else {
        $row['contacto_disponible'] = true;
        $titulo = (string) ($row['titulo'] ?? '');
        $msg = 'Hola, vi tu anuncio "' . $titulo . '" en el Marketplace de Chincha y me interesa.';
        $wa = (string) ($row['whatsapp'] ?? '');
        $row['whatsapp_link'] = $wa !== '' ? marketplace_wa_link($wa, $msg) : '';
        $tel = marketplace_solo_digitos((string) ($row['telefono'] ?? ''));
        $row['telefono_link'] = $tel !== '' ? ('tel:' . $tel) : '';
    }

    return $row;
}

function marketplace_registrar_visita(PDO $pdo, int $idProducto): void
{
    if ($idProducto <= 0) {
        return;
    }
    try {
        $pdo->prepare('UPDATE marketplace_producto SET visitas = visitas + 1 WHERE id_producto = ?')
            ->execute([$idProducto]);
    } catch (Throwable $e) {
        // ignore
    }
}

function marketplace_precio_label(array $row): string
{
    $precio = $row['precio'] ?? null;
    if ($precio === null || $precio === '') {
        return 'S/ 0.00';
    }

    return 'S/ ' . number_format((float) $precio, 2);
}

/**
 * Etiqueta pública de cuándo se unió el vendedor (fecha de creación de cuenta).
 */
function marketplace_vendedor_miembro_desde_label(?string $fechaRegistro): string
{
    $fechaRegistro = trim((string) $fechaRegistro);
    if ($fechaRegistro === '') {
        return '';
    }
    try {
        $dt = new DateTimeImmutable($fechaRegistro, new DateTimeZone('America/Lima'));
    } catch (Throwable $e) {
        return '';
    }

    return 'Se unió el ' . $dt->format('d/m/Y');
}

function marketplace_condicion_label(string $cond): string
{
    return $cond === 'nuevo' ? 'Nuevo' : 'Usado';
}

/**
 * Distritos de la provincia Chincha (tabla distritos).
 *
 * @return list<array{id_distrito:int|string,nombre:string}>
 */
function marketplace_distritos_listar(PDO $pdo): array
{
    require_once __DIR__ . '/usuario_chincha_helper.php';

    return usuario_chincha_distritos_listar($pdo);
}

/**
 * @return array{id:int,nombre:string}|null
 */
function marketplace_distrito_por_id(PDO $pdo, int $idDistrito): ?array
{
    if ($idDistrito <= 0) {
        return null;
    }
    $st = $pdo->prepare(
        "SELECT id_distrito, nombre FROM distritos
         WHERE id_distrito = ?
           AND id_provincia = (SELECT id_provincia FROM distritos WHERE id_distrito = 1 LIMIT 1)
         LIMIT 1"
    );
    $st->execute([$idDistrito]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    return $row ? ['id' => (int) $row['id_distrito'], 'nombre' => (string) $row['nombre']] : null;
}

/** @return list<string> */
function marketplace_reporte_motivos(): array
{
    return ['spam', 'engaño', 'contenido_inapropiado', 'estafa', 'otro'];
}

function marketplace_reporte_motivo_label(string $motivo): string
{
    return match ($motivo) {
        'spam' => 'Spam',
        'engaño' => 'Engaño',
        'contenido_inapropiado' => 'Contenido inapropiado',
        'estafa' => 'Estafa',
        default => 'Otro',
    };
}

/**
 * @return array{promedio:float,total:int}
 */
function marketplace_vendedor_rating(PDO $pdo, int $idVendedor): array
{
    if ($idVendedor <= 0) {
        return ['promedio' => 0.0, 'total' => 0];
    }
    try {
        $st = $pdo->prepare(
            "SELECT AVG(puntuacion) AS promedio, COUNT(*) AS total
             FROM marketplace_vendedor_valoracion
             WHERE id_vendedor = ? AND estado = 'activo'"
        );
        $st->execute([$idVendedor]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $total = (int) ($row['total'] ?? 0);

        return [
            'promedio' => $total > 0 ? round((float) ($row['promedio'] ?? 0), 1) : 0.0,
            'total' => $total,
        ];
    } catch (Throwable $e) {
        return ['promedio' => 0.0, 'total' => 0];
    }
}

/**
 * @return list<array<string,mixed>>
 */
function marketplace_vendedor_valoraciones_publicas(PDO $pdo, int $idVendedor, int $limit = 20): array
{
    if ($idVendedor <= 0) {
        return [];
    }
    $limit = max(1, min(50, $limit));
    try {
        $st = $pdo->prepare(
            "SELECT v.id_valoracion, v.puntuacion, v.comentario, v.fecha_valoracion,
                    CONCAT(IFNULL(u.nombres,''),' ',IFNULL(u.apellidos,'')) AS autor_nombre
             FROM marketplace_vendedor_valoracion v
             INNER JOIN usuario u ON u.id_usuario = v.id_usuario
             WHERE v.id_vendedor = ? AND v.estado = 'activo'
             ORDER BY v.fecha_valoracion DESC
             LIMIT {$limit}"
        );
        $st->execute([$idVendedor]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @return array<string,mixed>|null
 */
function marketplace_vendedor_mi_valoracion(PDO $pdo, int $idVendedor, int $idUsuario): ?array
{
    if ($idVendedor <= 0 || $idUsuario <= 0) {
        return null;
    }
    $st = $pdo->prepare(
        'SELECT id_valoracion, puntuacion, comentario, estado, fecha_valoracion
         FROM marketplace_vendedor_valoracion
         WHERE id_vendedor = ? AND id_usuario = ?
         LIMIT 1'
    );
    $st->execute([$idVendedor, $idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function marketplace_vendedor_ya_reportado(PDO $pdo, int $idVendedor, int $idUsuario): bool
{
    if ($idVendedor <= 0 || $idUsuario <= 0) {
        return false;
    }
    $st = $pdo->prepare(
        'SELECT 1 FROM marketplace_vendedor_reporte WHERE id_vendedor = ? AND id_usuario = ? LIMIT 1'
    );
    $st->execute([$idVendedor, $idUsuario]);

    return (bool) $st->fetchColumn();
}

/**
 * @return array{ok:bool,msg:string}
 */
function marketplace_vendedor_valorar(
    PDO $pdo,
    int $idVendedor,
    int $idUsuario,
    int $puntuacion,
    string $comentario,
    int $idProducto = 0
): array {
    if ($idVendedor <= 0 || $idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Datos inválidos.'];
    }
    if ($idVendedor === $idUsuario) {
        return ['ok' => false, 'msg' => 'No puedes valorarte a ti mismo.'];
    }
    if ($puntuacion < 1 || $puntuacion > 5) {
        return ['ok' => false, 'msg' => 'La puntuación debe ser entre 1 y 5.'];
    }
    $comentario = trim($comentario);
    if (mb_strlen($comentario) > 1000) {
        return ['ok' => false, 'msg' => 'El comentario es demasiado largo.'];
    }
    if ($idProducto > 0) {
        $stP = $pdo->prepare(
            'SELECT id_producto FROM marketplace_producto WHERE id_producto = ? AND id_usuario = ? LIMIT 1'
        );
        $stP->execute([$idProducto, $idVendedor]);
        if (!$stP->fetchColumn()) {
            $idProducto = 0;
        }
    }

    try {
        $st = $pdo->prepare(
            'INSERT INTO marketplace_vendedor_valoracion
               (id_vendedor, id_usuario, id_producto, puntuacion, comentario, estado)
             VALUES (?, ?, ?, ?, ?, \'activo\')
             ON DUPLICATE KEY UPDATE
               puntuacion = VALUES(puntuacion),
               comentario = VALUES(comentario),
               id_producto = COALESCE(VALUES(id_producto), id_producto),
               estado = \'activo\',
               fecha_valoracion = CURRENT_TIMESTAMP'
        );
        $st->execute([
            $idVendedor,
            $idUsuario,
            $idProducto > 0 ? $idProducto : null,
            $puntuacion,
            $comentario !== '' ? $comentario : null,
        ]);

        return ['ok' => true, 'msg' => 'Valoración guardada.'];
    } catch (Throwable $e) {
        error_log('marketplace_vendedor_valorar: ' . $e->getMessage());

        return ['ok' => false, 'msg' => 'No se pudo guardar la valoración.'];
    }
}

/**
 * @return array{ok:bool,msg:string}
 */
function marketplace_vendedor_reportar(
    PDO $pdo,
    int $idVendedor,
    int $idUsuario,
    string $motivo,
    string $comentario,
    int $idProducto = 0
): array {
    if ($idVendedor <= 0 || $idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Datos inválidos.'];
    }
    if ($idVendedor === $idUsuario) {
        return ['ok' => false, 'msg' => 'No puedes reportarte a ti mismo.'];
    }
    if (!in_array($motivo, marketplace_reporte_motivos(), true)) {
        return ['ok' => false, 'msg' => 'Motivo no válido.'];
    }
    $comentario = trim($comentario);
    if (mb_strlen($comentario) > 500) {
        return ['ok' => false, 'msg' => 'El comentario es demasiado largo.'];
    }
    if (marketplace_vendedor_ya_reportado($pdo, $idVendedor, $idUsuario)) {
        return ['ok' => false, 'msg' => 'Ya reportaste a este vendedor.'];
    }
    if ($idProducto > 0) {
        $stP = $pdo->prepare(
            'SELECT id_producto FROM marketplace_producto WHERE id_producto = ? AND id_usuario = ? LIMIT 1'
        );
        $stP->execute([$idProducto, $idVendedor]);
        if (!$stP->fetchColumn()) {
            $idProducto = 0;
        }
    }

    try {
        $st = $pdo->prepare(
            'INSERT INTO marketplace_vendedor_reporte
               (id_vendedor, id_usuario, id_producto, motivo, comentario, estado)
             VALUES (?, ?, ?, ?, ?, \'pendiente\')'
        );
        $st->execute([
            $idVendedor,
            $idUsuario,
            $idProducto > 0 ? $idProducto : null,
            $motivo,
            $comentario !== '' ? $comentario : null,
        ]);

        return ['ok' => true, 'msg' => 'Reporte enviado. Gracias por ayudarnos a moderar.'];
    } catch (Throwable $e) {
        error_log('marketplace_vendedor_reportar: ' . $e->getMessage());

        return ['ok' => false, 'msg' => 'No se pudo enviar el reporte.'];
    }
}

