<?php
declare(strict_types=1);

/**
 * Galería de videos YouTube — reproductor + miniaturas estilo canal.
 *
 * @param list<array<string,mixed>> $videos
 * @param array<string,mixed> $options mode: full|preview, id: string
 */
function render_guia_videos_gallery(array $videos, string $nombreEsc, array $options = []): void
{
    $videos = array_values(array_filter($videos, static function (array $v): bool {
        return !empty($v['youtube_embed']);
    }));
    if ($videos === []) {
        return;
    }

    $mode = (string) ($options['mode'] ?? 'full');
    $galleryId = (string) ($options['id'] ?? 'guia-yt-gallery');
    $isPreview = $mode === 'preview';
    $first = $videos[0];
    $firstEmbed = (string) ($first['youtube_embed'] ?? '');
    $showSidebar = count($videos) > 1 || !$isPreview;
    ?>
<div
  class="guia-yt-gallery<?= $isPreview ? ' guia-yt-gallery--preview' : ' guia-yt-gallery--theater' ?>"
  id="<?= htmlspecialchars($galleryId, ENT_QUOTES, 'UTF-8') ?>"
  data-guia-yt-gallery
>
  <div class="guia-yt-gallery__player">
    <div class="guia-youtube-wrap">
      <iframe
        class="guia-youtube-embed"
        data-src="<?= htmlspecialchars($firstEmbed, ENT_QUOTES, 'UTF-8') ?>"
        <?= $isPreview ? '' : 'data-autoplay="1"' ?>
        title="Video de <?= $nombreEsc ?>"
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
        allowfullscreen
        referrerpolicy="strict-origin-when-cross-origin"
      ></iframe>
    </div>
    <?php if (!$showSidebar && !empty($videos[0]['url_youtube'])): ?>
    <p class="guia-youtube-link">
      <a href="<?= htmlspecialchars((string) $videos[0]['url_youtube'], ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer">
        <i class="fa-brands fa-youtube" aria-hidden="true"></i> Ver en YouTube
      </a>
    </p>
    <?php endif; ?>
  </div>
  <?php if ($showSidebar): ?>
  <aside class="guia-yt-gallery__list" role="list" aria-label="Videos disponibles">
    <?php foreach ($videos as $idx => $video): ?>
    <?php
      $embed = (string) ($video['youtube_embed'] ?? '');
      $watch = (string) ($video['url_youtube'] ?? '');
      $thumb = (string) ($video['thumb_url'] ?? '');
      $isActive = $idx === 0;
      $videoLabel = 'Video ' . ($idx + 1);
    ?>
    <button
      type="button"
      class="guia-yt-card<?= $isActive ? ' is-active' : '' ?>"
      role="listitem"
      data-embed="<?= htmlspecialchars($embed, ENT_QUOTES, 'UTF-8') ?>"
      data-watch="<?= htmlspecialchars($watch, ENT_QUOTES, 'UTF-8') ?>"
      aria-pressed="<?= $isActive ? 'true' : 'false' ?>"
      aria-label="Reproducir <?= htmlspecialchars($videoLabel, ENT_QUOTES, 'UTF-8') ?>"
    >
      <span class="guia-yt-card__thumb">
        <?php if ($thumb !== ''): ?>
        <img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" decoding="async" width="320" height="180">
        <?php endif; ?>
        <span class="guia-yt-card__play" aria-hidden="true"><i class="fa-solid fa-play"></i></span>
      </span>
    </button>
    <?php endforeach; ?>
  </aside>
  <?php endif; ?>
</div>
    <?php
}
