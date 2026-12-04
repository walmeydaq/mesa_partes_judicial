<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$existeColumna = static function (PDO $pdo, string $tabla, string $columna): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$tabla, $columna]);

    return (int) $st->fetchColumn() > 0;
};

$existeIndice = static function (PDO $pdo, string $tabla, string $indice): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?'
    );
    $st->execute([$tabla, $indice]);

    return (int) $st->fetchColumn() > 0;
};

try {
    $sqlFile = __DIR__ . '/2026_09_29_legajo_numero.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_09_29_legajo_numero.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if (!$existeColumna($pdo, 'legajo', 'numero')) {
        $pdo->exec(
            "ALTER TABLE `legajo`
             ADD COLUMN `numero` varchar(16) NOT NULL DEFAULT '' AFTER `tipo`"
        );
    }

    $siguientes = [];
    $ya = $pdo->query("SELECT tipo, anio, numero FROM legajo WHERE numero <> ''");
    foreach ($ya->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        if (!preg_match('/^(LG|LF)\/(\d{8})-(\d{4})$/', (string) $row['numero'], $m)) {
            continue;
        }
        $clave = $m[1] . '-' . $m[3];
        $siguientes[$clave] = max($siguientes[$clave] ?? 0, (int) $m[2]);
    }

    $pendientes = $pdo->query(
        "SELECT CAST(id AS CHAR) AS id, tipo, anio
         FROM legajo
         WHERE numero = ''
         ORDER BY anio ASC, tipo ASC, fecha_ing ASC, id ASC"
    );
    $upd = $pdo->prepare('UPDATE legajo SET numero = ? WHERE id = ? AND numero = \'\'');
    foreach ($pendientes->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $tipo = (string) $row['tipo'] === 'LF' ? 'LF' : 'LG';
        $anio = (int) $row['anio'];
        if ($anio < 2000 || $anio > 9999) {
            $anio = (int) (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y');
        }
        $clave = $tipo . '-' . $anio;
        $n = ($siguientes[$clave] ?? 0) + 1;
        if ($n > 99999999) {
            throw new RuntimeException('Se agotó el correlativo de legajos.');
        }
        $siguientes[$clave] = $n;
        $numero = $tipo . '/' . str_pad((string) $n, 8, '0', STR_PAD_LEFT) . '-' . $anio;
        $upd->execute([$numero, $row['id']]);
    }

    $insSerie = $pdo->prepare(
        'INSERT INTO legajo_numero_serie (anio, tipo, correlativo) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE correlativo = GREATEST(correlativo, VALUES(correlativo))'
    );
    foreach ($siguientes as $clave => $n) {
        [$tipo, $anio] = explode('-', $clave, 2);
        $insSerie->execute([(int) $anio, $tipo, $n]);
    }

    if (!$existeIndice($pdo, 'legajo', 'uk_legajo_numero')) {
        $pdo->exec('ALTER TABLE `legajo` ADD UNIQUE KEY `uk_legajo_numero` (`numero`)');
    }

    echo json_encode(['ok' => true, 'msg' => 'Número visible de legajo listo'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
