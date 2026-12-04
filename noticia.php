<?php
declare(strict_types=1);
$currentPage = 'noticias';
require_once 'core/config_load.php';
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/includes/seo_helper.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$noticiaRow = $slug !== '' ? noticia_por_slug($pdo, $slug) : null;

if (!$noticiaRow) {
    http_response_code(404);
    $seoMetaTitle = 'Noticia no encontrada | ' . ($webConfig['titulo_web'] ?? '');
    $pageStyles = [
        'themes/' . THEME_NAME . '/styles/noticias.css',
    ];
    include 'themes/' . THEME_NAME . '/header.php';
    echo '<main class="noticias-page"><div class="noticias-page__panel noticias-panel"><div class="noticias-page__inner"><div class="noticias-detail noticias-detail--missing"><h1>Noticia no encontrada</h1><p><a href="' . htmlspecialchars(site_url('noticias'), ENT_QUOTES, 'UTF-8') . '">Volver a noticias</a></p></div></div></div></main>';
    include 'themes/' . THEME_NAME . '/footer.php';
    exit;
}

$idUsuario = directorio_publicacion_usuario_id();
$idPublicacion = (int) ($noticiaRow['id_publicacion'] ?? 0);
if ($idUsuario > 0 && $idPublicacion > 0) {
    $noticiaRow['usuario_dio_like'] = directorio_publicacion_usuario_dio_like($pdo, $idPublicacion, $idUsuario);
}
$noticia = directorio_publicacion_formatear_feed($noticiaRow, $idUsuario);
$titulo = (string) ($noticia['titulo'] ?? 'Noticia');
$seoMetaTitle = $titulo . ' | ' . ($webConfig['titulo_web'] ?? 'Chincha');
$excerpt = mb_substr(trim(preg_replace('/\s+/', ' ', (string) ($noticia['contenido'] ?? '')) ?: ''), 0, 160);
$seoMetaDescription = $excerpt !== '' ? $excerpt : ('Noticia: ' . $titulo);
$linkCanonical = site_url('noticias/' . rawurlencode((string) ($noticia['slug'] ?? $slug)));

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$seoMetaImage = (string) ($noticia['imagen'] ?? '');
$seoMetaImageAlt = $titulo;
$metaOgType = 'article';
$seoJsonLd = seo_json_ld_encode([
    seo_schema_article($noticia, $baseUrl),
    seo_schema_breadcrumb([
        ['name' => 'Inicio', 'url' => $baseUrl],
        ['name' => 'Noticias', 'url' => site_url('noticias')],
        ['name' => $titulo, 'url' => $linkCanonical],
    ], $baseUrl),
]);

$pageStyles = [
    'themes/' . THEME_NAME . '/styles/noticias.css',
    'themes/' . THEME_NAME . '/styles/publicaciones-feed.css',
];

$fechaRaw = (string) ($noticia['fecha_publicacion'] ?? '');
$fechaTxt = $fechaRaw !== '' ? date('d/m/Y H:i', strtotime($fechaRaw)) : '';
$visitas = (int) ($noticia['visitas'] ?? 0);
$liked = !empty($noticia['usuario_dio_like']);
$likes = (int) ($noticia['likes'] ?? 0);
$comentarios = (int) ($noticia['comentarios'] ?? 0);
$compartidos = (int) ($noticia['compartidos'] ?? 0);
$shareUrl = (string) ($noticia['share_url'] ?? $linkCanonical);

require_once __DIR__ . '/includes/portal_assets.php';
$pageScripts = [
    portal_asset_ver('js/noticia_detalle.js'),
];
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <a href="<?= htmlspecialchars(site_url('noticias'), ENT_QUOTES, 'UTF-8') ?>">Noticias</a>
    <span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></span>
  </div>
</nav>

<main class="noticias-page noticias-page--detalle">
  <div class="noticias-page__panel noticias-panel">
    <div class="noticias-page__inner">
      <article
        class="noticias-detail<?= !empty($noticia['imagen']) ? ' noticias-detail--con-foto' : '' ?>"
        id="noticia-detail"
        data-id="<?= $idPublicacion ?>"
        data-likes="<?= $likes ?>"
        data-comentarios="<?= $comentarios ?>"
        data-compartidos="<?= $compartidos ?>"
        data-share-url="<?= htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8') ?>"
      >
        <div class="noticias-detail__grid">
          <div class="noticias-detail__content">
            <div class="noticias-detail__block">
              <div class="noticias-detail__head-row">
                <div class="noticias-detail__head-main">
                  <?php if (!empty($noticia['categoria_nombre'])): ?>
                    <p class="noticias-detail__cat"><?= htmlspecialchars((string) $noticia['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                  <?php endif; ?>
                </div>
                <?php if (!empty($webConfig['pub_reportes_activo'])): ?>
                <div class="noticias-card__more">
                  <button type="button" class="noticias-card__more-btn" data-action="more" aria-label="Más opciones" aria-haspopup="menu" aria-expanded="false">
                    <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                  </button>
                  <div class="noticias-card__more-menu" role="menu" hidden>
                    <button type="button" class="noticias-card__more-item" role="menuitem" data-action="report">
                      <i class="fa-regular fa-flag" aria-hidden="true"></i> Reportar
                    </button>
                  </div>
                </div>
                <?php endif; ?>
              </div>
              <h1 class="noticias-detail__title"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
              <p class="noticias-detail__meta">
                <?php if (!empty($noticia['autor_display'])): ?>
                  <span><?= htmlspecialchars((string) $noticia['autor_display'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <?php if ($fechaTxt !== ''): ?>
                  <time datetime="<?= htmlspecialchars($fechaRaw, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fechaTxt, ENT_QUOTES, 'UTF-8') ?></time>
                <?php endif; ?>
                <span class="noticias-detail__views">
                  <i class="fa-regular fa-eye" aria-hidden="true"></i>
                  <span id="noticia-detail-views"><?= htmlspecialchars(directorio_format_visitas_label($visitas), ENT_QUOTES, 'UTF-8') ?></span>
                </span>
              </p>
              <div class="noticias-detail__body">
                <?= nl2br(htmlspecialchars((string) ($noticia['contenido'] ?? ''), ENT_QUOTES, 'UTF-8')) ?>
              </div>
              <div class="noticias-card__stats noticias-detail__stats">
                <span data-stat="likes"><?= $likes > 0 ? htmlspecialchars($likes . ' Me gusta', ENT_QUOTES, 'UTF-8') : '' ?></span>
                <span data-stat="comentarios"><?= $comentarios > 0 ? htmlspecialchars($comentarios . ' comentarios', ENT_QUOTES, 'UTF-8') : '' ?></span>
              </div>
              <div class="noticias-card__actions noticias-detail__actions" role="group" aria-label="Acciones">
                <button type="button" class="noticias-card__action<?= $liked ? ' is-liked' : '' ?>" data-action="like" aria-pressed="<?= $liked ? 'true' : 'false' ?>">
                  <i class="<?= $liked ? 'fa-solid' : 'fa-regular' ?> fa-thumbs-up" aria-hidden="true"></i> Me gusta
                </button>
                <button type="button" class="noticias-card__action" data-action="comment">
                  <i class="fa-regular fa-comment" aria-hidden="true"></i> Comentar
                </button>
                <button type="button" class="noticias-card__action" data-action="share">
                  <i class="fa-solid fa-share" aria-hidden="true"></i> Compartir
                </button>
              </div>
              <div class="noticias-card__comments noticias-detail__comments" id="noticia-comments" hidden>
                <div class="noticias-card__comments-list"></div>
                <?php if (isset($_SESSION['usuario'])): ?>
                  <form class="noticias-card__comment-form">
                    <input type="text" maxlength="500" placeholder="Escribe un comentario..." aria-label="Comentario">
                    <button type="submit">Enviar</button>
                  </form>
                <?php else: ?>
                  <p class="noticias-card__comments-login"><a href="/login?redir=<?= rawurlencode($_SERVER['REQUEST_URI'] ?? '/noticias') ?>">Inicia sesión</a> para comentar.</p>
                <?php endif; ?>
              </div>
            </div>
            <p class="noticias-detail__back">
              <a href="<?= htmlspecialchars(site_url('noticias'), ENT_QUOTES, 'UTF-8') ?>">← Volver a noticias</a>
            </p>
          </div>
          <?php if (!empty($noticia['imagen'])): ?>
            <figure class="noticias-detail__media">
              <button type="button" class="noticias-detail__media-btn" data-noticia-lightbox aria-label="Ver imagen ampliada">
                <img src="<?= htmlspecialchars((string) $noticia['imagen'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
              </button>
            </figure>
          <?php endif; ?>
        </div>
      </article>
    </div>
  </div>
</main>

<script>
(function () {
  if (window.__noticiaLightboxInit) return;
  window.__noticiaLightboxInit = true;

  function closeBox() {
    var modal = document.getElementById('noticia-lightbox');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('noticias-lightbox-open');
    var img = modal.querySelector('.noticias-lightbox__img');
    if (img) {
      img.removeAttribute('src');
      img.alt = '';
    }
  }

  function ensureBox() {
    var modal = document.getElementById('noticia-lightbox');
    if (modal) return modal;
    if (!document.getElementById('noticia-lightbox-styles')) {
      var style = document.createElement('style');
      style.id = 'noticia-lightbox-styles';
      style.textContent = 'body.noticias-lightbox-open{overflow:hidden}.noticias-lightbox{position:fixed;inset:0;z-index:40000;display:flex;align-items:center;justify-content:center;padding:16px;box-sizing:border-box}.noticias-lightbox[hidden]{display:none!important}.noticias-lightbox__backdrop{position:absolute;inset:0;background:rgba(15,15,15,.82);cursor:pointer}.noticias-lightbox__box{position:relative;z-index:1;width:90vw;height:90vh;max-width:calc(100vw - 32px);max-height:calc(100vh - 32px);background:#111;border-radius:12px;overflow:hidden;display:flex;align-items:center;justify-content:center}.noticias-lightbox__stage{width:100%;height:100%;display:flex;align-items:center;justify-content:center}.noticias-lightbox__img{max-width:90vw;max-height:90vh;width:100%;height:100%;object-fit:contain;display:block}.noticias-lightbox__close{position:absolute;z-index:2;top:10px;right:10px;width:40px;height:40px;border:0;border-radius:50%;background:#fff;color:#1a1a1a;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,.2);font-size:1.25rem}';
      document.head.appendChild(style);
    }
    modal = document.createElement('div');
    modal.id = 'noticia-lightbox';
    modal.className = 'noticias-lightbox';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Imagen ampliada');
    modal.hidden = true;
    modal.innerHTML = '<div class="noticias-lightbox__backdrop" data-noticia-lightbox-close></div><div class="noticias-lightbox__box"><button type="button" class="noticias-lightbox__close" data-noticia-lightbox-close aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button><div class="noticias-lightbox__stage"><img class="noticias-lightbox__img" alt=""></div></div>';
    document.body.appendChild(modal);
    modal.querySelectorAll('[data-noticia-lightbox-close]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        closeBox();
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeBox();
    });
    return modal;
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('#noticia-lightbox')) return;
    var mediaImg = e.target.closest('.noticias-detail__media img');
    var mediaBtn = e.target.closest('[data-noticia-lightbox]');
    if (!mediaImg && !mediaBtn) return;
    var img = mediaImg || mediaBtn.querySelector('img');
    if (!img) return;
    var src = img.currentSrc || img.getAttribute('src') || '';
    if (!src) return;
    e.preventDefault();
    var modal = ensureBox();
    var big = modal.querySelector('.noticias-lightbox__img');
    big.src = src;
    big.alt = img.getAttribute('alt') || 'Imagen de la noticia';
    modal.hidden = false;
    document.body.classList.add('noticias-lightbox-open');
    var closeBtn = modal.querySelector('.noticias-lightbox__close');
    if (closeBtn) closeBtn.focus();
  });
})();
</script>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>
