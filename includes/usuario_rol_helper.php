<?php
declare(strict_types=1);

/** Roles de sistema: no se pueden eliminar ni cambiar su código. */
const USUARIO_ROLES_SISTEMA = ['usuario', 'admin'];

function usuario_roles_catalogo_tabla_existe(?PDO $pdo, bool $reset = false): bool
{
    static $exists = null;

    if ($reset) {
        $exists = null;

        return false;
    }

    if ($exists !== null) {
        return $exists;
    }

    if (!$pdo instanceof PDO) {
        return false;
    }
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'usuario_rol_catalogo'");
        $exists = (bool) $st->fetchColumn();

        return $exists;
    } catch (Throwable $e) {
        $exists = false;

        return false;
    }
}

function usuario_roles_catalogo_reset_cache(): void
{
    usuario_roles_catalogo_tabla_existe(null, true);
}

function usuario_rol_normalizar_codigo(?string $raw): string
{
    $slug = strtolower(trim((string) $raw));
    $slug = preg_replace('/[^a-z0-9_]+/', '_', $slug) ?? '';
    $slug = trim($slug, '_');
    return $slug;
}

/**
 * @return list<array{id_rol:int,codigo:string,nombre:string,orden:int,estado:string,es_sistema:int,usuarios:int}>
 */
function usuario_roles_catalogo_listar(PDO $pdo, bool $soloActivos = false): array
{
    if (!usuario_roles_catalogo_tabla_existe($pdo)) {
        return [];
    }

    $sql = 'SELECT r.id_rol, r.codigo, r.nombre, r.orden, r.estado, r.es_sistema,
                   (SELECT COUNT(*) FROM usuario u WHERE u.rol = r.codigo) AS usuarios
            FROM usuario_rol_catalogo r';
    if ($soloActivos) {
        $sql .= " WHERE r.estado = 'activo'";
    }
    $sql .= ' ORDER BY r.orden ASC, r.id_rol ASC';

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$row) {
        $row['id_rol'] = (int) ($row['id_rol'] ?? 0);
        $row['orden'] = (int) ($row['orden'] ?? 0);
        $row['es_sistema'] = (int) ($row['es_sistema'] ?? 0);
        $row['usuarios'] = (int) ($row['usuarios'] ?? 0);
        $row['codigo'] = (string) ($row['codigo'] ?? '');
        $row['nombre'] = (string) ($row['nombre'] ?? '');
        $row['estado'] = (string) ($row['estado'] ?? 'activo');
    }
    unset($row);

    return $rows;
}

function usuario_roles_catalogo_seed(PDO $pdo): void
{
    if (!usuario_roles_catalogo_tabla_existe($pdo)) {
        return;
    }

    $seed = [
        ['usuario', 'Usuario', 1, 1],
        ['admin', 'Administrador', 2, 1],
        ['asociado', 'Asociado', 3, 0],
        ['repartidor', 'Repartidor', 4, 0],
        ['paciente', 'Paciente', 5, 0],
        ['afiliado', 'Afiliado', 6, 0],
        ['reportero', 'Reportero', 7, 0],
    ];

    $st = $pdo->prepare(
        'INSERT INTO usuario_rol_catalogo (codigo, nombre, orden, estado, es_sistema)
         SELECT ?, ?, ?, \'activo\', ?
         WHERE NOT EXISTS (SELECT 1 FROM usuario_rol_catalogo WHERE codigo = ? LIMIT 1)'
    );

    foreach ($seed as [$codigo, $nombre, $orden, $sistema]) {
        $st->execute([$codigo, $nombre, $orden, $sistema, $codigo]);
    }
}

/**
 * @return list<string>
 */
function usuario_roles_enum_values(?PDO $pdo = null): array
{
    static $cacheKey = null;
    static $cache = null;

    $key = $pdo instanceof PDO ? 'pdo' : 'none';
    if ($cache !== null && $cacheKey === $key) {
        return $cache;
    }

    $fallback = ['usuario', 'admin', 'asociado', 'repartidor', 'paciente', 'afiliado', 'reportero'];

    if ($pdo instanceof PDO && usuario_roles_catalogo_tabla_existe($pdo)) {
        $rows = usuario_roles_catalogo_listar($pdo, true);
        if ($rows !== []) {
            $cacheKey = $key;
            $cache = array_values(array_map(static fn(array $r): string => (string) $r['codigo'], $rows));
            return $cache;
        }
    }

    if ($pdo instanceof PDO) {
        try {
            $st = $pdo->query("SHOW COLUMNS FROM `usuario` LIKE 'rol'");
            $row = $st->fetch(PDO::FETCH_ASSOC);
            $type = (string) ($row['Type'] ?? '');
            if ($type !== '' && preg_match("/^enum\\((.*)\\)$/i", $type, $m)) {
                $values = str_getcsv($m[1], ',', "'");
                $values = array_values(array_filter(array_map(
                    static fn(string $v): string => strtolower(trim($v)),
                    $values
                ), static fn(string $v): bool => $v !== ''));
                if ($values !== []) {
                    $cacheKey = $key;
                    $cache = $values;
                    return $cache;
                }
            }
            if ($type !== '' && str_contains(strtolower($type), 'varchar')) {
                $stDistinct = $pdo->query(
                    "SELECT DISTINCT rol FROM usuario WHERE rol IS NOT NULL AND TRIM(rol) <> '' ORDER BY rol ASC"
                );
                $values = array_values(array_filter(array_map(
                    static fn($v): string => strtolower(trim((string) $v)),
                    $stDistinct->fetchAll(PDO::FETCH_COLUMN) ?: []
                ), static fn(string $v): bool => $v !== ''));
                if ($values !== []) {
                    $cacheKey = $key;
                    $cache = $values;
                    return $cache;
                }
            }
        } catch (Throwable $e) {
            /* fallback */
        }
    }

    $cacheKey = $key;
    $cache = $fallback;
    return $cache;
}

/** Etiqueta legible del rol de usuario para la interfaz. */
function usuario_rol_etiqueta(?string $rol, ?PDO $pdo = null): string
{
    $rol = strtolower(trim((string) $rol));
    if ($rol === '') {
        return 'Usuario';
    }

    if ($pdo instanceof PDO && usuario_roles_catalogo_tabla_existe($pdo)) {
        static $labelCache = null;
        if ($labelCache === null) {
            $labelCache = [];
            foreach (usuario_roles_catalogo_listar($pdo, false) as $row) {
                $labelCache[(string) $row['codigo']] = (string) $row['nombre'];
            }
        }
        if (isset($labelCache[$rol])) {
            return $labelCache[$rol];
        }
    }

    $map = [
        'admin' => 'Administrador',
        'afiliado' => 'Afiliado',
        'usuario' => 'Usuario',
        'asociado' => 'Asociado',
        'repartidor' => 'Repartidor',
        'vendedor' => 'Vendedor',
        'paciente' => 'Paciente',
        'reportero' => 'Reportero',
    ];

    return $map[$rol] ?? ucfirst($rol);
}

/**
 * @return array<string, string>
 */
function usuario_roles_map(?PDO $pdo = null): array
{
    if ($pdo instanceof PDO && usuario_roles_catalogo_tabla_existe($pdo)) {
        $map = [];
        foreach (usuario_roles_catalogo_listar($pdo, true) as $row) {
            $map[(string) $row['codigo']] = (string) $row['nombre'];
        }
        if ($map !== []) {
            return $map;
        }
    }

    $map = [];
    foreach (usuario_roles_enum_values($pdo) as $rol) {
        $map[$rol] = usuario_rol_etiqueta($rol, $pdo);
    }

    return $map;
}

function usuario_rol_es_valido(?PDO $pdo, string $rol, bool $soloActivos = true): bool
{
    $rol = strtolower(trim($rol));
    if ($rol === '') {
        return false;
    }

    if ($pdo instanceof PDO && usuario_roles_catalogo_tabla_existe($pdo)) {
        $sql = 'SELECT COUNT(*) FROM usuario_rol_catalogo WHERE codigo = ?';
        if ($soloActivos) {
            $sql .= " AND estado = 'activo'";
        }
        $st = $pdo->prepare($sql);
        $st->execute([$rol]);
        return (int) $st->fetchColumn() > 0;
    }

    return in_array($rol, usuario_roles_enum_values($pdo), true);
}

/**
 * Opciones HTML para <select> de roles.
 */
function usuario_roles_options_html(
    ?PDO $pdo = null,
    string $selected = '',
    bool $includeEmpty = false,
    string $emptyLabel = 'Todos'
): string {
    $html = '';
    if ($includeEmpty) {
        $html .= '<option value="">' . htmlspecialchars($emptyLabel, ENT_QUOTES, 'UTF-8') . '</option>';
    }

    foreach (usuario_roles_map($pdo) as $valor => $etiqueta) {
        $sel = $valor === $selected ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>'
            . htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') . '</option>';
    }

    return $html;
}
