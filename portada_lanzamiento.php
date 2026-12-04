<?php
declare(strict_types=1);
if (!isset($webConfig) || !is_array($webConfig)) {
    require_once __DIR__ . '/core/config_load.php';
}

$titulo = (string) ($webConfig['titulo_web'] ?? 'Próximamente');
$descripcion = (string) ($webConfig['descripcion_web'] ?? '');
$whatsapp = trim((string) ($webConfig['Whatsapp_Central'] ?? ''));
$fechaRaw = trim((string) ($webConfig['fecha_hora_lanzamiento'] ?? ''));
$launchIso = '';
if ($fechaRaw !== '') {
    try {
        $dt = new DateTime($fechaRaw, new DateTimeZone('America/Lima'));
        $launchIso = $dt->format('c');
    } catch (Exception $e) {
        $launchIso = '';
    }
}
$fondoUrl = '';
$urlFondo = trim((string) ($webConfig['url_fondo_web'] ?? ''));
if ($urlFondo !== '') {
    $fondoUrl = '/' . ltrim(str_replace('\\', '/', $urlFondo), '/');
    $v = (int) ($webConfig['fondo_updated_at'] ?? 0);
    if ($v > 0) {
        $fondoUrl .= (str_contains($fondoUrl, '?') ? '&' : '?') . 'v=' . $v;
    }
}

require_once __DIR__ . '/includes/favicon_helper.php';
$faviconMeta = favicon_resolve($webConfig, __DIR__);
$faviconHref = $faviconMeta['href'];
$faviconType = $faviconMeta['type'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> — Próximo lanzamiento</title>
    <link rel="icon" href="<?= htmlspecialchars($faviconHref, ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($faviconType, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" href="<?= htmlspecialchars($faviconHref, ENT_QUOTES, 'UTF-8') ?>">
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
        .launch-wrap {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 560px;
            width: 100%;
            background: #e5e7eb;
            color: #2d5016;
            border: 1px solid #d1d5db;
            border-radius: 24px;
            padding: 40px 32px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        .launch-logo,
        .logo-maint {
            max-width: 200px;
            max-height: 120px;
            margin-bottom: 24px;
            object-fit: contain;
        }
        .icon-box {
            font-size: 50px;
            color: #1f3a0f;
            margin-bottom: 20px;
        }
        .launch-badge {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #1f3a0f;
            margin-bottom: 12px;
        }
        h1 {
            margin: 0 0 12px;
            font-size: clamp(1.5rem, 4vw, 2rem);
            font-weight: 700;
            color: #2d5016;
        }
        .launch-desc {
            margin: 0 0 28px;
            color: #2d5016;
            line-height: 1.6;
            font-size: 1rem;
        }
        .countdown {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 28px;
        }
        .countdown-unit {
            background: #d1d5db;
            border-radius: 12px;
            padding: 14px 8px;
        }
        .countdown-unit span {
            display: block;
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
            color: #2d5016;
        }
        .countdown-unit small {
            display: block;
            margin-top: 4px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #1f3a0f;
        }
        .launch-soon {
            font-size: 1.1rem;
            color: #2d5016;
            margin-bottom: 28px;
        }
        .btn-wa {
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
        .btn-wa:hover {
            opacity: 0.92;
            transform: translateY(-1px);
        }
        @media (max-width: 480px) {
            .countdown { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body class="<?= $fondoUrl !== '' ? 'has-fondo' : '' ?>"<?= $fondoUrl !== '' ? ' style="background-image:url(' . htmlspecialchars($fondoUrl, ENT_QUOTES, 'UTF-8') . ')"' : '' ?>>
    <div class="launch-wrap">
        <?php if (!empty($webConfig['url_logo'])): ?>
            <img src="/<?= htmlspecialchars(ltrim((string) $webConfig['url_logo'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                 alt="Logo" class="launch-logo" onerror="this.style.display='none'">
        <?php endif; ?>
        <div class="icon-box">
            <i class="fas fa-rocket"></i>
        </div>
        <div class="launch-badge">Próximo lanzamiento</div>
        <h1><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($descripcion !== ''): ?>
            <p class="launch-desc"><?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <p class="launch-desc">Estamos preparando algo especial. Muy pronto estaremos en línea.</p>
        <?php endif; ?>

        <?php if ($launchIso !== ''): ?>
            <div class="countdown" id="countdown" aria-live="polite">
                <div class="countdown-unit"><span id="cd-dias">--</span><small>Días</small></div>
                <div class="countdown-unit"><span id="cd-horas">--</span><small>Horas</small></div>
                <div class="countdown-unit"><span id="cd-min">--</span><small>Min</small></div>
                <div class="countdown-unit"><span id="cd-seg">--</span><small>Seg</small></div>
            </div>
        <?php else: ?>
            <p class="launch-soon"><i class="fas fa-hourglass-half"></i> Muy pronto</p>
        <?php endif; ?>

        <?php if ($whatsapp !== ''): ?>
            <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/\D+/', '', $whatsapp), ENT_QUOTES, 'UTF-8') ?>" class="btn-wa" target="_blank" rel="noopener noreferrer">
                <i class="fab fa-whatsapp"></i> Escríbenos por WhatsApp
            </a>
        <?php endif; ?>
    </div>
    <?php if ($launchIso !== ''): ?>
    <script>
    (function () {
        const target = new Date(<?= json_encode($launchIso, JSON_UNESCAPED_UNICODE) ?>).getTime();
        const pad = (n) => String(Math.max(0, n)).padStart(2, '0');
        const el = {
            dias: document.getElementById('cd-dias'),
            horas: document.getElementById('cd-horas'),
            min: document.getElementById('cd-min'),
            seg: document.getElementById('cd-seg')
        };
        function tick() {
            const diff = target - Date.now();
            if (diff <= 0) {
                window.location.reload();
                return;
            }
            const s = Math.floor(diff / 1000);
            const dias = Math.floor(s / 86400);
            const horas = Math.floor((s % 86400) / 3600);
            const min = Math.floor((s % 3600) / 60);
            const seg = s % 60;
            el.dias.textContent = pad(dias);
            el.horas.textContent = pad(horas);
            el.min.textContent = pad(min);
            el.seg.textContent = pad(seg);
        }
        tick();
        setInterval(tick, 1000);
    })();
    </script>
    <?php endif; ?>
</body>
</html>
