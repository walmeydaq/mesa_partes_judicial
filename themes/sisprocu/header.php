<?php include __DIR__ . '/../../head.php'; ?>
<?php
    require_once __DIR__ . '/../../includes/usuario_avatar_helper.php';
    require_once __DIR__ . '/../../includes/usuario_rol_helper.php';

    if (!isset($currentPage)) {
        $currentPage = '';
    }

    if (!isset($headerSinMenu)) {
        $headerSinMenu = false;
    }

    /* config_load define $menuItems en ámbito global. Si el header se incluye
       desde una función (p. ej. la página 404), esa variable no está en el ámbito
       local y el menú caía al listado fijo. */
    if (!isset($menuItems) && isset($GLOBALS['menuItems']) && is_array($GLOBALS['menuItems'])) {
        $menuItems = $GLOBALS['menuItems'];
    }
    
    $usuario = $_SESSION['usuario'] ?? null;
    
    $usuarioNombre = $usuario['nombres'] ?? 'Invitado';
    $nombresRaw = trim((string) ($usuario['nombres'] ?? ''));
    $usuarioPrimerNombre = $nombresRaw !== '' ? explode(' ', $nombresRaw)[0] : 'Invitado';
    $usuarioRol = '';
    $drawerEmailVerificado = false;
    $drawerEsMiembroComunidad = false;
    if (!empty($usuario)) {
        $pdoHeader = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
        $usuarioRol = usuario_rol_etiqueta((string) ($usuario['rol'] ?? ''), $pdoHeader);
        $idUsuarioHeader = (int) ($usuario['id'] ?? 0);
        if ($pdoHeader instanceof PDO && $idUsuarioHeader > 0) {
            require_once __DIR__ . '/../../includes/usuario_email_verificacion_helper.php';
            if (array_key_exists('email_verificado', $usuario)) {
                $drawerEmailVerificado = usuario_email_esta_verificado($usuario);
            } else {
                try {
                    $stVerif = $pdoHeader->prepare('SELECT email_verificado FROM usuario WHERE id_usuario = ? LIMIT 1');
                    $stVerif->execute([$idUsuarioHeader]);
                    $flagVerif = (int) ($stVerif->fetchColumn() ?: 0);
                    $drawerEmailVerificado = $flagVerif === 1;
                    $_SESSION['usuario']['email_verificado'] = $drawerEmailVerificado ? 1 : 0;
                } catch (Throwable $e) {
                    $drawerEmailVerificado = false;
                }
            }
            require_once __DIR__ . '/../../includes/comunidad_helper.php';
            $comuEstadoHeader = comunidad_estado_usuario($pdoHeader, $idUsuarioHeader);
            $comuMemEstadoHeader = (string) ($comuEstadoHeader['estado'] ?? 'ninguna');
            /* Igual que en /cuenta/comunidad: unido = pendiente o membresía vigente. */
            $drawerEsMiembroComunidad = !empty($comuEstadoHeader['tiene']) && (
                $comuMemEstadoHeader === 'pendiente' || !empty($comuEstadoHeader['activo'])
            );
        }
    }
    $usuarioInicial = usuario_avatar_inicial($usuario['nombres'] ?? null);
    
    $normalizeAssetUrl = static function (string $url): string {
        $url = trim($url);
        if ($url === '' || preg_match('/^https?:\/\//i', $url)) {
            return $url;
        }
        return '/' . ltrim($url, '/');
    };

    $usuarioTieneFoto = !empty($usuario) && usuario_tiene_foto_avatar($usuario['url_imagen'] ?? null);
    $usuarioFotoSrc = $usuarioTieneFoto
        ? $normalizeAssetUrl((string) $usuario['url_imagen'])
        : '';

    $normalizeInternalUrl = static function (string $url): string {
        return site_url($url);
    };

    $logoUrl = $normalizeAssetUrl((string) ($webConfig['url_logo'] ?? ''));

    require_once __DIR__ . '/../../includes/pwa_helper.php';
    $pwaActivaHeader = pwa_esta_activa($webConfig);
    $pwaSplashUrl = $pwaActivaHeader ? pwa_splash_public_url($webConfig) : null;

    require_once __DIR__ . '/../../includes/clima_chincha_helper.php';
    $climaChincha = clima_chincha_obtener();

    require_once __DIR__ . '/../../includes/config_redes_helper.php';
    $headerRedesSociales = config_redes_sociales_header($webConfig);

    /** Sección activa del panel de cuenta (para marcar ítem en el drawer móvil). */
    $drawerCuentaSection = '';
    if (isset($cuentaSection) && is_string($cuentaSection) && $cuentaSection !== '') {
        $drawerCuentaSection = $cuentaSection;
    } else {
        $scriptCuenta = strtolower(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));
        $drawerCuentaMap = [
            'mi_panel.php' => 'mi_panel',
            'panel_cuenta.php' => 'mi_panel',
            'dashboard_cuenta.php' => 'mi_panel',
            'mi_cuenta.php' => 'mi_cuenta',
            'mis_datos.php' => 'mi_cuenta',
            'dashboard.php' => 'mi_panel',
            'mis_pedidos.php' => 'mis_pedidos',
            'mi_monedero.php' => 'mi_monedero',
            'favoritos.php' => 'favoritos',
            'me_encantan.php' => 'me_encantan',
            'mis_sorteos.php' => 'mis_sorteos',
            'mis_celebraciones.php' => 'mis_celebraciones',
            'mis_eventos.php' => 'mis_eventos',
            'publicar_evento.php' => 'publicar_evento',
            'mis_alertas.php' => 'mis_alertas',
            'publicar_alerta.php' => 'publicar_alerta',
            'mis_empleos.php' => 'mis_empleos',
            'publicar_empleo.php' => 'publicar_empleo',
            'mis_publicaciones.php' => 'mis_publicaciones',
            'mi_directorio.php' => 'mi_directorio',
            'editar_directorio.php' => 'editar_directorio',
            'mis_catalogos.php' => 'mis_catalogos',
            'mi_catalogo.php' => 'mis_catalogos',
            'gestionar_catalogo.php' => 'gestionar_catalogo',
            'mi_guia.php' => 'mi_guia',
            'editar_guia.php' => 'editar_guia',
            'mis_comentarios.php' => 'mis_comentarios',
            'comentarios_afiliados.php' => 'comentarios_afiliados',
            'mis_devoluciones.php' => 'mis_devoluciones',
            'datos_facturacion.php' => 'datos_facturacion',
            'mis_direcciones.php' => 'mis_direcciones',
            'cambiar_password.php' => 'cambiar_password',
            'desactivar_cuenta.php' => 'desactivar_cuenta',
            'cuenta.php' => 'mi_panel',
        ];
        foreach ($drawerCuentaMap as $file => $section) {
            $cuentaDrawerSlug = str_replace('.php', '', $file);
            $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            if (str_ends_with($scriptCuenta, '/modules/cuenta/' . $file)
                || preg_match('#/cuenta/' . preg_quote($cuentaDrawerSlug, '#') . '($|[/?])#', $uri)
                || ($cuentaDrawerSlug === 'cuenta' && preg_match('#/cuenta/?($|[/?])#', $uri))) {
                $drawerCuentaSection = $section;
                break;
            }
        }
    }

    $drawerCuentaActive = static function (string $section) use ($drawerCuentaSection): string {
        if ($section === 'mis_eventos' && $drawerCuentaSection === 'publicar_evento') {
            return ' active';
        }
        if ($section === 'mis_alertas' && $drawerCuentaSection === 'publicar_alerta') {
            return ' active';
        }
        if ($section === 'mis_empleos' && $drawerCuentaSection === 'publicar_empleo') {
            return ' active';
        }
        if ($section === 'mi_directorio' && $drawerCuentaSection === 'editar_directorio') {
            return ' active';
        }
        if ($section === 'mis_catalogos' && in_array($drawerCuentaSection, ['gestionar_catalogo'], true)) {
            return ' active';
        }
        if ($section === 'mi_guia' && $drawerCuentaSection === 'editar_guia') {
            return ' active';
        }
        if ($section === 'mis_celebraciones' && in_array($drawerCuentaSection, ['mis_celebraciones'], true)) {
            return ' active';
        }
        return $drawerCuentaSection === $section ? ' active' : '';
    };

    $headerMuestraMonedero = false;
    if (!empty($usuario)) {
        if (!isset($cuentaMenus)) {
            require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';
            if (!isset($pdo)) {
                require_once __DIR__ . '/../../core/config_load.php';
            }
            $drawerRol = (string) ($usuario['rol'] ?? 'cliente');
            $cuentaMenus = cuenta_menus_filtrar_runtime(
                cuenta_menus_para_rol($pdo, $drawerRol)
            );
        }
        if (!function_exists('cuenta_menus_tiene_slug')) {
            require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';
        }
        $headerMuestraMonedero = cuenta_menus_tiene_slug($cuentaMenus ?? [], 'mi_monedero');
    }
?>

<?php
    require_once __DIR__ . '/../../includes/sistema_estado_helper.php';
    $modoSistemaActual = $webConfig['modo_sistema'] ?? 'produccion';
    $adminVistaPrevia = sistema_usuario_es_admin_sesion()
        && ($modoSistemaActual === 'mantenimiento' || sistema_lanzamiento_activo($webConfig));
?>
<body class="site-public<?php
    $pageBodyClass = '';
    if (!empty($bodyPageClass) && is_string($bodyPageClass)) {
        $pageBodyClass = ' ' . trim($bodyPageClass);
    } elseif (($currentPage ?? '') === 'inicio') {
        $pageBodyClass = ' page-inicio';
    } elseif (($currentPage ?? '') === 'directorio') {
        $pageBodyClass = ' page-directorio';
    } elseif (($currentPage ?? '') === 'guia_turistica') {
        $pageBodyClass = ' page-guia';
    } elseif (($currentPage ?? '') === 'alertas_ciudadanas') {
        $pageBodyClass = ' page-alertas';
    } elseif (($currentPage ?? '') === 'eventos_locales') {
        $pageBodyClass = ' page-eventos';
    } elseif (($currentPage ?? '') === 'festividades') {
        $pageBodyClass = ' page-festividades';
    } elseif (($currentPage ?? '') === 'afiliado') {
        $pageBodyClass = ' page-afiliado';
    } elseif (($currentPage ?? '') === 'noticias') {
        $pageBodyClass = ' page-noticias';
    } elseif (($currentPage ?? '') === 'sorteos') {
        $pageBodyClass = ' page-sorteos';
    } elseif (($currentPage ?? '') === 'clima_chincha') {
        $pageBodyClass = ' page-clima';
    } elseif (in_array(($currentPage ?? ''), ['login', 'registro', 'recuperar', 'completar_registro'], true)) {
        $pageBodyClass = ' page-auth';
    }
    echo $pageBodyClass;
    echo !empty($headerSinMenu) ? ' page-sin-menu-header' : '';
    echo !empty($usuario) ? ' is-logged-in' : ' is-guest';
?>">
  <?php if (!empty($pwaSplashUrl)): ?>
  <div
    id="pwa-splash-screen"
    class="pwa-splash-screen"
    aria-hidden="true"
    style="background-image:url('<?= htmlspecialchars($pwaSplashUrl, ENT_QUOTES, 'UTF-8') ?>');background-size:cover;background-position:center;background-color:#000;"
  >
    <img
      src="<?= htmlspecialchars($pwaSplashUrl, ENT_QUOTES, 'UTF-8') ?>"
      alt=""
      width="1080"
      height="1920"
      decoding="sync"
      fetchpriority="high"
    >
  </div>
  <script>
    (function () {
      var splash = document.getElementById('pwa-splash-screen');
      if (!splash) return;

      try {
        if (sessionStorage.getItem('pwa_splash_shown_v1') === '1') {
          splash.parentNode.removeChild(splash);
          document.documentElement.classList.remove('pwa-splash-active');
          return;
        }
      } catch (e) {
        splash.parentNode.removeChild(splash);
        return;
      }

      var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
      if (!standalone) {
        splash.parentNode.removeChild(splash);
        return;
      }

      document.documentElement.classList.add('pwa-splash-active');
      splash.classList.add('is-active');
      splash.setAttribute('aria-hidden', 'false');
    })();
  </script>
  <?php endif; ?>
  <?php if ($adminVistaPrevia): ?>
  <div class="admin-modo-preview" role="status" style="background:#b45309;color:#fff;text-align:center;padding:8px 12px;font-size:0.875rem;font-weight:600;z-index:9999;position:relative;">
    Vista de administrador: el sitio está en modo
    <?= $modoSistemaActual === 'mantenimiento' ? 'mantenimiento' : 'pre-lanzamiento' ?>.
    Los visitantes no ven las páginas normales.
  </div>
  <?php endif; ?>
  <header class="site-header<?= !empty($headerSinMenu) ? ' site-header--sin-menu' : '' ?>">
    <div class="top-bar">

      <div class="top-left">
        <button id="btn-menu" class="hamburger"
                aria-label="Abrir menú"
                aria-expanded="false"
                aria-controls="mobile-drawer">
          <span></span>
          <span></span>
          <span></span>
        </button>

        <a href="<?= site_url() ?>" class="logo-link">
          <img src="<?= htmlspecialchars($logoUrl) ?>" 
              alt="<?= htmlspecialchars($webConfig['titulo_web']) ?>" 
              class="logo-img"<?= ($currentPage ?? '') === 'inicio' ? ' fetchpriority="high" decoding="async"' : '' ?>>
        </a>

        <?php
          if (!function_exists('seo_base_url')) {
              require_once __DIR__ . '/../../includes/seo_helper.php';
          }
          $headerSiteQrUrl = seo_base_url(is_array($webConfig ?? null) ? $webConfig : null);
          if ($headerSiteQrUrl === '') {
              $headerSiteQrUrl = site_url();
          }
          $headerSiteQrUrl = rtrim($headerSiteQrUrl, '/') . '/';
          $headerSiteQrNombre = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
        ?>
        <div class="header-site-tools">
          <a href="<?= site_url('mapa_sitio') ?>"
             class="header-site-map-link<?= ($currentPage ?? '') === 'mapa_sitio' ? ' is-active' : '' ?>"
             aria-label="Mapa del sitio"
             title="Mapa del sitio">
            <i class="fas fa-sitemap" aria-hidden="true"></i>
          </a>
          <button type="button"
                  class="header-site-map-link header-site-qr-btn"
                  data-site-qr
                  data-url="<?= htmlspecialchars($headerSiteQrUrl, ENT_QUOTES, 'UTF-8') ?>"
                  data-nombre="<?= htmlspecialchars($headerSiteQrNombre, ENT_QUOTES, 'UTF-8') ?>"
                  aria-label="Código QR del sitio"
                  title="Código QR del sitio">
            <i class="fas fa-qrcode" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <?php if (is_array($climaChincha)):
        $climaPaginaActual = ($currentPage ?? '') === 'clima_chincha';
        $climaUrl = clima_chincha_public_url();
      ?>
      <div class="header-weather" role="region" aria-label="Clima en <?= htmlspecialchars((string) ($climaChincha['lugar'] ?? 'Lima, Lima, Lima'), ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($climaPaginaActual): ?>
        <div class="header-weather__climate">
        <?php else: ?>
        <a href="<?= htmlspecialchars($climaUrl, ENT_QUOTES, 'UTF-8') ?>" class="header-weather__climate header-weather__climate--link" title="Ver clima en detalle">
        <?php endif; ?>
          <span class="header-weather__flag" role="img" aria-label="Bandera de Perú">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 9 6" width="18" height="12" aria-hidden="true" focusable="false">
              <rect width="3" height="6" x="0" fill="#D91023"/>
              <rect width="3" height="6" x="3" fill="#FFFFFF"/>
              <rect width="3" height="6" x="6" fill="#D91023"/>
            </svg>
          </span>
          <i class="fa-solid <?= htmlspecialchars((string) $climaChincha['icon'], ENT_QUOTES, 'UTF-8') ?> header-weather__icon" aria-hidden="true"></i>
          <span class="header-weather__temp"><?= (int) $climaChincha['temp'] ?>°C</span>
          <span class="header-weather__label">Clima para Lima</span>
          <span class="header-weather__desc"><?= htmlspecialchars((string) $climaChincha['descripcion'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php if ($climaPaginaActual): ?>
        </div>
        <?php else: ?>
        </a>
        <?php endif; ?>
        <time class="header-weather__date" datetime="<?= htmlspecialchars((string) $climaChincha['fecha_iso'], ENT_QUOTES, 'UTF-8') ?>">
          <?= htmlspecialchars((string) $climaChincha['fecha_texto'], ENT_QUOTES, 'UTF-8') ?>
        </time>
      </div>
      <?php endif; ?>

      <div class="header-top-trailing">
        <?php if ($headerRedesSociales !== []): ?>
        <nav class="header-top-social" aria-label="Redes sociales">
          <?php foreach ($headerRedesSociales as $redSocial): ?>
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
        <?php endif; ?>

        <div class="top-right top-right--minimal">
          <?php if (!empty($usuario)): ?>
            <div class="header-logged-bar">
              <?php if ($headerMuestraMonedero): ?>
              <a href="<?= site_url_cuenta('mi_monedero') ?>"
                 class="header-credito-badge"
                 aria-label="Mi monedero"
                 title="Mi monedero">
                <i class="fas fa-wallet" aria-hidden="true"></i>
                <span class="header-credito-badge__text">
                  <span class="header-credito-badge__label">Monedero:</span>
                  <b data-credito-saldo class="header-credito-saldo">S/ 0.00</b>
                </span>
              </a>
              <?php endif; ?>
              <div class="header-user-menu">
                <button type="button"
                        class="header-user-profile"
                        id="header-user-menu-btn"
                        aria-label="Menú de usuario"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-controls="header-user-dropdown"
                        title="Menú de usuario">
                  <span class="header-user-greeting">
                    ¡Hola, <?= htmlspecialchars($usuarioPrimerNombre, ENT_QUOTES, 'UTF-8') ?>!
                    <?php if ($drawerEmailVerificado): ?>
                    <span class="header-user-badge header-user-badge--verificado" title="Cuenta verificada">
                      <i class="fas fa-check-circle" aria-hidden="true"></i>
                      <span class="visually-hidden">Cuenta verificada</span>
                    </span>
                    <?php endif; ?>
                    <?php if ($drawerEsMiembroComunidad): ?>
                    <span class="header-user-badge header-user-badge--comunidad" title="Miembro de la Comunidad">
                      <i class="fas fa-shield-halved" aria-hidden="true"></i>
                      <span class="visually-hidden">Miembro de la Comunidad</span>
                    </span>
                    <?php endif; ?>
                  </span>
                  <span class="header-user-avatar<?= $usuarioTieneFoto ? ' header-user-avatar--photo' : '' ?>"
                        data-fallback-letter="<?= htmlspecialchars($usuarioInicial, ENT_QUOTES, 'UTF-8') ?>"
                        data-avatar-initial="<?= htmlspecialchars($usuarioInicial, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($usuarioTieneFoto): ?>
                      <img src="<?= htmlspecialchars($usuarioFotoSrc) ?>"
                           alt=""
                           class="header-user-avatar-img"
                           decoding="async"
                           loading="lazy"
                           onerror="var p=this.parentNode;p.classList.remove('header-user-avatar--photo');this.remove();p.textContent=p.dataset.fallbackLetter||'?';">
                    <?php else: ?>
                      <?= htmlspecialchars($usuarioInicial, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                  </span>
                </button>
                <div class="header-user-dropdown"
                     id="header-user-dropdown"
                     role="menu"
                     aria-labelledby="header-user-menu-btn"
                     hidden>
                  <a role="menuitem" href="<?= site_url_cuenta('mi_panel') ?>" class="header-user-dropdown__item">
                    <i class="fas fa-border-all" aria-hidden="true"></i>
                    <span>Mi Panel</span>
                  </a>
                  <a role="menuitem" href="<?= site_url_cuenta('mi_cuenta') ?>" class="header-user-dropdown__item">
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <span>Mi Cuenta</span>
                  </a>
                  <button type="button"
                          role="menuitem"
                          id="header-logout"
                          class="header-user-dropdown__item header-user-dropdown__item--danger">
                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                    <span>Cerrar Sesión</span>
                  </button>
                </div>
              </div>
            </div>
          <?php else: ?>
            <a href="<?= site_url('login') ?>" class="header-action-link header-action-link--ingresar" aria-label="Ingresar" title="Ingresar">
              <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
              <span>Ingresar</span>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if (empty($headerSinMenu)): ?>
    <nav>
      <ul>
        <?php if (!empty($menuItems)): ?>
            <?php foreach ($menuItems as $item): ?>
                <?php 
                    $activeClass = ($currentPage === $item['seccion']) ? 'active' : '';
                ?>
                <li>
                    <a href="<?= htmlspecialchars($normalizeInternalUrl((string)$item['url'])) ?>" class="<?= $activeClass ?>">
                        <?= htmlspecialchars($item['nombre']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        <?php else: ?>
            <li><a href="<?= site_url() ?>" class="<?= $currentPage==='inicio'?'active':'' ?>">Inicio</a></li>
            <li><a href="<?= site_url('directorio') ?>" class="<?= $currentPage==='directorio'?'active':'' ?>">Directorio</a></li>
            <li><a href="<?= site_url('red_social') ?>" class="<?= $currentPage==='red_social'?'active':'' ?>">Red Social</a></li>
            <li><a href="<?= site_url('afiliate') ?>" class="<?= $currentPage==='suscribe'?'active':'' ?>">Afíliate</a></li>
            <li><a href="<?= site_url('guia_turistica') ?>" class="<?= $currentPage==='guia'?'active':'' ?>">Guía Turística</a></li>
            <li><a href="<?= site_url('eventos') ?>" class="<?= $currentPage==='eventos'?'active':'' ?>">Eventos</a></li>
            <li><a href="<?= site_url('festividades') ?>" class="<?= $currentPage==='festividades'?'active':'' ?>">Festividades</a></li>
            <li><a href="<?= site_url('empleos') ?>" class="<?= $currentPage==='empleos'?'active':'' ?>">Empleos</a></li>
            <li><a href="<?= site_url('contacto') ?>" class="<?= $currentPage==='contacto'?'active':'' ?>">Contáctanos</a></li>
        <?php endif; ?>
      </ul>
    </nav>
    <?php endif; ?>
  </header>

  <div id="drawer-overlay" class="drawer-overlay"></div>

  <aside id="mobile-drawer" class="mobile-drawer" aria-hidden="true">
    <div class="drawer-header">
      <span class="drawer-title">Menú</span>
      <button id="btn-close-drawer" class="drawer-close" aria-label="Cerrar menú">×</button>
    </div>

    <div class="drawer-profile">
      <?php if (!empty($usuario)): ?>
          <div class="drawer-profile-info">
              <div class="drawer-avatar-wrap" data-avatar-initial="<?= htmlspecialchars($usuarioInicial, ENT_QUOTES, 'UTF-8') ?>">
              <div class="drawer-avatar-circle<?= $usuarioTieneFoto ? ' drawer-avatar-wrap--photo' : ' drawer-avatar-wrap--initial' ?>">
              <?php if ($usuarioTieneFoto): ?>
              <img src="<?= htmlspecialchars($usuarioFotoSrc) ?>"
                  alt="Perfil"
                  class="drawer-avatar"
                  id="drawer-avatar-img"
                  onerror="this.classList.add('drawer-avatar--hidden');var w=this.closest('.drawer-avatar-circle');if(w){w.classList.remove('drawer-avatar-wrap--photo');w.classList.add('drawer-avatar-wrap--initial');}var s=this.nextElementSibling;if(s){s.hidden=false;s.removeAttribute('aria-hidden');}">
              <span class="drawer-avatar drawer-avatar--initial" hidden aria-hidden="true"><?= htmlspecialchars($usuarioInicial, ENT_QUOTES, 'UTF-8') ?></span>
              <?php else: ?>
              <span class="drawer-avatar drawer-avatar--initial" id="drawer-avatar-initial"><?= htmlspecialchars($usuarioInicial, ENT_QUOTES, 'UTF-8') ?></span>
              <?php endif; ?>
              </div>
              <button type="button"
                      class="drawer-avatar-photo-btn"
                      id="drawer-avatar-photo-btn"
                      title="Cambiar foto de perfil"
                      aria-label="Cambiar foto de perfil">
                <i class="fas fa-camera" aria-hidden="true"></i>
              </button>
              </div>
              
              <div class="drawer-user-details">
                  <span class="drawer-username">
                    <?= htmlspecialchars($usuarioNombre) ?>
                    <?php if ($drawerEmailVerificado): ?>
                    <span class="drawer-user-badge drawer-user-badge--verificado" title="Cuenta verificada">
                      <i class="fas fa-check-circle" aria-hidden="true"></i>
                      <span class="visually-hidden">Cuenta verificada</span>
                    </span>
                    <?php endif; ?>
                    <?php if ($drawerEsMiembroComunidad): ?>
                    <span class="drawer-user-badge drawer-user-badge--comunidad" title="Miembro de la Comunidad">
                      <i class="fas fa-shield-halved" aria-hidden="true"></i>
                      <span class="visually-hidden">Miembro de la Comunidad</span>
                    </span>
                    <?php endif; ?>
                  </span>
                  <?php if ($drawerEsMiembroComunidad): ?>
                  <span class="drawer-comunidad-label">Miembro de la Comunidad</span>
                  <?php endif; ?>
                  <span class="drawer-role"><?= htmlspecialchars($usuarioRol) ?></span>
              </div>
          </div>
          <?php if ($headerMuestraMonedero): ?>
          <a href="<?= site_url_cuenta('mi_monedero') ?>" class="drawer-monedero-badge" aria-label="Mi monedero" title="Mi monedero">
            <i class="fa-solid fa-coins" aria-hidden="true"></i>
            <span>Monedero: <b data-credito-saldo class="drawer-monedero-saldo">S/ 0.00</b></span>
          </a>
          <?php endif; ?>
          <p id="drawer-photo-msg" class="drawer-photo-msg" hidden role="status"></p>
          <input type="file" id="panel-foto-file" class="visually-hidden" accept="image/jpeg,image/png,image/webp,image/gif" tabindex="-1" aria-hidden="true">
          <input type="hidden" id="panel-foto-csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
      <?php else: ?>
          <div class="drawer-profile-guest">
              <p>Bienvenido al sitio digital de Chincha</p>
              <div style="display:flex; gap:10px; justify-content:center;">
                  <a href="<?= site_url('login') ?>" class="drawer-btn primary" style="flex:1;">Ingresar</a>
                  <a href="<?= site_url('registro') ?>" class="drawer-btn" style="border:1px solid var(--color-primary); color:var(--color-primary); flex:1;">Registrarse</a>
              </div>
          </div>
      <?php endif; ?>
    </div>

    <ul class="drawer-menu">
      <?php if (!empty($usuario)): ?>
          <?php
            $cuentaNavVariant = 'drawer';
            $cuentaNavIncludeLogout = false;
            $cuentaSection = $drawerCuentaSection;
            include __DIR__ . '/partials/cuenta_nav.php';
            unset($cuentaNavVariant, $cuentaNavIncludeLogout);
          ?>
      <?php endif; ?>
      <?php if (!empty($menuItems)): ?>
          <?php foreach ($menuItems as $item): ?>
              <?php $drawerMenuActive = ($currentPage === ($item['seccion'] ?? '')) ? ' active' : ''; ?>
              <li>
                  <a href="<?= htmlspecialchars($normalizeInternalUrl((string)$item['url'])) ?>" class="<?= trim($drawerMenuActive) ?>">
                      <i class="fas fa-angle-right" style="width:20px; text-align:center;"></i>
                      <?= htmlspecialchars($item['nombre']) ?>
                  </a>
              </li>
          <?php endforeach; ?>
      <?php else: ?>
          <li><a href="<?= site_url() ?>" class="<?= $currentPage === 'inicio' ? 'active' : '' ?>"><i class="fas fa-home"></i> Inicio</a></li>
          <li><a href="<?= site_url('catalogo') ?>" class="<?= $currentPage === 'catalogo' ? 'active' : '' ?>"><i class="fas fa-store"></i> Catálogo</a></li>
          <li><a href="<?= site_url('sorteos') ?>" class="<?= $currentPage === 'sorteos' ? 'active' : '' ?>"><i class="fas fa-users"></i> Sorteos</a></li>
          <li><a href="<?= site_url('carrito') ?>" class="<?= $currentPage === 'carrito' ? 'active' : '' ?>"><i class="fas fa-shopping-cart"></i> Carrito</a></li>
          <li><a href="<?= site_url('contacto') ?>" class="<?= $currentPage === 'contacto' ? 'active' : '' ?>"><i class="fas fa-envelope"></i> Contáctanos</a></li>
      <?php endif; ?>
      
      <?php if (!empty($usuario)): ?>
          <li class="drawer-separator"></li>
          <li>
            <button type="button" id="drawer-logout" class="drawer-logout-btn">
              <i class="fas fa-sign-out-alt"></i> Cerrar sesión
            </button>
          </li>
      <?php endif; ?>
    </ul>
  </aside>

  <!-- Barra inferior tipo app (solo celular) -->
  <?php if (empty($headerSinMenu)): ?>
  <nav class="mobile-app-bar" aria-label="Accesos rápidos">
    <a href="<?= site_url() ?>" class="mobile-app-bar-item<?= ($currentPage === 'inicio') ? ' is-active' : '' ?>" aria-label="Inicio" title="Inicio">
      <i class="fa-solid fa-house" aria-hidden="true"></i>
      <span>Inicio</span>
    </a>
    <?php if (empty($usuario)): ?>
    <a href="<?= site_url('login') ?>" class="mobile-app-bar-item" aria-label="Ingresar" title="Ingresar">
      <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
      <span>Ingresar</span>
    </a>
    <?php endif; ?>
    <a href="<?= site_url('directorio') ?>" class="mobile-app-bar-item<?= ($currentPage === 'directorio') ? ' is-active' : '' ?>" aria-label="Directorio" title="Directorio">
      <i class="fa-solid fa-store" aria-hidden="true"></i>
      <span>Directorio</span>
    </a>
    <a href="<?= site_url('marketplace') ?>" class="mobile-app-bar-item<?= ($currentPage === 'marketplace') ? ' is-active' : '' ?>" aria-label="Marketplace" title="Marketplace">
      <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
      <span>Marketplace</span>
    </a>
    <a href="<?= site_url('red_social') ?>" class="mobile-app-bar-item<?= ($currentPage === 'red_social') ? ' is-active' : '' ?>" aria-label="Red Social" title="Red Social">
      <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
      <span>Red Social</span>
    </a>
    <?php if (!empty($usuario)): ?>
    <a href="<?= site_url_cuenta('mi_panel') ?>" class="mobile-app-bar-item" aria-label="Mi cuenta" title="Mi cuenta">
      <i class="fa-solid fa-user" aria-hidden="true"></i>
      <span>Mi cuenta</span>
    </a>
    <?php endif; ?>
  </nav>
  <?php endif; ?>

