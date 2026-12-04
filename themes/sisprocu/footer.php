<footer>
    <section class="footer-newsletter" id="footer-newsletter" aria-labelledby="footer-newsletter-title">
      <?php
        if (!function_exists('security_csrf_token')) {
            require_once __DIR__ . '/../../includes/security_helper.php';
        }
        $nlCsrf = htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8');
        $nlPrivUrl = htmlspecialchars(site_url('privacidad'), ENT_QUOTES, 'UTF-8');
        $nlTitulo = htmlspecialchars((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
      ?>
      <div class="footer-newsletter__inner">
        <div class="footer-newsletter__copy">
          <h3 id="footer-newsletter-title" class="footer-newsletter__title">Suscríbete</h3>
          <p class="footer-newsletter__text">Recibe promociones y ofertas de <?= $nlTitulo ?> en tu correo.</p>
        </div>
        <form id="form-footer-newsletter" class="footer-newsletter__form" novalidate>
          <input type="hidden" name="csrf_token" value="<?= $nlCsrf ?>">
          <input type="hidden" name="action" value="suscribir">
          <div class="footer-newsletter__row">
            <label class="sr-only" for="nl-email">Correo electrónico</label>
            <input type="email" id="nl-email" name="email" class="footer-newsletter__input" maxlength="150" required placeholder="Tu correo electrónico" autocomplete="email">
            <button type="submit" class="footer-newsletter__btn" id="nl-submit">Suscribirme</button>
          </div>
          <label class="footer-newsletter__consent">
            <input type="checkbox" name="consentimiento" id="nl-consent" value="1" required>
            <span>Acepto recibir promociones y ofertas. Ver <a href="<?= $nlPrivUrl ?>">Política de privacidad</a>.</span>
          </label>
          <p id="nl-status" class="footer-newsletter__status" role="status" hidden></p>
        </form>
      </div>
    </section>

    <div class="footer-content">
        <?php
            $footerLogo = trim((string) ($webConfig['url_logo'] ?? ''));
            if ($footerLogo !== '' && !preg_match('/^https?:\/\//i', $footerLogo)) {
                $footerLogo = '/' . ltrim(str_replace('\\', '/', $footerLogo), '/');
            }
            $footerTitulo = htmlspecialchars((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
            $footerDesc = trim((string) ($webConfig['descripcion_web'] ?? ''));
            if ($footerDesc === '') {
                $footerDesc = 'El directorio virtual de Chincha';
            }
            $footerDescEsc = htmlspecialchars($footerDesc, ENT_QUOTES, 'UTF-8');

            if (!function_exists('config_redes_sociales_header')) {
                require_once __DIR__ . '/../../includes/config_redes_helper.php';
            }
            $footerRedesSociales = config_redes_sociales_header(is_array($webConfig ?? null) ? $webConfig : []);
        ?>
        <div class="footer-section footer-brand-col">
            <div class="footer-brand">
                <?php if ($footerLogo !== ''): ?>
                <a class="footer-brand__link" href="<?= htmlspecialchars(site_url('nosotros'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= $footerTitulo ?>">
                    <img class="footer-brand__logo" src="<?= htmlspecialchars($footerLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $footerTitulo ?>" width="280" height="80" loading="lazy" decoding="async">
                </a>
                <?php endif; ?>
                <p class="footer-brand__desc"><?= $footerDescEsc ?></p>
            </div>
            <?php if ($footerRedesSociales !== []): ?>
            <div class="footer-follow">
                <h4>Síguenos</h4>
                <nav class="header-top-social footer-follow-social" aria-label="Redes sociales">
                  <?php foreach ($footerRedesSociales as $redSocial): ?>
                  <a href="<?= htmlspecialchars((string) $redSocial['url'], ENT_QUOTES, 'UTF-8') ?>"
                     class="header-top-social__link header-top-social__link--<?= htmlspecialchars((string) $redSocial['tone'], ENT_QUOTES, 'UTF-8') ?>"
                     target="_blank"
                     rel="noopener noreferrer"
                     aria-label="<?= htmlspecialchars((string) $redSocial['label'], ENT_QUOTES, 'UTF-8') ?>"
                     title="<?= htmlspecialchars((string) $redSocial['label'], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-brands <?= htmlspecialchars((string) $redSocial['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                  </a>
                  <?php endforeach; ?>
                </nav>
            </div>
            <?php endif; ?>
        </div>

        <div class="footer-section footer-links">
            <h4>Enlaces Rápidos</h4>
            <ul class="quick-links">
                <li>
                    <a href="<?= site_url('nosotros') ?>">
                        <i class="fas fa-users"></i> Nosotros
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('mapa_sitio') ?>">
                        <i class="fas fa-house"></i> Mapa del sitio
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('conoce_chincha') ?>">
                        <i class="fas fa-landmark"></i> Conocenos
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('sugerencias') ?>">
                        <i class="fas fa-lightbulb"></i> Sugerencias
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('preguntas_frecuentes') ?>">
                        <i class="fas fa-circle-question"></i> Preguntas frecuentes
                    </a>
                </li>
            </ul>
        </div>

        <div class="footer-section footer-links footer-links--more">
            <h4 class="footer-section__title-spacer" aria-hidden="true">&nbsp;</h4>
            <ul class="quick-links">
                <li>
                    <a href="<?= site_url('libro_reclamaciones') ?>">
                        <i class="fas fa-book"></i> Libro de reclamaciones
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('terminos') ?>">
                        <i class="fas fa-file-contract"></i> Términos de servicio
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('privacidad') ?>">
                        <i class="fas fa-shield-halved"></i> Política de privacidad
                    </a>
                </li>
                <li>
                    <a href="#preferencias-cookies" data-chincha-consent-open>
                        <i class="fas fa-cookie-bite"></i> Cookies y mapas
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('contacto') ?>">
                        <i class="fas fa-envelope"></i> Contacto
                    </a>
                </li>
            </ul>
        </div>

        <div class="footer-section footer-social">
            <div class="footer-libro">
                <a
                    class="footer-libro__link"
                    href="<?= htmlspecialchars(site_url('libro_reclamaciones'), ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Ir al libro de reclamaciones"
                >
                    <img
                        class="footer-libro__img"
                        src="/img/libro_reclamaciones.webp"
                        alt="Libro de reclamaciones"
                        width="220"
                        height="80"
                        loading="lazy"
                        decoding="async"
                    >
                </a>
            </div>
            <div class="footer-security">
                <div class="footer-security__badge" role="note" aria-label="Certificado de seguridad del sitio">
                    <span class="footer-security__icon" aria-hidden="true">
                        <i class="fas fa-shield-halved"></i>
                    </span>
                    <div class="footer-security__copy">
                        <p class="footer-security__title">Web protegida</p>
                        <p class="footer-security__text">
                            Navegación segura: cuidamos tu información y la privacidad de tus datos.
                        </p>
                        <a class="footer-security__link" href="<?= site_url('privacidad') ?>">
                            Ver política de privacidad
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <?php
        $wsNum = $webConfig['Whatsapp_Central'] ?? '';
        $wsLink = preg_replace('/[^0-9]/', '', $wsNum);
    ?>
    <?php if (!empty($wsLink)): ?>
        <a href="https://api.whatsapp.com/send?phone=<?= htmlspecialchars($wsLink) ?>&text=Hola%20<?= urlencode((string) ($webConfig['titulo_web'] ?? '')) ?>"
           class="whatsapp-float"
           target="_blank"
           rel="noopener noreferrer"
           aria-label="WhatsApp">
            <i class="fab fa-whatsapp"></i>
        </a>
    <?php endif; ?>

    <button id="btn-scroll-top" class="btn-scroll-top" aria-label="Subir al inicio">
        <i class="fas fa-chevron-up"></i>
    </button>

    <?php
        if (!isset($pwaActivaHeader)) {
            require_once __DIR__ . '/../../includes/pwa_helper.php';
            $pwaActivaHeader = pwa_esta_activa($webConfig);
        }
    ?>
    <?php if (!empty($pwaActivaHeader)):
        $pwaBannerIcon = pwa_ensure_static_icons($webConfig)['any_192'];
    ?>
    <aside id="pwa-install-banner" class="pwa-install-banner" aria-hidden="true" aria-label="Instalar aplicación">
        <img
            class="pwa-install-banner__icon"
            src="<?= htmlspecialchars($pwaBannerIcon, ENT_QUOTES, 'UTF-8') ?>"
            alt=""
            width="44"
            height="44"
            loading="lazy"
            decoding="async"
        >
        <div class="pwa-install-banner__body">
            <p class="pwa-install-banner__title" id="pwa-install-title">Instalar <?= htmlspecialchars($webConfig['titulo_web'] ?? 'Directorio', ENT_QUOTES, 'UTF-8') ?></p>
            <p class="pwa-install-banner__text" id="pwa-install-text">Instala nuestra App en tu dispositivo.</p>
            <ol id="pwa-ios-steps" class="pwa-install-banner__steps" hidden>
                <li>Abre esta página en <strong>Safari</strong>.</li>
                <li>Toca el botón <strong>Compartir</strong> <span aria-hidden="true">(□↑)</span>.</li>
                <li>Elige <strong>Añadir a pantalla de inicio</strong>.</li>
                <li>Confirma con <strong>Añadir</strong>.</li>
            </ol>
        </div>
        <div class="pwa-install-banner__actions">
            <button type="button" id="pwa-install-btn" class="pwa-install-banner__btn pwa-install-banner__btn--primary">Instalar</button>
            <button type="button" id="pwa-install-dismiss" class="pwa-install-banner__btn pwa-install-banner__btn--ghost" aria-label="Cerrar">Ahora no</button>
        </div>
    </aside>
    <?php endif; ?>

    <div class="footer-bottom">
         <p><a href="<?= htmlspecialchars(site_url(), ENT_QUOTES, 'UTF-8') ?>">SISPROCU</a> &copy; 2025 - <?= date('Y') ?> - Todos los derechos reservados.</p>
    </div>
</footer>

<?php
    $chinchaConsentCookie = isset($_COOKIE['chincha_consent']) ? (string) $_COOKIE['chincha_consent'] : '';
    $chinchaConsentKnown = ($chinchaConsentCookie === 'terceros' || $chinchaConsentCookie === 'necessary');
?>
<aside id="chincha-consent-banner"
       class="chincha-consent-banner<?= $chinchaConsentKnown ? '' : ' is-visible' ?>"
       role="dialog"
       aria-labelledby="chincha-consent-title"
       aria-hidden="<?= $chinchaConsentKnown ? 'true' : 'false' ?>">
  <div class="chincha-consent-banner__body">
    <p class="chincha-consent-banner__title" id="chincha-consent-title">Cookies y mapas</p>
    <p class="chincha-consent-banner__text">Usamos cookies necesarias para la sesión y el carrito. Los mapas cargan servicios de terceros (p. ej. Google Maps).
      <a href="<?= htmlspecialchars(site_url('privacidad'), ENT_QUOTES, 'UTF-8') ?>#sec-4">Más información</a>.
    </p>
  </div>
  <div class="chincha-consent-banner__actions">
    <button type="button" class="chincha-consent-banner__btn chincha-consent-banner__btn--ghost" data-consent="necessary" id="chincha-consent-necessary">Solo necesarias</button>
    <button type="button" class="chincha-consent-banner__btn chincha-consent-banner__btn--primary" data-consent="terceros" id="chincha-consent-terceros">Entendido</button>
  </div>
</aside>
<script>
(function () {
  var KEY = 'chincha_consent';
  var MAX_AGE = 15552000;

  function readCookie() {
    var parts = (document.cookie || '').split(';');
    for (var i = 0; i < parts.length; i++) {
      var p = parts[i].trim();
      if (p.indexOf(KEY + '=') === 0) {
        return decodeURIComponent(p.slice(KEY.length + 1));
      }
    }
    return '';
  }

  function writeChoice(value) {
    try { localStorage.setItem(KEY, value); } catch (e) {}
    try {
      document.cookie = KEY + '=' + encodeURIComponent(value) + '; path=/; max-age=' + MAX_AGE + '; SameSite=Lax';
    } catch (e2) {}
    document.documentElement.setAttribute('data-chincha-consent', value);
  }

  function getChoice() {
    try {
      var s = localStorage.getItem(KEY) || '';
      if (s === 'terceros' || s === 'necessary') return s;
    } catch (e) {}
    var c = readCookie();
    return (c === 'terceros' || c === 'necessary') ? c : '';
  }

  function hideBanner() {
    var el = document.getElementById('chincha-consent-banner');
    if (!el) return;
    el.classList.remove('is-visible');
    el.setAttribute('aria-hidden', 'true');
  }

  function showBanner() {
    var el = document.getElementById('chincha-consent-banner');
    if (!el) return;
    el.classList.add('is-visible');
    el.setAttribute('aria-hidden', 'false');
  }

  function applyChoice(value) {
    if (value !== 'terceros' && value !== 'necessary') return;
    writeChoice(value);
    hideBanner();
    if (value === 'terceros') {
      if (window.ChinchaConsent && typeof window.ChinchaConsent.setTerceros === 'function') {
        window.ChinchaConsent.setTerceros();
        return;
      }
      // Sin ChinchaConsent: recargar para que PHP inyecte Maps.
      if (!(window.google && window.google.maps)) {
        window.location.reload();
        return;
      }
    }
    if (value === 'necessary') {
      if (window.ChinchaConsent && typeof window.ChinchaConsent.setNecessary === 'function') {
        window.ChinchaConsent.setNecessary();
        return;
      }
    }
    try {
      window.dispatchEvent(new CustomEvent('chincha:consent', { detail: { choice: value } }));
      if (value === 'terceros') window.dispatchEvent(new Event('chincha:maps-enabled'));
    } catch (e3) {}
  }

  var el = document.getElementById('chincha-consent-banner');
  if (!el) return;
  var choice = getChoice();
  if (choice) {
    hideBanner();
    writeChoice(choice);
  } else {
    showBanner();
  }

  var btnNec = document.getElementById('chincha-consent-necessary');
  var btnTer = document.getElementById('chincha-consent-terceros');
  if (btnNec) {
    btnNec.addEventListener('click', function (ev) {
      ev.preventDefault();
      applyChoice('necessary');
    });
  }
  if (btnTer) {
    btnTer.addEventListener('click', function (ev) {
      ev.preventDefault();
      applyChoice('terceros');
    });
  }

  var prefLinks = document.querySelectorAll('[data-chincha-consent-open]');
  for (var i = 0; i < prefLinks.length; i++) {
    prefLinks[i].addEventListener('click', function (ev) {
      ev.preventDefault();
      showBanner();
    });
  }
})();
</script>
<?php
    if (!function_exists('portal_asset_ver')) {
        require_once __DIR__ . '/../../includes/portal_assets.php';
    }
?>
<script src="<?= htmlspecialchars(portal_asset_ver('js/consentimiento_terceros.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

<?php
    if (!isset($pwaActivaHeader)) {
        require_once __DIR__ . '/../../includes/pwa_helper.php';
        $pwaActivaHeader = pwa_esta_activa($webConfig);
    }
?>

<?php
    if (empty($portalAssetsPrepared)) {
        require_once __DIR__ . '/../../includes/portal_assets.php';
        $pageScripts = portal_merge_scripts(
            portal_scripts_layout(!empty($_SESSION['usuario'])),
            isset($pageScripts) && is_array($pageScripts) ? $pageScripts : []
        );
    } elseif (!isset($pageScripts) || !is_array($pageScripts)) {
        $pageScripts = [];
    }
?>
<?php if (!empty($pageScripts)): ?>
    <?php foreach ($pageScripts as $script): ?>
        <script src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
<?php endif; ?>
<div id="cart-caracteristicas-modal" class="modal cart-caracteristicas-modal" style="display:none;" aria-modal="true" role="dialog" aria-labelledby="cart-char-modal-title">
    <div class="modal-content cart-caracteristicas-modal-content">
        <button type="button" id="cart-char-modal-close" class="cart-char-modal-close" aria-label="Cerrar">&times;</button>
        <h3 id="cart-char-modal-title" class="cart-char-modal-title">Producto</h3>
        <p class="cart-char-modal-intro">Este producto tiene opciones configurables. Elija las características y la cantidad antes de agregar al carrito.</p>
        <div id="cart-char-modal-body" class="cart-char-modal-body"></div>
        <div class="cart-char-modal-footer-actions">
            <div class="cart-char-modal-qty-row pedido">
                <label for="cart-char-modal-qty">Cantidad</label>
                <input type="number" min="1" value="1" id="cart-char-modal-qty" class="qty-input cart-char-modal-qty-input">
            </div>
            <button type="button" class="btn btn-danger" id="cart-char-modal-add">Agregar al carrito</button>
        </div>
    </div>
</div>
<div id="cart-modal" class="modal" style="display:none;">
    <div class="modal-content" style="text-align: center; max-width: 400px;">
        
        <div style="margin-bottom: 15px; display: flex; justify-content: center;">
            <img id="cart-modal-img" src="" alt="Producto" 
                 style="width: 120px; height: 120px; object-fit: cover; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
        </div>

        <p id="cart-modal-text" style="font-size: 1.1rem; color: var(--color-text-dark); margin-bottom: 20px;">
            Producto añadido al carrito
        </p>

        <div class="modal-actions" style="justify-content: center; gap: 10px;">
            <button class="btn btn-danger" id="go-to-cart-btn">Finalizar Pedido</button>
            <button class="btn" id="continue-shopping-btn">Seguir comprando</button>
        </div>
    </div>
</div>

<div id="modal-seguimiento-pedido" class="modal seguimiento-pedido-modal" style="display:none;" aria-modal="true" role="dialog" aria-labelledby="modal-seguimiento-title">
  <div class="modal-content seguimiento-pedido-modal-content">
    <button type="button" id="modal-seguimiento-close" class="close-modal seguimiento-modal-close" aria-label="Cerrar">&times;</button>
    <h3 id="modal-seguimiento-title" class="seguimiento-modal-title"><i class="fa-solid fa-motorcycle"></i> Sigue tu pedido</h3>

    <div id="seguimiento-vista-invitado" class="seguimiento-vista" hidden>
      <p class="seguimiento-modal-intro">Ingresa el número de pedido y el código de verificación de 6 caracteres.</p>
      <form id="form-seguimiento-buscar" class="seguimiento-buscar-form" autocomplete="off">
        <label for="seguimiento-id-pedido">N° de pedido</label>
        <input type="number" id="seguimiento-id-pedido" name="id_pedido" min="1" required placeholder="Ej. 125">

        <label for="seguimiento-codigo">Código de verificación</label>
        <input type="text" id="seguimiento-codigo" name="codigo" maxlength="6" minlength="6" required placeholder="Ej. E5D8TG" autocapitalize="characters" spellcheck="false" pattern="[A-Za-z0-9]{6}">

        <p id="seguimiento-buscar-error" class="seguimiento-error" role="alert" hidden></p>

        <button type="submit" class="btn btn-danger seguimiento-btn-submit">Buscar pedido</button>
      </form>
    </div>

    <div id="seguimiento-vista-logueado" class="seguimiento-vista" hidden>
      <p class="seguimiento-modal-intro">Tus pedidos en tránsito:</p>
      <div id="seguimiento-lista-loading" class="seguimiento-loading" hidden>
        <i class="fas fa-spinner fa-spin"></i> Cargando...
      </div>
      <div id="seguimiento-lista-vacia" class="seguimiento-vacio" hidden>No tienes pedidos en tránsito en este momento.</div>
      <ul id="seguimiento-lista-pedidos" class="seguimiento-lista-pedidos"></ul>
    </div>
  </div>
</div>
</body>
</html>