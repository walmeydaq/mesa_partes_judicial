<?php
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
/** @var array $producto */
/** @var bool $haySesion */
/** @var string $loginUrl */
/** @var string $registroUrl */
/** @var bool $mpPuedeValorar */
/** @var bool $mpEsVendedor */
/** @var bool $mpYaReportado */
/** @var array{promedio:float,total:int} $mpRating */
/** @var list<array<string,mixed>> $mpValoraciones */
/** @var array<string,mixed>|null $mpMiValoracion */
/** @var string $mpCsrf */
$imgs = is_array($producto['imagenes'] ?? null) ? $producto['imagenes'] : [];
$mpPuedeValorar = !empty($mpPuedeValorar);
$mpEsVendedor = !empty($mpEsVendedor);
$mpYaReportado = !empty($mpYaReportado);
$mpRating = is_array($mpRating ?? null) ? $mpRating : ['promedio' => 0.0, 'total' => 0];
$mpValoraciones = is_array($mpValoraciones ?? null) ? $mpValoraciones : [];
$mpMiValoracion = is_array($mpMiValoracion ?? null) ? $mpMiValoracion : null;
$mpCsrf = (string) ($mpCsrf ?? '');
$idProducto = (int) ($producto['id_producto'] ?? 0);
$idVendedor = (int) ($producto['id_usuario'] ?? 0);
$miPuntos = (int) ($mpMiValoracion['puntuacion'] ?? 0);
$mainImg = $imgs[0]['url_publica'] ?? '';
$vendedorNombre = trim((string) ($producto['vendedor_nombre'] ?? 'Miembro')) ?: 'Miembro';
$vendedorDesde = marketplace_vendedor_miembro_desde_label(
    isset($producto['vendedor_fecha_registro']) ? (string) $producto['vendedor_fecha_registro'] : null
);
$locParts = array_filter([
    trim((string) ($producto['distrito'] ?? '')),
    trim((string) ($producto['ubicacion'] ?? '')),
], static fn($v) => $v !== '');
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <a href="/marketplace">Marketplace</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current"><?= htmlspecialchars((string) $producto['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
  </div>
</nav>

<main class="mp-page mp-page--detail">
  <div class="mp-page__panel">
    <div class="mp-page__inner">
      <div class="mp-detail">
        <div class="mp-detail__gallery" id="mp-gallery" data-mp-gallery>
          <?php if ($mainImg !== ''): ?>
          <div class="mp-detail__main is-loading">
            <div class="mp-detail__loading" aria-hidden="true">
              <i class="fas fa-spinner fa-spin"></i>
              <span>Cargando foto…</span>
            </div>
            <img id="mp-gallery-main" src="<?= htmlspecialchars((string) $mainImg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $producto['titulo'], ENT_QUOTES, 'UTF-8') ?>" loading="eager">
            <div class="mp-detail__controls">
              <?php if (count($imgs) > 1): ?>
              <button type="button" class="mp-detail__nav mp-detail__nav--prev" data-mp-prev aria-label="Imagen anterior">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
              </button>
              <button type="button" class="mp-detail__nav mp-detail__nav--next" data-mp-next aria-label="Imagen siguiente">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
              </button>
              <?php endif; ?>
              <button type="button" class="mp-detail__zoom" data-mp-zoom aria-label="Ampliar imagen">
                <i class="fas fa-search-plus" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <?php if (count($imgs) > 0): ?>
          <div class="mp-detail__thumbs" role="list">
            <?php foreach ($imgs as $i => $im): ?>
            <button type="button"
                    class="mp-detail__thumb<?= $i === 0 ? ' is-active' : '' ?>"
                    data-mp-thumb
                    data-index="<?= $i ?>"
                    data-src="<?= htmlspecialchars((string) ($im['url_publica'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Ver imagen <?= $i + 1 ?>">
              <img src="<?= htmlspecialchars((string) ($im['url_publica'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
            </button>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="mp-lightbox" id="mp-lightbox" hidden>
            <div class="mp-lightbox__backdrop" data-mp-lightbox-close tabindex="-1"></div>
            <div class="mp-lightbox__box" role="dialog" aria-modal="true" aria-label="Imagen ampliada">
              <button type="button" class="mp-lightbox__close" data-mp-lightbox-close aria-label="Cerrar">
                <i class="fas fa-times" aria-hidden="true"></i>
              </button>
              <?php if (count($imgs) > 1): ?>
              <button type="button" class="mp-lightbox__nav mp-lightbox__nav--prev" data-mp-prev aria-label="Imagen anterior">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
              </button>
              <button type="button" class="mp-lightbox__nav mp-lightbox__nav--next" data-mp-next aria-label="Imagen siguiente">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
              </button>
              <?php endif; ?>
              <button type="button" class="mp-lightbox__zoom" data-mp-lightbox-zoom aria-pressed="false" aria-label="Acercar imagen">
                <i class="fas fa-search-plus" aria-hidden="true"></i>
              </button>
              <div class="mp-lightbox__stage" data-mp-lightbox-stage>
                <img id="mp-lightbox-img" src="<?= htmlspecialchars((string) $mainImg, ENT_QUOTES, 'UTF-8') ?>" alt="">
              </div>
            </div>
          </div>
          <?php else: ?>
          <div class="mp-detail__main mp-detail__main--empty">
            <i class="fas fa-image" aria-hidden="true"></i>
            <span>Sin imagen</span>
          </div>
          <?php endif; ?>
        </div>

        <div class="mp-detail__info">
          <div class="mp-detail__content">
            <div class="mp-detail__head">
              <div class="mp-detail__badges">
                <?php if (!empty($producto['categoria_nombre'])): ?>
                <span class="mp-badge"><?= htmlspecialchars((string) $producto['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <span class="mp-badge mp-badge--cond"><?= htmlspecialchars((string) $producto['condicion_label'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <?php if ($mpEsVendedor): ?>
              <a class="mp-detail__edit" href="<?= htmlspecialchars(site_url_cuenta('publicar_producto') . '?id=' . $idProducto, ENT_QUOTES, 'UTF-8') ?>">
                <i class="fas fa-pencil-alt" aria-hidden="true"></i> Editar
              </a>
              <?php endif; ?>
            </div>

            <h1 class="mp-detail__title"><?= htmlspecialchars((string) $producto['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="mp-detail__price"><?= htmlspecialchars((string) $producto['precio_label'], ENT_QUOTES, 'UTF-8') ?></p>

            <div class="mp-detail__desc">
              <?= nl2br(htmlspecialchars((string) ($producto['descripcion'] ?? 'Sin descripción.'), ENT_QUOTES, 'UTF-8')) ?>
            </div>

            <?php if ($locParts): ?>
            <p class="mp-detail__loc"><i class="fas fa-map-marker-alt" aria-hidden="true"></i>
              <?= htmlspecialchars(implode(' · ', $locParts), ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php endif; ?>
          </div>

          <?php
            $mpVisitas = (int) ($producto['visitas'] ?? 0);
            $mpRatingTotal = (int) $mpRating['total'];
            $mpRatingProm = (float) $mpRating['promedio'];
          ?>
          <?php if ($haySesion || $vendedorDesde !== ''): ?>
          <div class="mp-detail__seller">
            <?php if ($haySesion): ?>
            <div class="mp-detail__seller-avatar" aria-hidden="true"><i class="fas fa-user"></i></div>
            <div class="mp-detail__seller-text">
              <strong><span class="mp-detail__seller-label">Vendedor:</span> <?= htmlspecialchars($vendedorNombre, ENT_QUOTES, 'UTF-8') ?></strong>
              <?php if ($vendedorDesde !== ''): ?>
              <span class="mp-detail__seller-joined"><?= htmlspecialchars($vendedorDesde, ENT_QUOTES, 'UTF-8') ?></span>
              <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="mp-detail__seller-text">
              <span class="mp-detail__seller-joined"><?= htmlspecialchars($vendedorDesde, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <div class="mp-detail__stats" aria-label="Visitas y valoración">
            <div class="mp-stat">
              <i class="fa-regular fa-eye" aria-hidden="true"></i>
              <span class="mp-stat__value"><?= $mpVisitas ?></span>
              <span class="mp-stat__label"><?= $mpVisitas === 1 ? 'visita' : 'visitas' ?></span>
            </div>
            <div class="mp-stat mp-stat--rating" id="mp-rating-summary">
              <i class="fas fa-star" aria-hidden="true"></i>
              <?php if ($mpRatingTotal > 0): ?>
              <span class="mp-stat__value"><?= htmlspecialchars(number_format($mpRatingProm, 1), ENT_QUOTES, 'UTF-8') ?></span>
              <span class="mp-stat__label">(<?= $mpRatingTotal ?>)</span>
              <?php else: ?>
              <span class="mp-stat__value">—</span>
              <span class="mp-stat__label">Sin valoraciones</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="mp-detail__contact">
            <?php if ($haySesion): ?>
              <?php if (!empty($producto['whatsapp_link'])): ?>
              <a class="mp-btn-wa" href="<?= htmlspecialchars((string) $producto['whatsapp_link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> Contactar por WhatsApp</a>
              <?php endif; ?>
              <?php if (!empty($producto['telefono_link'])): ?>
              <a class="mp-btn-tel" href="<?= htmlspecialchars((string) $producto['telefono_link'], ENT_QUOTES, 'UTF-8') ?>"><i class="fas fa-phone" aria-hidden="true"></i> Llamar</a>
              <?php endif; ?>
              <?php if (empty($producto['whatsapp_link']) && empty($producto['telefono_link'])): ?>
              <p class="mp-detail__hint">El vendedor no dejó datos de contacto.</p>
              <?php endif; ?>
            <?php else: ?>
              <div class="mp-login-cta">
                <p><strong>Inicia sesión para contactar al vendedor</strong></p>
                <p>Los datos de contacto solo se muestran a usuarios con cuenta.</p>
                <div class="mp-login-cta__actions">
                  <a class="btn primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Iniciar sesión</a>
                  <a class="btn secondary" href="<?= htmlspecialchars($registroUrl, ENT_QUOTES, 'UTF-8') ?>">Crear cuenta</a>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <?php if ($mpPuedeValorar): ?>
          <div class="mp-vendedor-actions" id="mp-vendedor-actions"
               data-id-vendedor="<?= $idVendedor ?>"
               data-id-producto="<?= $idProducto ?>"
               data-csrf="<?= htmlspecialchars($mpCsrf, ENT_QUOTES, 'UTF-8') ?>">
            <h2 class="mp-vendedor-actions__title">Valorar al vendedor</h2>
            <p class="mp-vendedor-actions__hint">Tu puntuación y comentario ayudan a otros compradores.</p>
            <div id="mp-interaccion-msg" class="mp-interaccion-msg" hidden role="alert"></div>
            <form id="mp-form-valorar" class="mp-form-valorar">
              <div class="mp-stars" role="radiogroup" aria-label="Puntuación">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                <label class="mp-stars__item">
                  <input type="radio" name="puntuacion" value="<?= $s ?>" <?= $miPuntos === $s ? 'checked' : '' ?> required>
                  <i class="fas fa-star" aria-hidden="true"></i>
                  <span class="sr-only"><?= $s ?> estrella<?= $s > 1 ? 's' : '' ?></span>
                </label>
                <?php endfor; ?>
              </div>
              <label class="mp-form-valorar__label" for="mp-comentario">Comentario (opcional)</label>
              <textarea id="mp-comentario" name="comentario" rows="3" maxlength="1000" placeholder="Cuéntanos tu experiencia…"><?= htmlspecialchars((string) ($mpMiValoracion['comentario'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
              <button type="submit" class="btn primary small"><?= $miPuntos > 0 ? 'Actualizar valoración' : 'Enviar valoración' ?></button>
            </form>

            <div class="mp-reportar-wrap">
              <?php if ($mpYaReportado): ?>
              <p class="mp-reportar-done"><i class="fas fa-flag" aria-hidden="true"></i> Ya reportaste a este vendedor.</p>
              <?php else: ?>
              <button type="button" class="mp-reportar-toggle" id="mp-reportar-toggle"><i class="fas fa-flag" aria-hidden="true"></i> Reportar vendedor</button>
              <form id="mp-form-reportar" class="mp-form-reportar" hidden>
                <label for="mp-motivo">Motivo</label>
                <select id="mp-motivo" name="motivo" required>
                  <option value="spam">Spam</option>
                  <option value="engaño">Engaño</option>
                  <option value="contenido_inapropiado">Contenido inapropiado</option>
                  <option value="estafa">Estafa</option>
                  <option value="otro">Otro</option>
                </select>
                <label for="mp-reporte-comentario">Detalle (opcional)</label>
                <textarea id="mp-reporte-comentario" name="comentario" rows="2" maxlength="500"></textarea>
                <button type="submit" class="btn secondary small">Enviar reporte</button>
              </form>
              <?php endif; ?>
            </div>
          </div>
          <?php elseif (!$haySesion): ?>
          <p class="mp-vendedor-actions__login">Para valorar o reportar al vendedor, <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">inicia sesión</a>.</p>
          <?php elseif ($mpEsVendedor): ?>
          <p class="mp-vendedor-actions__login">Este es tu anuncio.</p>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($mpValoraciones): ?>
      <section class="mp-reviews" aria-label="Valoraciones del vendedor">
        <h2 class="mp-detail__section-title">Valoraciones del vendedor</h2>
        <ul class="mp-reviews__list">
          <?php foreach ($mpValoraciones as $val): ?>
          <li class="mp-reviews__item">
            <div class="mp-reviews__head">
              <strong><?= htmlspecialchars(trim((string) ($val['autor_nombre'] ?? 'Usuario')) ?: 'Usuario', ENT_QUOTES, 'UTF-8') ?></strong>
              <span class="mp-reviews__stars" aria-label="<?= (int) $val['puntuacion'] ?> de 5">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                <i class="fas fa-star<?= $s <= (int) $val['puntuacion'] ? '' : ' mp-star--off' ?>" aria-hidden="true"></i>
                <?php endfor; ?>
              </span>
              <time datetime="<?= htmlspecialchars((string) ($val['fecha_valoracion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($val['fecha_valoracion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></time>
            </div>
            <?php if (!empty($val['comentario'])): ?>
            <p><?= nl2br(htmlspecialchars((string) $val['comentario'], ENT_QUOTES, 'UTF-8')) ?></p>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <p class="mp-detail__back"><a href="/marketplace"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al Marketplace</a></p>
    </div>
  </div>
</main>
