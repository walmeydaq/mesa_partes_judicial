<?php
declare(strict_types=1);

/**
 * Copias de seguridad: volcado MySQL (mysqldump o PDO) y zip de img/uploads.
 */

require_once __DIR__ . '/../core/env_load.php';
require_once __DIR__ . '/cache_helper.php';

const COPIA_SEGURIDAD_MAX_KEEP = 7;
const COPIA_SEGURIDAD_CONFIRMAR = 'RESTAURAR';

function copia_seguridad_webroot(): string
{
    return dirname(__DIR__);
}

function copia_seguridad_dir(): string
{
    return copia_seguridad_webroot() . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'backups';
}

function copia_seguridad_ensure_dir(): string
{
    $dir = copia_seguridad_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo crear la carpeta de copias.');
    }
    $ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($ht)) {
        @file_put_contents(
            $ht,
            "Options -Indexes\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
        );
    }
    return $dir;
}

function copia_seguridad_basename_valido(string $name): bool
{
    $name = str_replace('\\', '/', $name);
    if ($name === '' || str_contains($name, '/') || str_contains($name, '..')) {
        return false;
    }
    return (bool) preg_match(
        '/^\d{4}-\d{2}-\d{2}_\d{6}_(bd|archivos|completo)_[a-z0-9]{6}\.(sql\.gz|zip)$/',
        $name
    );
}

function copia_seguridad_abs(string $basename): ?string
{
    if (!copia_seguridad_basename_valido($basename)) {
        return null;
    }
    $full = copia_seguridad_dir() . DIRECTORY_SEPARATOR . $basename;
    $realDir = realpath(copia_seguridad_dir());
    $realFile = realpath($full);
    if ($realDir === false) {
        return is_file($full) ? $full : null;
    }
    if ($realFile === false) {
        return null;
    }
    $okPrefix = PHP_OS_FAMILY === 'Windows'
        ? str_starts_with(strtolower($realFile), strtolower($realDir))
        : str_starts_with($realFile, $realDir);
    if (!$okPrefix) {
        return null;
    }
    return $realFile;
}

function copia_seguridad_stamp(): string
{
    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Lima');
    return (new DateTimeImmutable('now', $tz))->format('Y-m-d_His');
}

function copia_seguridad_token(): string
{
    return substr(bin2hex(random_bytes(4)), 0, 6);
}

function copia_seguridad_prepare_runtime(): void
{
    @set_time_limit(0);
    @ini_set('max_execution_time', '0');
    @ini_set('memory_limit', '512M');
    ignore_user_abort(true);
}

function copia_seguridad_db_creds(): array
{
    chincha_env_load();
    return [
        'host' => (string) (chincha_env('DB_HOST') ?? 'localhost'),
        'name' => (string) (chincha_env('DB_NAME') ?? ''),
        'user' => (string) (chincha_env('DB_USER') ?? ''),
        'pass' => (string) (chincha_env('DB_PASS') ?? ''),
    ];
}

function copia_seguridad_mysql_bin(string $bin): ?string
{
    $isWin = PHP_OS_FAMILY === 'Windows';
    $exe = $isWin ? $bin . '.exe' : $bin;
    $candidates = [];
    $xampp = dirname(copia_seguridad_webroot()) . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $exe;
    $candidates[] = $xampp;
    if ($isWin) {
        $candidates[] = 'C:\\xampp\\mysql\\bin\\' . $exe;
    }
    $which = $isWin ? 'where' : 'command -v';
    $out = [];
    $code = 1;
    $redir = $isWin ? ' 2>NUL' : ' 2>/dev/null';
    @exec($which . ' ' . escapeshellarg($bin) . $redir, $out, $code);
    if ($code === 0 && !empty($out[0])) {
        $candidates[] = trim((string) $out[0]);
    }
    foreach ($candidates as $path) {
        if (is_string($path) && $path !== '' && is_file($path)) {
            return $path;
        }
    }
    return null;
}

function copia_seguridad_write_defaults_file(array $creds): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'mycnf');
    if ($tmp === false) {
        throw new RuntimeException('No se pudo crear archivo temporal de MySQL.');
    }
    $host = str_replace(['\\', '"'], '', (string) $creds['host']);
    $user = str_replace(['\\', '"'], '', (string) $creds['user']);
    $pass = str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $creds['pass']);
    $body = "[client]\nuser=\"{$user}\"\npassword=\"{$pass}\"\nhost=\"{$host}\"\n";
    file_put_contents($tmp, $body);
    return $tmp;
}

function copia_seguridad_run_cmd(array $cmd, ?string $stdinPath = null): array
{
    $cmdLine = implode(' ', array_map('escapeshellarg', $cmd));
    $descriptors = [
        0 => $stdinPath ? ['file', $stdinPath, 'r'] : ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = @proc_open($cmdLine, $descriptors, $pipes, null, null, ['bypass_shell' => false]);
    if (!is_resource($proc)) {
        $out = [];
        $code = 1;
        @exec($cmdLine . ' 2>&1', $out, $code);
        return ['ok' => $code === 0, 'out' => implode("\n", $out), 'code' => $code];
    }
    if (!$stdinPath && isset($pipes[0]) && is_resource($pipes[0])) {
        fclose($pipes[0]);
    }
    $stdout = isset($pipes[1]) ? stream_get_contents($pipes[1]) : '';
    $stderr = isset($pipes[2]) ? stream_get_contents($pipes[2]) : '';
    foreach ($pipes as $p) {
        if (is_resource($p)) {
            fclose($p);
        }
    }
    $code = proc_close($proc);
    $out = trim((string) $stdout . "\n" . (string) $stderr);
    return ['ok' => $code === 0, 'out' => $out, 'code' => $code];
}

function copia_seguridad_gzip_file(string $src, string $destGz): void
{
    $in = fopen($src, 'rb');
    $out = gzopen($destGz, 'wb9');
    if ($in === false || $out === false) {
        if (is_resource($in)) {
            fclose($in);
        }
        throw new RuntimeException('No se pudo comprimir el volcado.');
    }
    while (!feof($in)) {
        $chunk = fread($in, 1024 * 1024);
        if ($chunk === false || $chunk === '') {
            break;
        }
        gzwrite($out, $chunk);
    }
    fclose($in);
    gzclose($out);
}

function copia_seguridad_gunzip_to_temp(string $gzPath): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'sqlrst');
    if ($tmp === false) {
        throw new RuntimeException('No se pudo crear temporal para restaurar.');
    }
    $in = gzopen($gzPath, 'rb');
    $out = fopen($tmp, 'wb');
    if ($in === false || $out === false) {
        throw new RuntimeException('No se pudo leer el volcado comprimido.');
    }
    while (!gzeof($in)) {
        $chunk = gzread($in, 1024 * 1024);
        if ($chunk === false || $chunk === '') {
            break;
        }
        fwrite($out, $chunk);
    }
    gzclose($in);
    fclose($out);
    return $tmp;
}

/**
 * Volcado SQL gzip. Prefiere mysqldump hacia archivo; si falla, PDO.
 *
 * @return array{ok:bool,msg:string,origen:string}
 */
function copia_seguridad_dump_bd(string $destGz): array
{
    $creds = copia_seguridad_db_creds();
    if ($creds['name'] === '' || $creds['user'] === '') {
        return ['ok' => false, 'msg' => 'Faltan credenciales de base de datos.', 'origen' => ''];
    }

    $bin = copia_seguridad_mysql_bin('mysqldump');
    if ($bin !== null) {
        $cnf = copia_seguridad_write_defaults_file($creds);
        $tmpSql = tempnam(sys_get_temp_dir(), 'sqldmp') ?: '';
        try {
            if ($tmpSql === '') {
                throw new RuntimeException('tmp');
            }
            $cmd = [
                $bin,
                '--defaults-extra-file=' . $cnf,
                '--single-transaction',
                '--routines',
                '--triggers',
                '--default-character-set=utf8mb4',
                '--hex-blob',
                '--result-file=' . $tmpSql,
                $creds['name'],
            ];
            $res = copia_seguridad_run_cmd($cmd);
            if ($res['ok'] && is_file($tmpSql) && filesize($tmpSql) > 50) {
                copia_seguridad_gzip_file($tmpSql, $destGz);
                return ['ok' => true, 'msg' => 'Volcado con mysqldump', 'origen' => 'mysqldump'];
            }
        } catch (Throwable $e) {
            error_log('copia_seguridad mysqldump: ' . $e->getMessage());
        } finally {
            @unlink($cnf);
            if ($tmpSql !== '') {
                @unlink($tmpSql);
            }
        }
    }

    try {
        copia_seguridad_dump_bd_pdo($destGz);
        return ['ok' => true, 'msg' => 'Volcado con PDO', 'origen' => 'pdo'];
    } catch (Throwable $e) {
        error_log('copia_seguridad pdo dump: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'No se pudo generar el volcado de la base de datos.', 'origen' => 'pdo'];
    }
}

function copia_seguridad_dump_bd_pdo(string $destGz): void
{
    require_once __DIR__ . '/../core/db.php';
    global $pdo;
    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('Sin conexión PDO.');
    }

    $tmpSql = tempnam(sys_get_temp_dir(), 'sqlpdo');
    if ($tmpSql === false) {
        throw new RuntimeException('No se pudo crear temporal PDO.');
    }
    $fh = fopen($tmpSql, 'wb');
    if ($fh === false) {
        throw new RuntimeException('No se pudo escribir el volcado.');
    }

    fwrite($fh, "-- Copia Chincha PDO\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) ?: [];
    foreach ($tables as $row) {
        $table = (string) $row[0];
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            continue;
        }
        fwrite($fh, 'DROP TABLE IF EXISTS `' . $table . "`;\n");
        $create = $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_ASSOC);
        $sqlCreate = (string) ($create['Create Table'] ?? '');
        if ($sqlCreate === '') {
            continue;
        }
        fwrite($fh, $sqlCreate . ";\n\n");

        $st = $pdo->query('SELECT * FROM `' . $table . '`', PDO::FETCH_ASSOC);
        if (!$st) {
            continue;
        }
        $batch = [];
        $cols = null;
        $flush = static function () use (&$batch, &$cols, $fh, $table): void {
            if ($batch === [] || $cols === null) {
                return;
            }
            fwrite($fh, 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES ' . implode(',', $batch) . ";\n");
            $batch = [];
        };
        foreach ($st as $data) {
            if ($cols === null) {
                $cols = array_keys($data);
            }
            $vals = [];
            foreach ($data as $v) {
                if ($v === null) {
                    $vals[] = 'NULL';
                } else {
                    $vals[] = $pdo->quote((string) $v);
                }
            }
            $batch[] = '(' . implode(',', $vals) . ')';
            if (count($batch) >= 80) {
                $flush();
            }
        }
        $flush();
        fwrite($fh, "\n");
    }
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n");
    fclose($fh);
    copia_seguridad_gzip_file($tmpSql, $destGz);
    @unlink($tmpSql);
}

function copia_seguridad_add_dir_to_zip(ZipArchive $zip, string $absDir, string $prefix): int
{
    $absDir = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $absDir), DIRECTORY_SEPARATOR);
    if (!is_dir($absDir)) {
        return 0;
    }
    $count = 0;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($absDir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile()) {
            continue;
        }
        $full = $file->getPathname();
        $rel = substr($full, strlen($absDir) + 1);
        $rel = str_replace('\\', '/', $rel);
        if ($rel === '' || str_contains($rel, '..')) {
            continue;
        }
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        if (in_array($ext, ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh'], true)) {
            continue;
        }
        $local = $prefix . '/' . $rel;
        if ($zip->addFile($full, $local)) {
            $count++;
        }
    }
    return $count;
}

/**
 * @return array{ok:bool,msg:string,archivos:int}
 */
function copia_seguridad_zip_archivos(string $destZip): array
{
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'msg' => 'ZipArchive no está disponible en PHP.', 'archivos' => 0];
    }
    $zip = new ZipArchive();
    if ($zip->open($destZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return ['ok' => false, 'msg' => 'No se pudo crear el zip de archivos.', 'archivos' => 0];
    }
    $root = copia_seguridad_webroot();
    $n = 0;
    $n += copia_seguridad_add_dir_to_zip($zip, $root . DIRECTORY_SEPARATOR . 'img', 'img');
    $n += copia_seguridad_add_dir_to_zip($zip, $root . DIRECTORY_SEPARATOR . 'uploads', 'uploads');
    $zip->close();
    if ($n === 0 || !is_file($destZip)) {
        @unlink($destZip);
        return ['ok' => false, 'msg' => 'No hay archivos para incluir en la copia.', 'archivos' => 0];
    }
    return ['ok' => true, 'msg' => 'Zip de archivos listo', 'archivos' => $n];
}

function copia_seguridad_tipo(bool $bd, bool $archivos): string
{
    if ($bd && $archivos) {
        return 'completo';
    }
    return $bd ? 'bd' : 'archivos';
}

/**
 * @return array{ok:bool,msg:string,id_copia?:int}
 */
function copia_seguridad_generar(PDO $pdo, bool $incluirBd, bool $incluirArchivos, int $idUsuario, string $mensaje = '', int $exceptId = 0): array
{
    copia_seguridad_prepare_runtime();
    if (!$incluirBd && !$incluirArchivos) {
        return ['ok' => false, 'msg' => 'Elija base de datos y/o archivos.'];
    }
    $dir = copia_seguridad_ensure_dir();
    $stamp = copia_seguridad_stamp();
    $token = copia_seguridad_token();
    $tipo = copia_seguridad_tipo($incluirBd, $incluirArchivos);
    $archivoBd = '';
    $archivoFiles = '';
    $bytes = 0;
    $notas = [];

    try {
        if ($incluirBd) {
            $archivoBd = $stamp . '_' . $tipo . '_' . $token . '.sql.gz';
            $dest = $dir . DIRECTORY_SEPARATOR . $archivoBd;
            $dump = copia_seguridad_dump_bd($dest);
            if (!$dump['ok'] || !is_file($dest)) {
                @unlink($dest);
                return ['ok' => false, 'msg' => $dump['msg'] ?: 'Falló el volcado de la base de datos.'];
            }
            $bytes += (int) filesize($dest);
            $notas[] = $dump['msg'];
        }
        if ($incluirArchivos) {
            $archivoFiles = $stamp . '_' . $tipo . '_' . $token . '.zip';
            $dest = $dir . DIRECTORY_SEPARATOR . $archivoFiles;
            $zip = copia_seguridad_zip_archivos($dest);
            if (!$zip['ok'] || !is_file($dest)) {
                if ($archivoBd !== '') {
                    @unlink($dir . DIRECTORY_SEPARATOR . $archivoBd);
                }
                @unlink($dest);
                return ['ok' => false, 'msg' => $zip['msg'] ?: 'Falló el zip de archivos.'];
            }
            $bytes += (int) filesize($dest);
            $notas[] = $zip['msg'] . ' (' . $zip['archivos'] . ' archivos)';
        }

        $msg = $mensaje !== '' ? $mensaje : implode('. ', $notas);
        $msg = function_exists('mb_substr') ? mb_substr($msg, 0, 500, 'UTF-8') : substr($msg, 0, 500);

        $st = $pdo->prepare(
            'INSERT INTO copia_seguridad
                (tipo, archivo_bd, archivo_archivos, tamano_bytes, id_usuario, estado, mensaje)
             VALUES (:tipo, :abd, :aar, :tam, :uid, \'ok\', :msg)'
        );
        $st->execute([
            ':tipo' => $tipo,
            ':abd' => $archivoBd,
            ':aar' => $archivoFiles,
            ':tam' => $bytes,
            ':uid' => $idUsuario > 0 ? $idUsuario : null,
            ':msg' => $msg,
        ]);
        $id = (int) $pdo->lastInsertId();
        copia_seguridad_rotar($pdo, COPIA_SEGURIDAD_MAX_KEEP, [$id, $exceptId]);
        return ['ok' => true, 'msg' => 'Copia generada.', 'id_copia' => $id];
    } catch (Throwable $e) {
        error_log('copia_seguridad_generar: ' . $e->getMessage());
        if ($archivoBd !== '') {
            @unlink($dir . DIRECTORY_SEPARATOR . $archivoBd);
        }
        if ($archivoFiles !== '') {
            @unlink($dir . DIRECTORY_SEPARATOR . $archivoFiles);
        }
        return ['ok' => false, 'msg' => 'No se pudo generar la copia.'];
    }
}

function copia_seguridad_obtener(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM copia_seguridad WHERE id_copia = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function copia_seguridad_borrar_archivos_fila(array $row): void
{
    foreach (['archivo_bd', 'archivo_archivos'] as $col) {
        $name = (string) ($row[$col] ?? '');
        $abs = copia_seguridad_abs($name);
        if ($abs !== null && is_file($abs)) {
            @unlink($abs);
        }
    }
}

function copia_seguridad_eliminar(PDO $pdo, int $id): array
{
    $row = copia_seguridad_obtener($pdo, $id);
    if (!$row) {
        return ['ok' => false, 'msg' => 'Copia no encontrada.'];
    }
    copia_seguridad_borrar_archivos_fila($row);
    $pdo->prepare('DELETE FROM copia_seguridad WHERE id_copia = ?')->execute([$id]);
    return ['ok' => true, 'msg' => 'Copia eliminada.'];
}

function copia_seguridad_rotar(PDO $pdo, int $keep = COPIA_SEGURIDAD_MAX_KEEP, array $exceptIds = []): void
{
    $except = [];
    foreach ($exceptIds as $ex) {
        $ex = (int) $ex;
        if ($ex > 0) {
            $except[$ex] = true;
        }
    }
    $st = $pdo->query(
        "SELECT id_copia FROM copia_seguridad WHERE estado = 'ok' ORDER BY fecha_creacion DESC, id_copia DESC"
    );
    $ids = $st ? ($st->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
    $kept = 0;
    foreach ($ids as $idRaw) {
        $id = (int) $idRaw;
        if (isset($except[$id])) {
            $kept++;
            continue;
        }
        $kept++;
        if ($kept > $keep) {
            copia_seguridad_eliminar($pdo, $id);
        }
    }
}

function copia_seguridad_strip_definer(string $sql): string
{
    return (string) preg_replace('/\sDEFINER=`[^`]+`@`[^`]+`/i', '', $sql);
}

function copia_seguridad_restaurar_bd_cli(string $sqlPath): bool
{
    $bin = copia_seguridad_mysql_bin('mysql');
    if ($bin === null) {
        return false;
    }
    $creds = copia_seguridad_db_creds();
    if ($creds['name'] === '') {
        return false;
    }
    $cnf = copia_seguridad_write_defaults_file($creds);
    try {
        $res = copia_seguridad_run_cmd(
            [$bin, '--defaults-extra-file=' . $cnf, '--default-character-set=utf8mb4', $creds['name']],
            $sqlPath
        );
        return $res['ok'];
    } finally {
        @unlink($cnf);
    }
}

function copia_seguridad_restaurar_bd_pdo(string $sqlPath): void
{
    require_once __DIR__ . '/../core/db.php';
    global $pdo;
    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('Sin conexión PDO.');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $pdo->exec('SET UNIQUE_CHECKS=0');
    $pdo->exec("SET NAMES utf8mb4");

    $fh = fopen($sqlPath, 'rb');
    if ($fh === false) {
        throw new RuntimeException('No se pudo leer el SQL.');
    }
    $buf = '';
    $delimiter = ';';
    while (!feof($fh)) {
        $line = fgets($fh);
        if ($line === false) {
            break;
        }
        $trim = ltrim($line);
        if ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, '#')) {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(\S+)/i', $trim, $m)) {
            $delimiter = $m[1];
            continue;
        }
        $buf .= $line;
        $end = $delimiter . "\n";
        $pos = strrpos($buf, $end);
        if ($pos === false && str_ends_with(rtrim($buf), $delimiter)) {
            $stmt = copia_seguridad_strip_definer(trim(substr(rtrim($buf), 0, -strlen($delimiter))));
            $buf = '';
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
            continue;
        }
        if ($pos !== false) {
            $stmt = copia_seguridad_strip_definer(trim(substr($buf, 0, $pos)));
            $buf = substr($buf, $pos + strlen($end));
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
    }
    $tail = copia_seguridad_strip_definer(trim($buf));
    if ($tail !== '' && $tail !== $delimiter) {
        if (str_ends_with($tail, $delimiter)) {
            $tail = trim(substr($tail, 0, -strlen($delimiter)));
        }
        if ($tail !== '') {
            $pdo->exec($tail);
        }
    }
    fclose($fh);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    $pdo->exec('SET UNIQUE_CHECKS=1');
}

function copia_seguridad_restaurar_bd(string $gzBasename): void
{
    $abs = copia_seguridad_abs($gzBasename);
    if ($abs === null) {
        throw new RuntimeException('Archivo de base de datos no válido.');
    }
    $sqlTmp = copia_seguridad_gunzip_to_temp($abs);
    try {
        if (!copia_seguridad_restaurar_bd_cli($sqlTmp)) {
            copia_seguridad_restaurar_bd_pdo($sqlTmp);
        }
    } finally {
        @unlink($sqlTmp);
    }
}

function copia_seguridad_zip_entry_permitido(string $name): bool
{
    $name = str_replace('\\', '/', $name);
    $name = ltrim($name, '/');
    if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/')) {
        return false;
    }
    if (!preg_match('#^(img|uploads)/#', $name)) {
        return false;
    }
    if (str_ends_with($name, '/')) {
        return true;
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh'], true)) {
        return false;
    }
    return true;
}

function copia_seguridad_restaurar_archivos(string $zipBasename): void
{
    $abs = copia_seguridad_abs($zipBasename);
    if ($abs === null) {
        throw new RuntimeException('Archivo zip no válido.');
    }
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZipArchive no está disponible.');
    }
    $zip = new ZipArchive();
    if ($zip->open($abs) !== true) {
        throw new RuntimeException('No se pudo abrir el zip.');
    }
    $root = copia_seguridad_webroot();
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $stat = $zip->statIndex($i);
        $name = (string) ($stat['name'] ?? '');
        if (!copia_seguridad_zip_entry_permitido($name)) {
            continue;
        }
        if (str_ends_with($name, '/')) {
            continue;
        }
        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
        $dir = dirname($target);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $contents = $zip->getFromIndex($i);
        if ($contents === false) {
            continue;
        }
        file_put_contents($target, $contents);
    }
    $zip->close();
}

function copia_seguridad_invalidar_cache(): void
{
    if (function_exists('cache_flush_all')) {
        cache_flush_all();
        return;
    }
    cache_delete_prefix('evento_local:list');
    cache_delete_prefix('menus_portal_activos');
}

/**
 * @return array{ok:bool,msg:string}
 */
function copia_seguridad_restaurar(PDO $pdo, int $idCopia, bool $restBd, bool $restArchivos, int $idUsuario, string $confirmacion): array
{
    copia_seguridad_prepare_runtime();
    if (strtoupper(trim($confirmacion)) !== COPIA_SEGURIDAD_CONFIRMAR) {
        return ['ok' => false, 'msg' => 'Escriba RESTAURAR para confirmar.'];
    }
    $row = copia_seguridad_obtener($pdo, $idCopia);
    if (!$row || ($row['estado'] ?? '') !== 'ok') {
        return ['ok' => false, 'msg' => 'Copia no encontrada o no válida.'];
    }
    $tieneBd = copia_seguridad_basename_valido((string) ($row['archivo_bd'] ?? ''));
    $tieneArch = copia_seguridad_basename_valido((string) ($row['archivo_archivos'] ?? ''));
    if ($restBd && !$tieneBd) {
        return ['ok' => false, 'msg' => 'Esta copia no incluye base de datos.'];
    }
    if ($restArchivos && !$tieneArch) {
        return ['ok' => false, 'msg' => 'Esta copia no incluye archivos.'];
    }
    if (!$restBd && !$restArchivos) {
        return ['ok' => false, 'msg' => 'Elija qué restaurar (base de datos y/o archivos).'];
    }

    $snap = copia_seguridad_generar(
        $pdo,
        $restBd,
        $restArchivos,
        $idUsuario,
        'Snapshot previo a restaurar #' . $idCopia,
        $idCopia
    );
    if (!$snap['ok']) {
        return ['ok' => false, 'msg' => 'No se pudo crear el snapshot previo: ' . ($snap['msg'] ?? '')];
    }

    try {
        if ($restBd) {
            copia_seguridad_restaurar_bd((string) $row['archivo_bd']);
        }
        if ($restArchivos) {
            copia_seguridad_restaurar_archivos((string) $row['archivo_archivos']);
        }
        copia_seguridad_invalidar_cache();
        return ['ok' => true, 'msg' => 'Restauración completada. Se guardó un snapshot previo (copia #' . (int) ($snap['id_copia'] ?? 0) . ').'];
    } catch (Throwable $e) {
        error_log('copia_seguridad_restaurar: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'La restauración falló. Puede usar el snapshot previo.'];
    }
}

function copia_seguridad_format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1, '.', '') . ' KB';
    }
    return number_format($bytes / 1048576, 1, '.', '') . ' MB';
}
