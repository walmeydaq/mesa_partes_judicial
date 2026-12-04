<?php
declare(strict_types=1);

/**
 * Menú lateral / drawer del panel de cuenta.
 *
 * @var list<array<string, mixed>> $cuentaMenus
 * @var string $cuentaSection
 * @var string $cuentaNavVariant sidebar|drawer
 */

$cuentaMenus = $cuentaMenus ?? [];
$cuentaSection = is_string($cuentaSection ?? null) ? $cuentaSection : 'mi_panel';
$cuentaNavVariant = (string) ($cuentaNavVariant ?? 'sidebar');
if ($cuentaNavVariant !== 'drawer') {
    $cuentaNavVariant = 'sidebar';
}
$cuentaNavCsrf = (string) ($_SESSION['csrf_token'] ?? '');

if (!function_exists('cuenta_menus_menu_activo')) {
    require_once __DIR__ . '/../../../includes/cuenta_menus_helper.php';
}

$cuentaNavIcono = static function (?string $icono): string {
    $icono = trim((string) $icono);
    if (!preg_match('/^fa-[a-z0-9-]+$/', $icono)) {
        return 'fa-circle';
    }

    return $icono;
};

if ($cuentaNavVariant === 'drawer') {
    cuenta_menus_render_drawer($cuentaMenus, $cuentaSection, [
        'include_logout' => !empty($cuentaNavIncludeLogout),
    ]);
    return;
}
?>
<nav class="user-panel-nav user-panel-menu">
  <div class="user-panel-nav-group user-panel-nav-group--modules">
    <?php foreach ($cuentaMenus as $menu): ?>
      <?php
        $slug = (string) ($menu['slug'] ?? '');
        $active = cuenta_menus_menu_activo($slug, $cuentaSection) ? ' active' : '';
        $icono = $cuentaNavIcono($menu['icono'] ?? null);
      ?>
      <a class="menu-item<?= $active ?>" href="<?= site_url_cuenta($slug) ?>">
        <span class="menu-item__icon" aria-hidden="true"><i class="fas <?= htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') ?>"></i></span>
        <span class="menu-item__text"><?= htmlspecialchars((string) ($menu['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="user-panel-nav-group user-panel-nav-group--perfil">
    <p class="user-panel-nav-label">Perfil</p>
    <?php foreach (cuenta_menus_fijos_definicion() as $fijo): ?>
      <?php if (($fijo['grupo'] ?? '') !== 'perfil') {
          continue;
      } ?>
      <?php $slug = (string) $fijo['slug']; ?>
      <a class="menu-item<?= cuenta_menus_menu_activo($slug, $cuentaSection) ? ' active' : '' ?>" href="<?= site_url_cuenta($slug) ?>">
        <span class="menu-item__icon" aria-hidden="true"><i class="fas <?= htmlspecialchars((string) $fijo['icono'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
        <span class="menu-item__text"><?= htmlspecialchars((string) $fijo['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="user-panel-nav-group user-panel-nav-group--footer">
    <button type="button" class="menu-item danger" id="sidebar-logout" data-csrf="<?= htmlspecialchars($cuentaNavCsrf, ENT_QUOTES, 'UTF-8') ?>">
      <span class="menu-item__icon" aria-hidden="true"><i class="fas fa-sign-out-alt"></i></span>
      <span class="menu-item__text">Cerrar sesión</span>
    </button>
  </div>
</nav>
