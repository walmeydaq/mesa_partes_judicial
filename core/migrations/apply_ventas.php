<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
};

try {
    $sqlFile = __DIR__ . '/2026_07_14_ventas.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_14_ventas.sql');
    }

    $sql = (string) file_get_contents($sqlFile);
    // Ejecutar por sentencias (MySQL PDO no acepta multi-query de forma fiable en todos los entornos)
    $statements = array_filter(
        array_map('trim', preg_split('/;\s*\n/', $sql) ?: []),
        static function (string $s): bool {
            if ($s === '') {
                return false;
            }
            // Quitar solo comentarios de línea al inicio del bloque
            $lines = preg_split('/\R/', $s) ?: [];
            $kept = [];
            foreach ($lines as $line) {
                if (preg_match('/^\s*--/', $line)) {
                    continue;
                }
                $kept[] = $line;
            }
            $clean = trim(implode("\n", $kept));
            return $clean !== '';
        }
    );

    foreach ($statements as $stmt) {
        $pdo->exec($stmt);
    }

    // Reactivar menú legado si current_page=ventas existía inactivo
    $pdo->exec(
        "UPDATE menus_admin
            SET nombre = 'Ventas',
                url = '/admin/ventas',
                icono = 'fas fa-file-invoice-dollar',
                estado = 'activo'
          WHERE current_page = 'ventas'"
    );

    echo json_encode([
        'ok' => true,
        'msg' => 'Módulo Ventas: tablas y menú aplicados',
        'ventas' => $tableExists($pdo, 'ventas'),
        'ventas_detalle' => $tableExists($pdo, 'ventas_detalle'),
        'ventas_series' => $tableExists($pdo, 'ventas_series'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
