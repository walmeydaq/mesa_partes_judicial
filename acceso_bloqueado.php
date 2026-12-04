<?php
declare(strict_types=1);

/**
 * Página de acceso bloqueado por IP (HTTP 403).
 * Puede incluirse desde ip_ban_enforce() o abrirse directamente.
 */

if (!isset($webConfig) || !is_array($webConfig)) {
    require_once __DIR__ . '/core/config_load.php';
}

if (!headers_sent()) {
    http_response_code(403);
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('X-Robots-Tag: noindex, nofollow');
}

$titulo = (string) ($webConfig['titulo_web'] ?? 'Sitio web');
$whatsapp = trim((string) ($webConfig['Whatsapp_Central'] ?? ''));
$fondoUrl = '';
$urlFondo = trim((string) ($webConfig['url_fondo_web'] ?? ''));
if ($urlFondo !== '') {
    $fondoUrl = '/' . ltrim(str_replace('\\', '/', $urlFondo), '/');
    $v = (int) ($webConfig['fondo_updated_at'] ?? 0);
    if ($v > 0) {
        $fondoUrl .= (str_contains($fondoUrl, '?') ? '&' : '?') . 'v=' . $v;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso bloqueado - <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #0f172a;
        }
        body.has-fondo {
            background-repeat: repeat;
            background-size: auto;
            background-position: top left;
            background-attachment: fixed;
        }
        body.has-fondo::before {
            content: '';
            position: fixed;
            inset: 0;
            background: linear-gradient(160deg, rgba(15, 23, 42, 0.88) 0%, rgba(15, 23, 42, 0.72) 100%);
            z-index: 0;
            pointer-events: none;
        }
        .bloqueo-container {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 560px;
            width: 100%;
            background: #e5e7eb;
            color: #111827;
            border: 1px solid #d1d5db;
            border-radius: 24px;
            padding: 40px 32px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        .logo-bloqueo {
            max-width: 200px;
            max-height: 120px;
            margin-bottom: 24px;
            object-fit: contain;
        }
        .icon-box {
            font-size: 50px;
            color: #b42318;
            margin-bottom: 20px;
        }
        h1 {
            font-size: clamp(1.5rem, 4vw, 2rem);
            margin: 0 0 12px;
            font-weight: 700;
            color: #111827;
        }
        p {
            color: #111827;
            line-height: 1.6;
            margin: 0 0 16px;
        }
        .bloqueo-hint {
            font-size: 0.9rem;
            color: #4b5563;
            margin-bottom: 28px;
        }
        .btn-contacto {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: #25d366;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: transform 0.2s, opacity 0.2s;
        }
        .btn-contacto:hover {
            opacity: 0.92;
            transform: translateY(-1px);
        }
    </style>
</head>
<body class="<?= $fondoUrl !== '' ? 'has-fondo' : '' ?>"<?= $fondoUrl !== '' ? ' style="background-image:url(' . htmlspecialchars($fondoUrl, ENT_QUOTES, 'UTF-8') . ')"' : '' ?>>
    <div class="bloqueo-container" role="alert">
        <?php if (!empty($webConfig['url_logo'])): ?>
            <img src="/<?= htmlspecialchars(ltrim((string) $webConfig['url_logo'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                 alt="Logo" class="logo-bloqueo" onerror="this.style.display='none'">
        <?php endif; ?>

        <div class="icon-box">
            <i class="fas fa-ban" aria-hidden="true"></i>
        </div>

        <h1>Acceso bloqueado</h1>
        <p>Tu acceso a <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> ha sido restringido por motivos de seguridad (uso indebido o actividad sospechosa).</p>
        <p class="bloqueo-hint">Si crees que se trata de un error, contáctanos para revisar el caso.</p>

        <?php if ($whatsapp !== ''): ?>
            <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/\D+/', '', $whatsapp) ?? '', ENT_QUOTES, 'UTF-8') ?>" class="btn-contacto" target="_blank" rel="noopener noreferrer">
                <i class="fab fa-whatsapp"></i> Contáctanos por WhatsApp
            </a>
        <?php endif; ?>
    </div>
</body>
</html>
