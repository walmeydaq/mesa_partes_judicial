<?php
declare(strict_types=1);
/** @var ?array $encuesta */
/** @var array $preguntas */
/** @var bool $vigente */
/** @var bool $yaRespondio */
/** @var int $idUsuario */
$csrf = htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8');
$loginUrl = site_url('login') . '?redir=' . rawurlencode('encuesta/' . ($encuesta['slug'] ?? ''));
$imgEnc = $encuesta ? encuesta_imagen_url_publica((string) ($encuesta['url_imagen'] ?? '')) : '';
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <a href="<?= htmlspecialchars(site_url('encuestas'), ENT_QUOTES, 'UTF-8') ?>">Encuestas</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current"><?= $encuesta ? htmlspecialchars((string) $encuesta['titulo'], ENT_QUOTES, 'UTF-8') : 'Detalle' ?></span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel encuestas-page-panel encuestas-page-panel--detalle">
      <?php if (!$encuesta): ?>
        <div class="legal-page-panel__header">
          <a href="<?= htmlspecialchars(site_url('encuestas'), ENT_QUOTES, 'UTF-8') ?>" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver a encuestas</a>
          <h1>Encuesta no encontrada</h1>
        </div>
        <p class="legal-page-panel__intro">Puede haber finalizado o el enlace no es válido.</p>
      <?php else: ?>
        <?php
          $ambito = (string) $encuesta['ambito'];
          $disclaimer = $ambito === 'portal'
            ? 'Tu opinión nos ayuda a mejorar Chincha.pe. Las respuestas se asocian a tu cuenta.'
            : 'Sondeo informativo sobre un tema de interés público. No es una consulta oficial ni vinculante.';
        ?>
        <div class="legal-page-panel__header">
          <a href="<?= htmlspecialchars(site_url('encuestas'), ENT_QUOTES, 'UTF-8') ?>" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver a encuestas</a>
          <h1><?= htmlspecialchars((string) $encuesta['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
        </div>

        <div class="enc-card" id="enc-detalle"
          data-id="<?= (int) $encuesta['id_encuesta'] ?>"
          data-slug="<?= htmlspecialchars((string) $encuesta['slug'], ENT_QUOTES, 'UTF-8') ?>"
          data-vigente="<?= $vigente ? '1' : '0' ?>"
          data-ya="<?= $yaRespondio ? '1' : '0' ?>"
          data-login="<?= $idUsuario > 0 ? '1' : '0' ?>"
          data-mostrar="<?= (int) $encuesta['mostrar_resultados'] ?>">

          <span class="enc-chip enc-chip--<?= htmlspecialchars($ambito, ENT_QUOTES, 'UTF-8') ?>">
            <?= $ambito === 'portal' ? 'Sobre el portal' : 'Tema público' ?>
          </span>

          <?php if ($imgEnc !== ''): ?>
            <figure class="enc-cover">
              <img src="<?= htmlspecialchars($imgEnc, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
            </figure>
          <?php endif; ?>

          <?php if (!empty($encuesta['descripcion'])): ?>
            <p class="legal-page-panel__intro enc-desc"><?= nl2br(htmlspecialchars((string) $encuesta['descripcion'], ENT_QUOTES, 'UTF-8')) ?></p>
          <?php endif; ?>
          <p class="enc-disclaimer"><?= htmlspecialchars($disclaimer, ENT_QUOTES, 'UTF-8') ?></p>

          <div id="enc-msg" class="enc-msg" style="display:none;" role="status"></div>

          <?php if (!$vigente && !$yaRespondio): ?>
            <p class="enc-closed">Esta encuesta no está disponible para responder.</p>
          <?php elseif ($idUsuario <= 0): ?>
            <p class="enc-login-needed">Para participar debes <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">iniciar sesión</a>.</p>
          <?php elseif ($yaRespondio): ?>
            <p class="enc-thanks">Ya enviaste tu respuesta. ¡Gracias!</p>
            <div id="enc-resultados" class="enc-resultados" <?= (int) $encuesta['mostrar_resultados'] === 1 ? '' : 'hidden' ?>></div>
          <?php else: ?>
            <form id="enc-form-public" class="enc-form">
              <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
              <input type="hidden" name="id_encuesta" value="<?= (int) $encuesta['id_encuesta'] ?>">
              <?php foreach ($preguntas as $p): ?>
                <?php
                  $qid = (int) $p['id_pregunta'];
                  $tipo = (string) $p['tipo'];
                  $meta = is_array($p['meta'] ?? null) ? $p['meta'] : [];
                  $min = isset($meta['min']) ? (int) $meta['min'] : 1;
                  $max = isset($meta['max']) ? (int) $meta['max'] : 5;
                  $imgQ = encuesta_imagen_url_publica((string) ($p['url_imagen'] ?? ''));
                ?>
                <fieldset class="enc-q" data-id="<?= $qid ?>" data-tipo="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>" data-obl="<?= (int) $p['obligatoria'] ?>">
                  <legend><?= htmlspecialchars((string) $p['enunciado'], ENT_QUOTES, 'UTF-8') ?><?= (int) $p['obligatoria'] ? ' *' : '' ?></legend>
                  <?php if ($imgQ !== ''): ?>
                    <figure class="enc-q__media">
                      <img src="<?= htmlspecialchars($imgQ, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                    </figure>
                  <?php endif; ?>
                  <?php if ($tipo === 'opcion_unica'): ?>
                    <?php foreach ($p['opciones'] as $op): ?>
                      <?php $imgOp = encuesta_imagen_url_publica((string) ($op['url_imagen'] ?? '')); ?>
                      <label class="enc-opt<?= $imgOp !== '' ? ' enc-opt--media' : '' ?>">
                        <input type="radio" name="q_<?= $qid ?>" value="<?= (int) $op['id_opcion'] ?>">
                        <?php if ($imgOp !== ''): ?>
                          <span class="enc-opt__thumb"><img src="<?= htmlspecialchars($imgOp, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy"></span>
                        <?php endif; ?>
                        <span class="enc-opt__text"><?= htmlspecialchars((string) $op['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                      </label>
                    <?php endforeach; ?>
                  <?php elseif ($tipo === 'opcion_multiple'): ?>
                    <?php foreach ($p['opciones'] as $op): ?>
                      <?php $imgOp = encuesta_imagen_url_publica((string) ($op['url_imagen'] ?? '')); ?>
                      <label class="enc-opt<?= $imgOp !== '' ? ' enc-opt--media' : '' ?>">
                        <input type="checkbox" name="q_<?= $qid ?>[]" value="<?= (int) $op['id_opcion'] ?>">
                        <?php if ($imgOp !== ''): ?>
                          <span class="enc-opt__thumb"><img src="<?= htmlspecialchars($imgOp, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy"></span>
                        <?php endif; ?>
                        <span class="enc-opt__text"><?= htmlspecialchars((string) $op['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                      </label>
                    <?php endforeach; ?>
                  <?php elseif ($tipo === 'escala'): ?>
                    <div class="enc-scale">
                      <?php for ($n = $min; $n <= $max; $n++): ?>
                        <label class="enc-opt enc-opt--scale"><input type="radio" name="q_<?= $qid ?>" value="<?= $n ?>"> <?= $n ?></label>
                      <?php endfor; ?>
                    </div>
                  <?php elseif ($tipo === 'si_no'): ?>
                    <label class="enc-opt"><input type="radio" name="q_<?= $qid ?>" value="si"> Sí</label>
                    <label class="enc-opt"><input type="radio" name="q_<?= $qid ?>" value="no"> No</label>
                  <?php elseif ($tipo === 'texto_largo'): ?>
                    <textarea name="q_<?= $qid ?>" rows="4" maxlength="4000" class="enc-input"></textarea>
                  <?php else: ?>
                    <input type="text" name="q_<?= $qid ?>" maxlength="300" class="enc-input">
                  <?php endif; ?>
                </fieldset>
              <?php endforeach; ?>
              <button type="submit" class="enc-submit">Enviar respuestas</button>
            </form>
            <div id="enc-resultados" class="enc-resultados" hidden></div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/encuestas.css'), ENT_QUOTES, 'UTF-8') ?>">
<script>
  window.ENC_PUBLIC = {
    api: '/models/encuesta_model.php',
    csrf: <?= json_encode(security_csrf_token(), JSON_UNESCAPED_UNICODE) ?>
  };
</script>
<script src="<?= htmlspecialchars(autoVer('js/encuestas_detalle.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
