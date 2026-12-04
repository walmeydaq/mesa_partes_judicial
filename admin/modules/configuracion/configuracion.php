<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../includes/media_tile_helper.php';
include '../../includes/head_setup.php';
$usuario = $_SESSION['usuario'];
$giros = $pdo->query('SELECT id_giro, nombre FROM giros ORDER BY nombre ASC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Configuración - SISMYPE</title>
  <style>
    .config-tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 1.25rem;
    }
    .config-tab {
      padding: 8px 16px;
      border: 1px solid #d1d5db;
      background: #fff;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 500;
      font-size: 0.9rem;
      color: #334155;
    }
    .config-tab:hover { border-color: #94a3b8; }
    .config-tab.active {
      background: var(--admin-primary, #2563eb);
      color: #fff;
      border-color: var(--admin-primary, #2563eb);
    }
    .config-tab-panel { display: none; }
    .config-tab-panel.active { display: block; }
    .config-qr-sitio {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: 14px;
      max-width: 520px;
    }
    .config-qr-sitio__url {
      margin: 0;
      font-size: 0.95rem;
      color: #334155;
      word-break: break-all;
    }
    .config-qr-sitio__canvas-wrap {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 12px;
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      min-width: 256px;
      min-height: 256px;
    }
    .config-qr-sitio__canvas-wrap img,
    .config-qr-sitio__canvas-wrap canvas {
      display: block;
      width: 256px;
      height: 256px;
    }
    .config-qr-sitio__actions {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .config-blocks { display: flex; flex-direction: column; gap: 18px; }
    .config-block {
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      padding: 18px 20px;
      background: #fff;
    }
    .config-block .form-hint {
      margin: 0 0 8px;
      font-size: 0.82rem;
      color: #64748b;
    }
    .config-pay-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }
    .config-pay-card {
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 14px;
      background: #f8fafc;
    }
    .config-pay-card h4 {
      margin: 0 0 12px;
      font-size: 0.95rem;
      color: #334155;
    }
    .config-pay-card--yape h4 { color: #7c3aed; }
    .config-pay-card--plin h4 { color: #0284c7; }
    @media (max-width: 900px) {
      .config-pay-grid { grid-template-columns: 1fr; }
    }
    .mant-warning {
      border: 1px solid #fca5a5;
      background: #fef2f2;
      color: #991b1b;
      border-radius: 10px;
      padding: 14px 16px;
      margin-bottom: 16px;
      font-size: 0.86rem;
      line-height: 1.5;
    }
    .mant-warning strong { color: #b91c1c; }
    .mant-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }
    .mant-card {
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 14px 16px;
      background: #fff;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .mant-card__head {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      gap: 10px;
    }
    .mant-card__title { font-weight: 600; color: #334155; font-size: 0.95rem; }
    .mant-card__count {
      font-size: 0.8rem;
      color: #475569;
      background: #f1f5f9;
      border-radius: 999px;
      padding: 2px 10px;
      white-space: nowrap;
    }
    .mant-card__note { margin: 0; font-size: 0.78rem; color: #64748b; }
    .mant-card .btn.danger {
      align-self: flex-start;
      background: #dc2626;
      border-color: #dc2626;
      color: #fff;
    }
    .mant-card .btn.danger:hover { background: #b91c1c; border-color: #b91c1c; }
    .mant-card .btn.danger:disabled { opacity: 0.6; cursor: not-allowed; }
    @media (max-width: 900px) {
      .mant-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'configuracion'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Configuración del Sistema</h1>
        <p class="admin-subtitle">Identidad, sistema, contacto, pagos, privacidad/ARCO y Facturador PRO.</p>
      </header>

      <section class="admin-content">
        <div class="admin-panel">
          <nav class="config-tabs" role="tablist" aria-label="Secciones de configuración">
            <button type="button" class="config-tab active" data-tab="identidad" role="tab" aria-selected="true">
              <i class="fas fa-palette"></i> Identidad
            </button>
            <button type="button" class="config-tab" data-tab="pwa" role="tab" aria-selected="false">
              <i class="fas fa-mobile-alt"></i> PWA
            </button>
            <button type="button" class="config-tab" data-tab="sistema" role="tab" aria-selected="false">
              <i class="fas fa-cogs"></i> Sistema
            </button>
            <button type="button" class="config-tab" data-tab="contacto" role="tab" aria-selected="false">
              <i class="fas fa-address-book"></i> Contacto
            </button>
            <button type="button" class="config-tab" data-tab="pagos" role="tab" aria-selected="false">
              <i class="fas fa-money-bill-wave"></i> Pagos
            </button>
            <button type="button" class="config-tab" data-tab="qr-sitio" role="tab" aria-selected="false">
              <i class="fas fa-qrcode"></i> QR del sitio
            </button>
            <button type="button" class="config-tab" data-tab="correo" role="tab" aria-selected="false">
              <i class="fas fa-envelope"></i> Correo
            </button>
            <button type="button" class="config-tab" data-tab="privacidad" role="tab" aria-selected="false">
              <i class="fas fa-user-shield"></i> Privacidad / ARCO
            </button>
            <button type="button" class="config-tab" data-tab="ceo" role="tab" aria-selected="false">
              <i class="fas fa-user-tie"></i> CEO
            </button>
            <button type="button" class="config-tab" data-tab="mantenimiento" role="tab" aria-selected="false">
              <i class="fas fa-broom"></i> Mantenimiento
            </button>
          </nav>

          <form id="form-configuracion" class="panel-form panel-form-wide" enctype="multipart/form-data">
            <input type="hidden" name="url_logo_actual" id="url_logo_actual">
            <input type="hidden" name="url_favicon_actual" id="url_favicon_actual">
            <input type="hidden" name="url_fondo_actual" id="url_fondo_actual">
            <input type="hidden" name="fondo_updated_at" id="fondo_updated_at">
            <input type="hidden" name="qr_yape_actual" id="qr_yape_actual">
            <input type="hidden" name="qr_plin_actual" id="qr_plin_actual">
            <input type="hidden" name="url_pwa_icon_actual" id="url_pwa_icon_actual">
            <input type="hidden" name="url_pwa_splash_actual" id="url_pwa_splash_actual">
            <input type="hidden" name="pwa_assets_updated_at" id="pwa_assets_updated_at">

            <div class="config-tab-panel active" id="tab-panel-identidad" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-palette"></i> Identidad visual</legend>
                    <p class="form-hint">Título, descripción, logo y fondo del sitio web.</p>
                    <div class="form-grid-2">
                      <div class="form-group">
                        <label for="titulo_web">Título de la web *</label>
                        <input type="text" name="titulo_web" id="titulo_web" required>
                      </div>
                      <div class="form-group">
                        <label for="descripcion_web">Descripción (SEO)</label>
                        <input type="text" name="descripcion_web" id="descripcion_web">
                      </div>
                      <div class="form-group span-full">
                        <label for="url_web">URL canónica del sitio *</label>
                        <input type="url" name="url_web" id="url_web" placeholder="https://chincha.pe" required>
                        <p class="form-hint">Dominio público con https (canonical, sitemap y enlaces de correo). Sin barra final.</p>
                      </div>
                      <div class="span-full">
                        <?php admin_media_tile([
                          'id' => 'logo-input',
                          'name' => 'logo',
                          'label' => 'Logo principal',
                          'accept' => 'image/jpeg,image/png,image/webp,image/gif',
                          'preview_id' => 'logo-preview',
                        ]); ?>
                      </div>
                      <div class="span-full">
                        <?php admin_media_tile([
                          'id' => 'favicon-input',
                          'name' => 'favicon_web',
                          'label' => 'Icono de la web (favicon)',
                          'hint' => 'Formato .ico o imagen (JPG, PNG, WebP, GIF). Se guarda en img/favicon.ico o img/favicon.webp.',
                          'accept' => '.ico,image/x-icon,image/vnd.microsoft.icon,image/jpeg,image/png,image/webp,image/gif',
                          'preview_id' => 'favicon-preview',
                        ]); ?>
                      </div>
                      <div class="span-full">
                        <?php admin_media_tile([
                          'id' => 'fondo-input',
                          'name' => 'fondo_web',
                          'label' => 'Fondo del sitio web',
                          'hint' => 'Se guarda en img/fondo/fondo.webp. Al subir una nueva imagen reemplaza la anterior.',
                          'accept' => 'image/jpeg,image/png,image/webp,image/gif',
                          'preview_id' => 'fondo-preview',
                        ]); ?>
                      </div>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-pwa" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-mobile-alt"></i> Aplicación web (PWA)</legend>
                    <p class="form-hint">Icono instalable e imagen de apertura de la app.</p>
                    <div class="form-grid-2">
                      <div class="form-group span-full">
                        <label class="checkbox-inline">
                          <input type="checkbox" name="pwa_activo" id="pwa_activo" value="1" checked>
                          Activar PWA (instalable en navegadores y móviles)
                        </label>
                      </div>
                      <div class="span-full">
                        <?php admin_media_tile([
                          'id' => 'pwa-icon-input',
                          'name' => 'pwa_icon',
                          'label' => 'Icono de la aplicación',
                          'hint' => 'Puede ser ancho (logo completo). Se encaja en 512×512 sin recortar. img/pwa/app-icon.webp.',
                          'accept' => 'image/png,image/jpeg,image/webp',
                          'preview_id' => 'pwa-icon-preview',
                        ]); ?>
                      </div>
                      <div class="span-full">
                        <?php admin_media_tile([
                          'id' => 'pwa-splash-input',
                          'name' => 'pwa_splash',
                          'label' => 'Imagen de apertura (splash)',
                          'hint' => 'Vertical recomendada. Solo en app instalada. img/pwa/splash-screen.webp.',
                          'accept' => 'image/png,image/jpeg,image/webp',
                          'preview_id' => 'pwa-splash-preview',
                        ]); ?>
                      </div>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-sistema" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-cogs"></i> Sistema y negocio</legend>
                    <p class="form-hint">Giro comercial y modo de operación del sitio.</p>
                    <div class="form-grid-2">
                      <div class="form-group">
                        <label for="id_giro">Giro de negocio *</label>
                        <select name="id_giro" id="id_giro" required>
                          <option value="">Seleccione un giro...</option>
                          <?php foreach ($giros as $g): ?>
                            <option value="<?= (int) $g['id_giro'] ?>"><?= htmlspecialchars((string) $g['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="form-group">
                        <label for="modo_sistema">Estado del sistema</label>
                        <select name="modo_sistema" id="modo_sistema" class="form-control">
                          <option value="produccion">En producción (activo)</option>
                          <option value="lanzamiento">Pre-lanzamiento (portada de espera)</option>
                          <option value="mantenimiento">En mantenimiento</option>
                        </select>
                      </div>
                      <div class="form-group span-full" id="bloque-lanzamiento" style="display:none;">
                        <label for="fecha_hora_lanzamiento">Fecha y hora de lanzamiento</label>
                        <input type="datetime-local" name="fecha_hora_lanzamiento" id="fecha_hora_lanzamiento" step="60">
                        <p class="form-hint" style="margin-top:8px;">
                          Hasta esa fecha los visitantes verán la portada de lanzamiento. Al llegar la hora, el sitio se abre automáticamente.
                        </p>
                      </div>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-contacto" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-address-book"></i> Contacto y redes</legend>
                    <p class="form-hint">Canales de comunicación visibles en la web.</p>
                    <div class="form-grid-2">
                      <div class="form-group">
                        <label for="whatsapp">WhatsApp central</label>
                        <input type="text" name="Whatsapp_Central" id="whatsapp" placeholder="Ej: 51999888777" maxlength="20" inputmode="numeric">
                      </div>
                      <div class="form-group">
                        <label for="correo_admin_notificaciones">Correo de administración (notificaciones)</label>
                        <input type="email" name="correo_admin_notificaciones" id="correo_admin_notificaciones" maxlength="255" placeholder="admin@tudominio.pe" autocomplete="email">
                        <p class="form-hint">Recibe avisos operativos, como asociaciones de guía turística u otras activaciones en cuenta.</p>
                      </div>
                      <div class="form-group">
                        <label for="link_facebook"><i class="fab fa-facebook"></i> Facebook</label>
                        <input type="url" name="link_facebook" id="link_facebook" placeholder="https://facebook.com/...">
                      </div>
                      <div class="form-group">
                        <label for="link_instagram"><i class="fab fa-instagram"></i> Instagram</label>
                        <input type="url" name="link_instagram" id="link_instagram" placeholder="https://instagram.com/...">
                      </div>
                      <div class="form-group">
                        <label for="link_tiktok"><i class="fab fa-tiktok"></i> TikTok</label>
                        <input type="url" name="link_tiktok" id="link_tiktok" placeholder="https://tiktok.com/...">
                      </div>
                      <div class="form-group">
                        <label for="link_youtube"><i class="fab fa-youtube"></i> YouTube</label>
                        <input type="url" name="link_youtube" id="link_youtube" placeholder="https://youtube.com/...">
                      </div>
                      <div class="form-group">
                        <label for="link_x"><i class="fab fa-x-twitter"></i> X (antes Twitter)</label>
                        <input type="url" name="link_x" id="link_x" placeholder="https://x.com/...">
                      </div>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-pagos" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-qrcode"></i> Pagos digitales (Yape / Plin)</legend>
                    <p class="form-hint">QR y números para el checkout. Las imágenes se guardan en <code>img/configuracion/</code> como WebP.</p>
                    <div class="config-pay-grid">
                      <div class="config-pay-card config-pay-card--yape">
                        <h4><i class="fas fa-mobile-alt"></i> Yape</h4>
                        <div class="form-group">
                          <label for="numero_yape">Número Yape</label>
                          <input type="text" name="numero_yape" id="numero_yape" maxlength="20" inputmode="numeric" placeholder="Ej: 987654321">
                        </div>
                        <?php admin_media_tile([
                          'id' => 'qr-yape-input',
                          'name' => 'qr_yape',
                          'label' => 'QR Yape',
                          'accept' => 'image/jpeg,image/png,image/webp,image/gif',
                          'preview_id' => 'qr-yape-preview',
                        ]); ?>
                      </div>
                      <div class="config-pay-card config-pay-card--plin">
                        <h4><i class="fas fa-mobile-alt"></i> Plin</h4>
                        <div class="form-group">
                          <label for="numero_plin">Número Plin</label>
                          <input type="text" name="numero_plin" id="numero_plin" maxlength="20" inputmode="numeric" placeholder="Ej: 987654321">
                        </div>
                        <?php admin_media_tile([
                          'id' => 'qr-plin-input',
                          'name' => 'qr_plin',
                          'label' => 'QR Plin',
                          'accept' => 'image/jpeg,image/png,image/webp,image/gif',
                          'preview_id' => 'qr-plin-preview',
                        ]); ?>
                      </div>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-qr-sitio" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-qrcode"></i> QR del sitio</legend>
                    <p class="form-hint">Se genera con la <strong>URL canónica</strong> del sitio (pestaña Identidad). No requiere guardar: el código se crea al instante para descargar, imprimir o compartir.</p>
                    <div class="config-qr-sitio">
                      <p class="config-qr-sitio__url" id="config-qr-sitio-url">—</p>
                      <div class="config-qr-sitio__canvas-wrap" id="config-qr-sitio-canvas" aria-label="Vista previa del código QR"></div>
                      <div class="config-qr-sitio__actions">
                        <button type="button" class="btn secondary" id="config-qr-sitio-refresh"><i class="fas fa-rotate" aria-hidden="true"></i> Actualizar</button>
                        <button type="button" class="btn primary" id="config-qr-sitio-download"><i class="fas fa-download" aria-hidden="true"></i> Descargar PNG</button>
                        <button type="button" class="btn secondary" id="config-qr-sitio-print"><i class="fas fa-print" aria-hidden="true"></i> Imprimir</button>
                        <button type="button" class="btn secondary" id="config-qr-sitio-copy"><i class="fas fa-copy" aria-hidden="true"></i> Copiar enlace</button>
                        <button type="button" class="btn secondary" id="config-qr-sitio-modal"><i class="fas fa-expand" aria-hidden="true"></i> Abrir modal</button>
                      </div>
                      <p class="form-hint" id="config-qr-sitio-hint" hidden></p>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-correo" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-envelope"></i> Correo SMTP</legend>
                    <p class="form-hint">
                      Parámetros para enviar correos del portal (Gmail o correo corporativo).
                      <strong>Usuario y clave SMTP</strong> se configuran en <code>sisprocu.env</code>
                      (<code>SMTP_USUARIO</code> / <code>SMTP_CLAVE</code>), fuera del webroot.
                      En Gmail use una <strong>contraseña de aplicación</strong>.
                    </p>
                    <div class="form-hint" style="margin-top:10px; padding:12px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:0.85rem; line-height:1.45; color:#334155;">
                      <strong style="display:block; margin-bottom:6px; color:#0f172a;"><i class="fas fa-shield-halved" aria-hidden="true"></i> Entregabilidad / anti-spam</strong>
                      <ul style="margin:0; padding-left:1.2rem;">
                        <li><strong>Gmail sigue siendo válido:</strong> puedes usar <code>smtp.gmail.com</code>, From <code>…@gmail.com</code> y contraseña de aplicación. El sistema no lo bloquea.</li>
                        <li><strong>Opcional (mejor reputación):</strong> correo del dominio del sitio (p. ej. <code>noreply@tudominio.com</code>) vía hosting o Microsoft 365. No es obligatorio.</li>
                        <li>El <strong>From</strong> debe ser el mismo buzón con el que te autenticas en SMTP (o un «enviar como» autorizado por el proveedor).</li>
                        <li>Si usas <strong>dominio propio</strong>: configura en DNS <strong>SPF</strong>, <strong>DKIM</strong> y <strong>DMARC</strong> (<code>p=none</code> al inicio). Con Gmail puro, Google ya firma sus envíos.</li>
                        <li>Prueba la entrega con <a href="https://www.mail-tester.com" target="_blank" rel="noopener noreferrer">mail-tester.com</a> o en Gmail «Mostrar original».</li>
                        <li>Usa TLS (587) o SSL (465); evita envío sin cifrado en producción.</li>
                      </ul>
                    </div>
                    <div class="form-row">
                      <div class="form-group">
                        <label class="checkbox-inline" style="display:inline-flex; align-items:center; gap:8px;">
                          <input type="checkbox" name="smtp_activo" id="smtp_activo" value="1">
                          Activar envío de correos por SMTP
                        </label>
                      </div>
                    </div>
                    <div class="form-row">
                      <div class="form-group">
                        <label for="smtp_proveedor">Proveedor (atajo)</label>
                        <select id="smtp_proveedor" autocomplete="off">
                          <option value="custom">Personalizado / corporativo</option>
                          <option value="gmail">Gmail</option>
                          <option value="outlook">Outlook / Microsoft 365</option>
                        </select>
                        <small style="color:#6b7280; font-size:0.75rem;">Solo rellena host, puerto y cifrado; no se guarda como campo.</small>
                      </div>
                    </div>
                    <div class="form-row">
                      <div class="form-group">
                        <label for="smtp_host">Servidor SMTP *</label>
                        <input type="text" name="smtp_host" id="smtp_host" placeholder="smtp.gmail.com / mail.tudominio.com" autocomplete="off">
                      </div>
                      <div class="form-group">
                        <label for="smtp_puerto">Puerto *</label>
                        <input type="number" name="smtp_puerto" id="smtp_puerto" min="1" max="65535" value="587" autocomplete="off">
                      </div>
                      <div class="form-group">
                        <label for="smtp_encriptacion">Encriptación *</label>
                        <select name="smtp_encriptacion" id="smtp_encriptacion">
                          <option value="tls">TLS (STARTTLS, puerto 587)</option>
                          <option value="ssl">SSL (SMTPS, puerto 465)</option>
                          <option value="none">Ninguna</option>
                        </select>
                      </div>
                    </div>
                    <div class="form-row">
                      <div class="form-group">
                        <label for="smtp_from_email">Correo remitente (From) *</label>
                        <input type="email" name="smtp_from_email" id="smtp_from_email" placeholder="noreply@tudominio.com" autocomplete="off">
                      </div>
                      <div class="form-group">
                        <label for="smtp_from_nombre">Nombre remitente</label>
                        <input type="text" name="smtp_from_nombre" id="smtp_from_nombre" placeholder="Chincha Portal" autocomplete="off">
                      </div>
                      <div class="form-group">
                        <label for="smtp_reply_to">Reply-To (opcional)</label>
                        <input type="email" name="smtp_reply_to" id="smtp_reply_to" placeholder="contacto@tudominio.com" autocomplete="off">
                      </div>
                    </div>
                  </fieldset>
                </section>
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-paper-plane"></i> Probar envío</legend>
                    <p class="form-hint">
                      Guarde primero host/puerto/From. Usuario y clave se leen de <code>sisprocu.env</code>. La prueba usa envío activado.
                    </p>
                    <div class="form-row">
                      <div class="form-group">
                        <label for="smtp_test_to">Destinatario *</label>
                        <input type="email" id="smtp_test_to" placeholder="prueba@ejemplo.com" autocomplete="off">
                      </div>
                      <div class="form-group">
                        <label for="smtp_test_asunto">Asunto</label>
                        <input type="text" id="smtp_test_asunto" value="Prueba de correo SMTP" autocomplete="off">
                      </div>
                    </div>
                    <div class="form-row">
                      <div class="form-group" style="flex:1;">
                        <label for="smtp_test_mensaje">Mensaje</label>
                        <textarea id="smtp_test_mensaje" rows="3" placeholder="Mensaje de prueba">Este es un correo de prueba desde la configuración SMTP del panel admin.</textarea>
                      </div>
                    </div>
                    <div class="form-row">
                      <div class="form-group">
                        <button type="button" class="btn primary" id="btn-smtp-test">
                          <i class="fas fa-paper-plane"></i> Enviar correo de prueba
                        </button>
                      </div>
                    </div>
                  </fieldset>
                </section>
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-file-alt"></i> Log de correo</legend>
                    <p class="form-hint">
                      Registro de envíos y errores SMTP del portal (<code>core/logs/mail.log</code>). No incluye contraseñas.
                    </p>
                    <div class="form-row" style="gap:10px; align-items:center;">
                      <button type="button" class="btn" id="btn-smtp-log-ver">
                        <i class="fas fa-eye"></i> Ver log
                      </button>
                      <button type="button" class="btn danger" id="btn-smtp-log-borrar">
                        <i class="fas fa-trash-alt"></i> Borrar log
                      </button>
                      <small id="smtp-log-meta" style="color:#6b7280; font-size:0.8rem;"></small>
                    </div>
                    <div id="smtp-log-box" style="display:none; margin-top:12px;">
                      <pre id="smtp-log-contenido" style="max-height:320px; overflow:auto; background:#0f172a; color:#e2e8f0; border-radius:10px; padding:12px 14px; font-size:0.78rem; line-height:1.45; white-space:pre-wrap; word-break:break-word; margin:0;"></pre>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-privacidad" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-user-shield"></i> Responsable del tratamiento (Ley 29733)</legend>
                    <p class="form-hint">
                      Estos datos se muestran en la <strong>Política de privacidad</strong> y en el
                      <strong>Libro de reclamaciones</strong> del sitio (identidad del responsable/proveedor, canales ARCO, encargados y transferencias).
                      Completa la razón social, RUC y domicilio reales de quien opera el portal.
                    </p>
                    <div class="form-grid-2">
                      <div class="form-group">
                        <label for="privacidad_razon_social">Razón social / nombre del responsable *</label>
                        <input type="text" name="privacidad_razon_social" id="privacidad_razon_social" maxlength="255" placeholder="Ej. EMPRESA SAC" autocomplete="organization">
                      </div>
                      <div class="form-group">
                        <label for="privacidad_ruc">RUC *</label>
                        <input type="text" name="privacidad_ruc" id="privacidad_ruc" maxlength="20" inputmode="numeric" pattern="[0-9]{11}" placeholder="11 dígitos" autocomplete="off">
                      </div>
                      <div class="form-group span-full">
                        <label for="privacidad_domicilio">Domicilio fiscal / de notificación *</label>
                        <input type="text" name="privacidad_domicilio" id="privacidad_domicilio" maxlength="500" placeholder="Av. / Jr. / Calle, número, referencia" autocomplete="street-address">
                      </div>
                      <div class="form-group">
                        <label for="privacidad_distrito">Distrito</label>
                        <input type="text" name="privacidad_distrito" id="privacidad_distrito" maxlength="120" autocomplete="address-level3">
                      </div>
                      <div class="form-group">
                        <label for="privacidad_provincia">Provincia</label>
                        <input type="text" name="privacidad_provincia" id="privacidad_provincia" maxlength="120" autocomplete="address-level2">
                      </div>
                      <div class="form-group">
                        <label for="privacidad_departamento">Departamento</label>
                        <input type="text" name="privacidad_departamento" id="privacidad_departamento" maxlength="120" autocomplete="address-level1">
                      </div>
                    </div>
                  </fieldset>
                </section>

                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-envelope-open-text"></i> Canales y plazo ARCO</legend>
                    <p class="form-hint">
                      Correo y/o teléfono donde el titular ejercerá acceso, rectificación, cancelación y oposición.
                      El plazo orientativo se publica en la política (días hábiles).
                    </p>
                    <div class="form-grid-2">
                      <div class="form-group">
                        <label for="privacidad_correo_arco">Correo para derechos ARCO *</label>
                        <input type="email" name="privacidad_correo_arco" id="privacidad_correo_arco" maxlength="255" placeholder="privacidad@tudominio.pe" autocomplete="email">
                      </div>
                      <div class="form-group">
                        <label for="privacidad_telefono_arco">Teléfono / WhatsApp ARCO</label>
                        <input type="text" name="privacidad_telefono_arco" id="privacidad_telefono_arco" maxlength="40" placeholder="Opcional" autocomplete="tel">
                      </div>
                      <div class="form-group">
                        <label for="privacidad_plazo_arco_dias">Plazo de atención ARCO (días hábiles)</label>
                        <input type="number" name="privacidad_plazo_arco_dias" id="privacidad_plazo_arco_dias" min="1" max="90" value="10">
                        <small style="color:#6b7280; font-size:0.75rem;">Por defecto 10. Ajusta según tu procedimiento interno.</small>
                      </div>
                    </div>
                  </fieldset>
                </section>

                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-share-nodes"></i> Encargados y transferencias</legend>
                    <p class="form-hint">
                      Texto publicado en la política. Puedes editarlo para nombrar proveedores concretos (hosting, Culqi, SMTP, etc.).
                    </p>
                    <div class="form-group">
                      <label for="privacidad_encargados">Encargados / proveedores de tratamiento</label>
                      <textarea name="privacidad_encargados" id="privacidad_encargados" rows="5" placeholder="Describe quién trata datos por cuenta del responsable…"></textarea>
                    </div>
                    <div class="form-group">
                      <label for="privacidad_transferencias">Transferencias internacionales</label>
                      <textarea name="privacidad_transferencias" id="privacidad_transferencias" rows="4" placeholder="Indica si hay tratamiento fuera del Perú y en qué casos…"></textarea>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="config-tab-panel" id="tab-panel-mantenimiento" role="tabpanel">
              <div class="config-blocks">
                <section class="config-block form-section">
                  <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                    <legend><i class="fas fa-broom"></i> Mantenimiento de datos</legend>
                    <div class="mant-warning">
                      <strong>Acción irreversible.</strong> Al limpiar un dominio se borran de forma permanente sus datos y, cuando aplica, el <em>auto_increment</em> reinicia en 1.
                      Se <strong>preservan</strong> los catálogos (rubros, planes, categorías, tipos, distritos, series, etc.) y las cuentas <strong>administrador</strong>.
                      No se eliminan archivos del disco (imágenes, CVs), solo los registros de la base de datos.
                    </div>
                    <div id="mant-lista" class="mant-grid">
                      <p class="form-hint">Cargando dominios…</p>
                    </div>
                  </fieldset>
                </section>
              </div>
            </div>

            <div class="form-actions" id="config-form-actions" style="justify-content: flex-start; margin-top: 20px;">
              <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar cambios</button>
            </div>
          </form>

          <div class="config-tab-panel" id="tab-panel-ceo" role="tabpanel">
          <form id="form-ceo" class="panel-form panel-form-wide" enctype="multipart/form-data">
            <div class="config-blocks">
              <section class="config-block form-section">
                <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                  <legend><i class="fas fa-camera"></i> Foto de perfil</legend>
                  <p class="form-hint">Se guarda al instante como WebP en <code>img/ceo/perfil.webp</code> (sin recargar la página).</p>
                  <div class="span-full">
                    <?php admin_media_tile([
                      'id' => 'ceo-perfil-input',
                      'name' => '',
                      'label' => 'Foto de perfil (/ceo)',
                      'hint' => 'JPG, PNG o WEBP — máx. 5 MB.',
                      'accept' => 'image/jpeg,image/png,image/webp',
                      'wrapper_id' => 'ceo-perfil-media',
                      'preview_id' => 'ceo-perfil-preview',
                      'clear_id' => 'ceo-perfil-clear',
                    ]); ?>
                  </div>
                </fieldset>
              </section>

              <section class="config-block form-section">
                <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                  <legend><i class="fas fa-images"></i> Galería de fotos</legend>
                  <p class="form-hint">Agrega o quita fotos al instante. Se publican en /ceo (<code>img/ceo/</code>).</p>
                  <div class="admin-galeria" id="ceo-galeria-wrap">
                    <div id="ceo-galeria-grid" class="admin-galeria__items"></div>
                    <button type="button" class="admin-galeria__add" id="ceo-galeria-add" title="Agregar fotos" aria-label="Agregar fotos">
                      <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
                    </button>
                  </div>
                  <input type="file" id="ceo-galeria-files" accept="image/jpeg,image/png,image/webp" multiple hidden>
                </fieldset>
              </section>

              <section class="config-block form-section">
                <fieldset class="form-section" style="border:0; padding:0; margin:0;">
                  <legend><i class="fas fa-user-tie"></i> Textos del bloque principal</legend>
                  <p class="form-hint">Solo este bloque (como en /ceo). Usa <code>{titulo_web}</code> en el párrafo. El resto de la página no se edita aquí.</p>
                  <div class="form-row">
                    <div class="form-group">
                      <label for="ceo-nombre">Nombre *</label>
                      <input type="text" id="ceo-nombre" name="nombre" maxlength="80" required>
                    </div>
                    <div class="form-group">
                      <label for="ceo-lead-destacado">Frase destacada del lead (negrita)</label>
                      <input type="text" id="ceo-lead-destacado" name="lead_destacado" maxlength="160" placeholder="Programador de aplicaciones web y móviles">
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="ceo-lead">Lead (introducción corta)</label>
                    <textarea id="ceo-lead" name="lead" rows="2" maxlength="400" placeholder="Soy chinchano de corazón. Programador…"></textarea>
                  </div>
                  <div class="form-group">
                    <label for="ceo-intro">Párrafo de presentación</label>
                    <textarea id="ceo-intro" name="intro" rows="4" maxlength="2000"></textarea>
                  </div>
                  <div class="form-group">
                    <label for="ceo-intro-destacado">Frase destacada del párrafo (negrita)</label>
                    <input type="text" id="ceo-intro-destacado" name="intro_destacado" maxlength="200" placeholder="primera ciudad tecnológica del país">
                  </div>
                  <div class="form-row">
                    <div class="form-group">
                      <label for="ceo-chip-1">Dato clave 1</label>
                      <input type="text" id="ceo-chip-1" name="chip1" maxlength="120" placeholder="Programador de aplicaciones web y móviles">
                    </div>
                    <div class="form-group">
                      <label for="ceo-chip-2">Dato clave 2</label>
                      <input type="text" id="ceo-chip-2" name="chip2" maxlength="120" placeholder="SISMYPE · soporte de sistemas">
                    </div>
                    <div class="form-group">
                      <label for="ceo-chip-3">Dato clave 3</label>
                      <input type="text" id="ceo-chip-3" name="chip3" maxlength="120" placeholder="Soporte para más de 500 empresas">
                    </div>
                  </div>
                </fieldset>
              </section>
            </div>

            <div class="form-actions" style="justify-content: flex-start; margin-top: 20px;">
              <button type="submit" class="btn primary" id="ceo-btn-guardar"><i class="fas fa-save"></i> Guardar textos CEO</button>
              <a class="btn secondary" href="/ceo" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt"></i> Ver página</a>
              <span id="ceo-msg" class="form-hint" style="margin:0; align-self:center;" role="status"></span>
            </div>
          </form>
          </div>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('/themes/' . THEME_NAME . '/assets/vendor/qrcode/qrcode.min.js') ?>" defer></script>
  <script src="<?= autoVer('/js/afiliado_qr.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= autoVer('/themes/' . THEME_NAME . '/styles/afiliado-qr.css') ?>">
  <script src="<?= autoVer('js/configuracion.js') ?>" defer></script>
</body>
</html>
