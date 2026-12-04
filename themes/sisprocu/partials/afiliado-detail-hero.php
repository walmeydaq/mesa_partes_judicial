<?php
declare(strict_types=1);

if (!isset($pdo)) {
    require_once __DIR__ . '/../../../core/db.php';
}

require_once __DIR__ . '/../../../includes/directorio_social_helper.php';

$idAfiliado = (int) ($afiliadoRow['id_afiliado'] ?? 0);
$nombreComercial = htmlspecialchars((string) ($afiliadoRow['nombre_comercial'] ?? ''), ENT_QUOTES, 'UTF-8');
$rubroNombre = trim((string) ($afiliadoRow['rubro_nombre'] ?? ''));
$rubroSlug = trim((string) ($afiliadoRow['rubro_slug'] ?? ''));
$visitas = (int) ($card['visitas'] ?? 0);
$visitasLabel = 'Visitado : ' . $visitas . ($visitas === 1 ? ' vez' : ' veces');
$abierto = !empty($card['abierto']);
$estadoTexto = (string) ($card['estado_texto'] ?? ($abierto ? 'Abierto Ahora' : 'Cerrado'));
$verificado = !empty($card['verificado']);
$esBusquedaInternet = !empty($card['es_busqueda_internet']) || directorio_afiliado_es_busqueda_internet($afiliadoRow);
$urlFuenteFicha = $esBusquedaInternet ? trim((string) ($afiliadoRow['url_fuente'] ?? $card['url_fuente'] ?? '')) : '';
$favoritosCount = (int) ($card['favoritos_count'] ?? 0);
$esFavorito = !empty($card['es_favorito']);
$promedio = $card['promedio_valoracion'] ?? null;
$ratingHtml = directorio_render_estrellas_calificacion(is_numeric($promedio) ? (float) $promedio : null);

$planFeat = $afiliadoPlanFeatures ?? ($card['plan_features'] ?? []);
$showPortada = !empty($planFeat['portada']);
$showLogotipo = !empty($planFeat['logotipo']);
$showHorarios = !empty($planFeat['horarios']);
$showDatosPrincipales = !empty($planFeat['datos_principales']);
$showComentarios = !empty($planFeat['comentarios']);
$showTelefonos = !empty($planFeat['whatsapp_celular']);
$showDatosContacto = !empty($planFeat['datos_contacto']);
$showUbicacion = !empty($planFeat['ubicacion']);

$portadaRaw = $showPortada ? trim((string) ($afiliadoRow['imagen_portada'] ?? '')) : '';
$portadaUrl = $portadaRaw !== '' ? directorio_imagen_url($portadaRaw) : '';

$etiquetas = $showDatosPrincipales ? array_values(array_filter(array_map(
    static fn(string $t): string => trim($t),
    explode(',', (string) ($afiliadoRow['etiquetas'] ?? ''))
), static fn(string $t): bool => $t !== '')) : [];

if (!$showDatosPrincipales) {
    $rubroNombre = '';
    $rubroSlug = '';
}

$direccion = $showUbicacion ? trim((string) ($afiliadoRow['direccion'] ?? '')) : '';
$distrito = $showUbicacion ? trim((string) ($afiliadoRow['distrito_nombre'] ?? '')) : '';
$direccionCompleta = $direccion;
if ($distrito !== '' && stripos($direccion, $distrito) === false) {
    $direccionCompleta = trim($direccion . ($direccion !== '' ? ', ' : '') . $distrito);
}
$whatsapp = $showTelefonos ? trim((string) ($afiliadoRow['whatsapp'] ?? '')) : '';
$celular = $showTelefonos ? trim((string) ($afiliadoRow['celular'] ?? '')) : '';
$correo = $showDatosContacto ? trim((string) ($afiliadoRow['correo'] ?? '')) : '';
$redesSociales = $showDatosContacto ? directorio_afiliado_redes_lista($planFeat, $afiliadoRow) : [];
$fechaActualizacionTexto = portal_format_fecha_actualizacion($afiliadoRow['fecha_actualizacion'] ?? null, false);
$coverStyle = $portadaUrl !== '' ? '--afiliado-cover-bg:url(\'' . htmlspecialchars($portadaUrl, ENT_QUOTES, 'UTF-8') . '\')' : '';
$logotipoRaw = $showLogotipo ? trim((string) ($afiliadoRow['logotipo'] ?? '')) : '';
$logotipoUrl = $logotipoRaw !== '' ? directorio_imagen_url($logotipoRaw) : '';
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <a href="<?= site_url('directorio') ?>">Directorio</a><span class="dir-breadcrumb__sep">•</span>
    <?php if ($rubroNombre !== '' && $rubroSlug !== ''): ?>
    <a href="<?= site_url('directorio/' . rawurlencode($rubroSlug)) ?>"><?= htmlspecialchars($rubroNombre, ENT_QUOTES, 'UTF-8') ?></a><span class="dir-breadcrumb__sep">•</span>
    <?php endif; ?>
    <span class="dir-breadcrumb__current"><?= $nombreComercial ?></span>
  </div>
</nav>

<?php if ($portadaUrl === ''): ?>
<section class="afiliado-title-only" aria-label="Título del afiliado">
  <div class="dir-container afiliado-title-only__inner">
    <div class="afiliado-title-only__row">
      <h1 class="afiliado-title-only__title"><?= $nombreComercial ?></h1>
      <?php if ($verificado): ?>
      <span class="afiliado-title-only__verified" title="Verificado"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php else: ?>
<section class="afiliado-cover<?= $logotipoUrl !== '' ? ' afiliado-cover--has-logo' : '' ?>" aria-label="Portada de afiliado"<?= $coverStyle !== '' ? ' style="' . $coverStyle . '"' : '' ?>>
  <div class="afiliado-cover__overlay" aria-hidden="true"></div>
  <?php if ($logotipoUrl !== ''): ?>
  <figure class="afiliado-cover__logo">
    <img src="<?= htmlspecialchars($logotipoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $nombreComercial ?>" width="112" height="112" loading="eager" decoding="async">
  </figure>
  <?php endif; ?>
  <div class="dir-container afiliado-cover__grid">
    <div class="afiliado-cover__main">
      <div class="afiliado-cover__top">
        <div class="afiliado-cover__tags">
          <?php if ($rubroNombre !== ''): ?>
          <a href="<?= site_url('directorio/' . rawurlencode($rubroSlug)) ?>" class="afiliado-cover__pill"><?= htmlspecialchars($rubroNombre, ENT_QUOTES, 'UTF-8') ?></a>
          <?php endif; ?>
          <?php foreach (array_slice($etiquetas, 0, 4) as $tag): ?>
          <span class="afiliado-cover__pill"><?= htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') ?></span>
          <?php endforeach; ?>
        </div>
        <span class="afiliado-cover__status afiliado-cover__status--<?= $abierto ? 'open' : 'closed' ?>"<?= !$showHorarios ? ' hidden' : '' ?>>— <?= htmlspecialchars($estadoTexto, ENT_QUOTES, 'UTF-8') ?></span>
      </div>

      <div class="afiliado-cover__title-row">
        <h1 class="afiliado-cover__title"><?= $nombreComercial ?></h1>
        <?php if ($verificado): ?>
        <span class="afiliado-cover__verified" title="Verificado"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
        <?php endif; ?>
      </div>
      <span class="afiliado-cover__title-line" aria-hidden="true"></span>

      <div class="afiliado-cover__meta"<?= !$showDatosPrincipales ? ' hidden' : '' ?>>
        <?php if ($showComentarios): ?>
        <div class="afiliado-cover__rating"><?= $ratingHtml ?></div>
        <?php endif; ?>
        <button
          type="button"
          class="afiliado-cover__love dir-fav-btn<?= $esFavorito ? ' active' : '' ?>"
          data-id-afiliado="<?= $idAfiliado ?>"
          aria-pressed="<?= $esFavorito ? 'true' : 'false' ?>"
        >
          <span class="afiliado-cover__love-count"><?= $favoritosCount ?></span>
          <i class="fa-solid fa-heart" aria-hidden="true"></i>
          <span>Me encanta</span>
        </button>
      </div>

      <?php if ($showTelefonos || $showDatosContacto || $showUbicacion): ?>
      <ul class="afiliado-cover__contact">
        <?php if ($whatsapp !== ''): ?>
        <li><i class="fa-brands fa-whatsapp" aria-hidden="true"></i><a href="<?= htmlspecialchars(directorio_afiliado_whatsapp_url($whatsapp, (string) ($afiliadoRow['nombre_comercial'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($whatsapp, ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endif; ?>
        <?php if ($celular !== ''): ?>
        <li><i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i><a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', $celular) ?: $celular, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($celular, ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endif; ?>
        <?php if ($direccionCompleta !== ''): ?>
        <li><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><?= htmlspecialchars(mb_strtoupper($direccionCompleta, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span></li>
        <?php endif; ?>
        <?php if ($correo !== ''): ?>
        <li><i class="fa-solid fa-envelope" aria-hidden="true"></i><a href="mailto:<?= htmlspecialchars($correo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(mb_strtoupper($correo, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endif; ?>
      </ul>
      <?php endif; ?>

      <div class="afiliado-cover__actions">
        <span class="afiliado-cover__views" id="afiliado-detail-views">
          <i class="fa-regular fa-eye" aria-hidden="true"></i> <?= htmlspecialchars($visitasLabel, ENT_QUOTES, 'UTF-8') ?>
        </span>
        <?php if ($fechaActualizacionTexto !== ''): ?>
        <span class="afiliado-cover__updated" title="Última actualización de la información">
          <i class="fa-regular fa-clock" aria-hidden="true"></i> Actualizado el <?= htmlspecialchars($fechaActualizacionTexto, ENT_QUOTES, 'UTF-8') ?>
        </span>
        <?php endif; ?>
        <?php
        $slugQr = trim((string) ($afiliadoRow['slug'] ?? ''));
        if ($slugQr !== '' && !$esBusquedaInternet):
        ?>
        <button type="button"
                class="afiliado-cover__btn afiliado-cover__btn--ghost afiliado-qr-btn"
                data-afiliado-qr
                data-slug="<?= htmlspecialchars($slugQr, ENT_QUOTES, 'UTF-8') ?>"
                data-nombre="<?= $nombreComercial ?>">
          <i class="fa-solid fa-qrcode" aria-hidden="true"></i> Código QR
        </button>
        <?php endif; ?>
        <?php if (!empty($catalogoHabilitado) && !empty($catalogoUrl)): ?>
        <a href="<?= htmlspecialchars($catalogoUrl, ENT_QUOTES) ?>" class="afiliado-cover__btn afiliado-cover__btn--catalogo dir-btn dir-btn--gold">Catálogo</a>
        <?php endif; ?>
        <button type="button" class="afiliado-cover__btn afiliado-cover__btn--share" data-afiliado-action="share" data-share-title="<?= $nombreComercial ?>">
          <span>Compartir</span>
          <span class="afiliado-cover__share-icon" aria-hidden="true"><i class="fa-solid fa-share"></i></span>
        </button>
        <?php
        $redesCover = directorio_afiliado_redes_sin_web($redesSociales);
        $whatsappIconCover = $whatsapp !== ''
            ? directorio_render_whatsapp_icon_html($whatsapp, (string) ($afiliadoRow['nombre_comercial'] ?? ''))
            : '';
        ?>
        <?php if ($whatsappIconCover !== '' || $redesCover !== []): ?>
        <span class="afiliado-cover__social afiliado-social">
          <?= $whatsappIconCover ?>
          <?= directorio_render_redes_iconos_html($redesCover) ?>
        </span>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
<?php if ($esBusquedaInternet): ?>
<aside class="afiliado-internet-notice" role="note">
  <div class="dir-container">
    <p class="afiliado-internet-notice__badge"><?= htmlspecialchars(directorio_afiliado_etiqueta_busqueda_internet(), ENT_QUOTES, 'UTF-8') ?></p>
    <p class="afiliado-internet-notice__text">Información sin confirmar. Este listado se recopiló de fuentes públicas y <strong>no es un negocio afiliado</strong> al directorio.</p>
    <?php if ($urlFuenteFicha !== ''): ?>
    <p class="afiliado-internet-notice__fuente">
      <a href="<?= htmlspecialchars($urlFuenteFicha, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer nofollow">Ver fuente</a>
    </p>
    <?php endif; ?>
  </div>
</aside>
<?php endif; ?>
