<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../includes/admin_assets.php';
require_once __DIR__ . '/../../../includes/sorteo_ticket_helper.php';
$idSorteo = (int) ($_GET['id_sorteo'] ?? 0);
$sorteo = sorteo_obtener_por_id($pdo, $idSorteo);
if (!$sorteo) {
    echo 'Sorteo no encontrado';
    exit;
}
$logo = '/' . ltrim((string) ($sorteo['url_imagen_banner'] ?? ''), '/');
$csrfToken = security_csrf_token();
$apiSorteoLive = '/admin/modules/sorteos/models/sorteos_model.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Sorteo en vivo — <?= htmlspecialchars($sorteo['titulo'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= autoVer('styles/sorteo_live.css') ?>">
</head>
<body class="sorteo-live-body" data-id-sorteo="<?= (int) $idSorteo ?>" data-api-url="<?= htmlspecialchars($apiSorteoLive, ENT_QUOTES, 'UTF-8') ?>">
    <div class="sorteo-live-bg"></div>
    <header class="sorteo-live-header">
        <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') ?>" alt="" class="sorteo-live-logo" onerror="this.style.display='none'">
        <h1><?= htmlspecialchars($sorteo['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="sorteo-live-sub">Transmisión en vivo</p>
    </header>
    <main class="sorteo-live-main">
        <aside class="sorteo-live-sidebar">
            <label>Premio a sortear</label>
            <select id="select-premio">
                <option value="0">Sorteo general</option>
            </select>
            <p class="elegibles-count">Tickets elegibles: <strong id="count-elegibles">—</strong></p>
            <button type="button" id="btn-sortear" class="btn-sortear"><i class="fas fa-dice"></i> SORTEAR</button>
            <h3>Historial</h3>
            <ul id="historial-list" class="historial-list"></ul>
        </aside>
        <section class="sorteo-live-stage">
            <div id="animacion" class="animacion-wrap">
                <div id="shuffle-display" class="shuffle-display">---</div>
            </div>
            <div id="ganador-panel" class="ganador-panel" hidden>
                <div class="ganador-label">¡GANADOR!</div>
                <div id="ganador-nombre" class="ganador-nombre"></div>
                <div id="ganador-ticket" class="ganador-ticket"></div>
                <div id="ganador-dni" class="ganador-dni"></div>
            </div>
        </section>
    </main>
    <script>window.ADMIN_CSRF = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE) ?>;</script>
    <script>window.ADMIN_MODULE_BASE = <?= json_encode('/admin/modules/sorteos/', JSON_UNESCAPED_UNICODE) ?>;</script>
    <script src="<?= autoVer('js/admin_fetch.js') ?>"></script>
    <script src="<?= autoVer('js/sorteo_live.js') ?>" defer></script>
</body>
</html>
