<?php
/**
 * Columnas de responsable de datos / ARCO en configuracion (Ley 29733).
 */
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

$cols = [
    'privacidad_razon_social' => "ADD COLUMN `privacidad_razon_social` VARCHAR(255) NULL DEFAULT NULL AFTER `google_maps_api_key`",
    'privacidad_ruc' => "ADD COLUMN `privacidad_ruc` VARCHAR(20) NULL DEFAULT NULL AFTER `privacidad_razon_social`",
    'privacidad_domicilio' => "ADD COLUMN `privacidad_domicilio` VARCHAR(500) NULL DEFAULT NULL AFTER `privacidad_ruc`",
    'privacidad_distrito' => "ADD COLUMN `privacidad_distrito` VARCHAR(120) NULL DEFAULT NULL AFTER `privacidad_domicilio`",
    'privacidad_provincia' => "ADD COLUMN `privacidad_provincia` VARCHAR(120) NULL DEFAULT NULL AFTER `privacidad_distrito`",
    'privacidad_departamento' => "ADD COLUMN `privacidad_departamento` VARCHAR(120) NULL DEFAULT NULL AFTER `privacidad_provincia`",
    'privacidad_correo_arco' => "ADD COLUMN `privacidad_correo_arco` VARCHAR(255) NULL DEFAULT NULL AFTER `privacidad_departamento`",
    'privacidad_telefono_arco' => "ADD COLUMN `privacidad_telefono_arco` VARCHAR(40) NULL DEFAULT NULL AFTER `privacidad_correo_arco`",
    'privacidad_plazo_arco_dias' => "ADD COLUMN `privacidad_plazo_arco_dias` INT UNSIGNED NOT NULL DEFAULT 10 AFTER `privacidad_telefono_arco`",
    'privacidad_encargados' => "ADD COLUMN `privacidad_encargados` TEXT NULL AFTER `privacidad_plazo_arco_dias`",
    'privacidad_transferencias' => "ADD COLUMN `privacidad_transferencias` TEXT NULL AFTER `privacidad_encargados`",
];

$added = [];
foreach ($cols as $name => $ddl) {
    $exists = $pdo->query("SHOW COLUMNS FROM configuracion LIKE " . $pdo->quote($name))->fetch();
    if (!$exists) {
        $pdo->exec('ALTER TABLE `configuracion` ' . $ddl);
        $added[] = $name;
    }
}

// Semilla de textos orientativos solo si están vacíos (editables en admin).
$row = $pdo->query('SELECT privacidad_encargados, privacidad_transferencias, privacidad_plazo_arco_dias FROM configuracion WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if ($row) {
    $updates = [];
    $params = [];
    if (trim((string) ($row['privacidad_encargados'] ?? '')) === '') {
        $updates[] = 'privacidad_encargados = ?';
        $params[] = "Según los servicios activos del portal, pueden intervenir como encargados o proveedores de tratamiento: (1) proveedor de hosting / infraestructura del servidor; (2) pasarelas de pago (p. ej. Culqi) y, cuando aplique, proveedores de facturación electrónica; (3) proveedor de mapas (p. ej. Google Maps / tiles de OpenStreetMap); (4) proveedores de autenticación social (Google, Facebook) si el login con redes está habilitado; (5) proveedor SMTP de correo transaccional. Cada uno recibe solo los datos necesarios para su función.";
    }
    if (trim((string) ($row['privacidad_transferencias'] ?? '')) === '') {
        $updates[] = 'privacidad_transferencias = ?';
        $params[] = "Algunos proveedores (mapas, autenticación OAuth, pasarelas de pago, SMTP o CDN) pueden tratar o almacenar datos fuera del Perú. Cuando ello ocurra, se realiza porque es necesario para prestar el servicio y bajo las condiciones contractuales y de privacidad de cada proveedor. Puedes consultar el detalle de encargados y canales ARCO en esta política y en la configuración publicada por el responsable.";
    }
    if ((int) ($row['privacidad_plazo_arco_dias'] ?? 0) <= 0) {
        $updates[] = 'privacidad_plazo_arco_dias = ?';
        $params[] = 10;
    }
    if ($updates) {
        $params[] = 1;
        $pdo->prepare('UPDATE configuracion SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
    }
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'msg' => 'Columnas privacidad/ARCO listas',
    'added' => $added,
], JSON_UNESCAPED_UNICODE);
