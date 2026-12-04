<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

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
    $sqlFile = __DIR__ . '/2026_08_10_se_busca.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_08_10_se_busca.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    $imgDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'se_busca';
    if (!is_dir($imgDir) && !@mkdir($imgDir, 0755, true) && !is_dir($imgDir)) {
        throw new RuntimeException('No se pudo crear img/se_busca');
    }

    $docsDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'se_busca' . DIRECTORY_SEPARATOR . 'docs';
    if (!is_dir($docsDir) && !@mkdir($docsDir, 0755, true) && !is_dir($docsDir)) {
        throw new RuntimeException('No se pudo crear uploads/se_busca/docs');
    }

    $htaccess = $docsDir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents(
            $htaccess,
            "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\n  Require all denied\n</FilesMatch>\n"
        );
    }

    if ($tableExists($pdo, 'menus_cuenta')) {
        $stMenu = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
        $stMenu->execute(['mis_se_busca']);
        $idMenu = (int) $stMenu->fetchColumn();
        if ($idMenu > 0 && $tableExists($pdo, 'menus_cuenta_rol')) {
            $insRol = $pdo->prepare(
                'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
            );
            foreach (['usuario', 'afiliado', 'admin', 'asociado'] as $rol) {
                $insRol->execute([$idMenu, $rol]);
            }
        }
        if (function_exists('cuenta_menus_invalidar_cache')) {
            cuenta_menus_invalidar_cache();
        }
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Módulo Se busca: tablas, carpetas y menús aplicados',
        'tabla_aviso' => $tableExists($pdo, 'se_busca_aviso'),
        'tabla_imagen' => $tableExists($pdo, 'se_busca_aviso_imagen'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
