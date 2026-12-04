<?php
declare(strict_types=1);

$currentPage = 'festividades';
require_once 'core/config_load.php';
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/includes/directorio_analytics_helper.php';
directorio_portal_visita_web($pdo);
require_once __DIR__ . '/includes/evento_local_helper.php';
require_once __DIR__ . '/includes/portal_assets.php';
require_once __DIR__ . '/includes/seo_helper.php';

date_default_timezone_set('America/Lima');

$year = (int) date('Y');
$month = (int) date('n');

$festItems = [];
try {
    $st = $pdo->query(
        "SELECT e.id_evento, e.titulo, e.slug, e.descripcion, e.url_imagen, e.fecha_inicio, e.fecha_fin,
                e.lugar, e.mes, e.dia, c.nombre AS categoria_nombre
         FROM evento_local e
         LEFT JOIN evento_local_categoria c ON c.id_categoria = e.id_categoria
         WHERE e.estado = 'publicado' AND e.es_festividad = 1
         ORDER BY e.mes ASC, e.dia ASC, e.titulo ASC"
    );
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        $item = evento_local_festividad_formatear_calendario($row, $year);
        if ((int) $item['mes'] >= 1 && (int) $item['dia'] >= 1) {
            $festItems[] = $item;
        }
    }
} catch (Throwable $e) {
    error_log('festividades: ' . $e->getMessage());
}

$seoMetaTitle = 'Festividades | ' . ($webConfig['titulo_web'] ?? '');
$seoMetaDescription = 'Calendario y listado de Festividades de Chincha: fechas que se celebran todos los años (Fiestas Patrias, Navidad, patronales y más).';
$linkCanonical = seo_canonical_listado(site_url('festividades'));

$pageStyles = [
    'themes/' . THEME_NAME . '/styles/directorio-cards.css',
    'themes/' . THEME_NAME . '/styles/directorio-results.css',
    'themes/' . THEME_NAME . '/styles/evento-local.css',
    'themes/' . THEME_NAME . '/styles/festividades.css',
];
$festJs = __DIR__ . '/js/festividades.js';
$pageScripts = [
    '/js/festividades.js?v=' . (is_file($festJs) ? filemtime($festJs) : time()),
];
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Festividades</span>
  </div>
</nav>

<main class="fest-page">
  <div class="fest-page__panel">
    <div class="fest-page__inner">
      <header class="fest-page__header">
        <div class="fest-page__intro">
          <h1 class="fest-page__title">Festividades</h1>
          <p class="fest-page__subtitle">Fechas de Chincha que se celebran todos los años.</p>
        </div>
        <a href="<?= htmlspecialchars(site_url('eventos'), ENT_QUOTES, 'UTF-8') ?>" class="fest-page__cta afiliado-btn-gold">
          <i class="fas fa-calendar-alt" aria-hidden="true"></i> Ver Eventos
        </a>
      </header>

      <div class="fest-layout">
        <section class="fest-cal" aria-label="Calendario de Festividades">
          <div class="fest-cal__toolbar">
            <div class="fest-cal__nav">
              <button type="button" class="fest-cal__nav-btn" id="fest-prev" aria-label="Mes anterior">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
              </button>
              <h2 class="fest-cal__month" id="fest-month-label"></h2>
              <button type="button" class="fest-cal__nav-btn" id="fest-next" aria-label="Mes siguiente">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
              </button>
            </div>
            <div class="fest-cal__actions">
              <button type="button" class="fest-cal__btn" id="fest-today">
                <i class="fas fa-star" aria-hidden="true"></i> Hoy
              </button>
              <button type="button" class="fest-cal__btn fest-cal__btn--ghost" id="fest-month-all" hidden>
                <i class="fas fa-list" aria-hidden="true"></i> Ver mes
              </button>
            </div>
          </div>
          <div class="fest-cal__weekdays" aria-hidden="true">
            <span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span><span>Dom</span>
          </div>
          <div class="fest-cal__grid" id="fest-cal-grid" role="grid" aria-labelledby="fest-month-label"></div>
        </section>

        <section class="fest-list" aria-label="Listado del mes">
          <h2 class="fest-list__title">
            <i class="fas fa-calendar-day" aria-hidden="true"></i>
            <span id="fest-list-title">Este mes</span>
          </h2>
          <div id="fest-list-items" class="fest-list__items"></div>
        </section>
      </div>
    </div>
  </div>
</main>

<script>
window.FESTIVIDADES_INIT = <?= json_encode([
    'year' => $year,
    'month' => $month,
    'items' => $festItems,
    'api' => '/models/festividades_listar.php',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>
