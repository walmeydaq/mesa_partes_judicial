<?php
declare(strict_types=1);

/**
 * Tile de carga de imagen (160×160, +, ×) para admin, cuenta y páginas públicas.
 * Ver admin-media-tile.css / AdminMediaTile.
 *
 * @param array{
 *   id: string,
 *   name?: string,
 *   label?: string,
 *   hint?: string,
 *   accept?: string,
 *   preview_id?: string,
 *   clear_id?: string,
 *   wrapper_id?: string,
 *   required?: bool,
 *   title?: string
 * } $opts
 */
function admin_media_tile(array $opts): void
{
    $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($opts['id'] ?? 'media-file')) ?: 'media-file';
    $name = (string) ($opts['name'] ?? $id);
    $label = (string) ($opts['label'] ?? 'Imagen');
    $hint = (string) ($opts['hint'] ?? 'WebP, JPG o PNG. Clic en el recuadro para elegir archivo.');
    $accept = (string) ($opts['accept'] ?? 'image/jpeg,image/png,image/webp');
    $previewId = (string) ($opts['preview_id'] ?? $id . '-preview');
    $clearId = (string) ($opts['clear_id'] ?? $id . '-clear');
    $wrapperId = (string) ($opts['wrapper_id'] ?? '');
    $title = (string) ($opts['title'] ?? 'Agregar o cambiar imagen');
    $required = !empty($opts['required']);

    $wrapperAttr = $wrapperId !== '' ? ' id="' . htmlspecialchars($wrapperId, ENT_QUOTES, 'UTF-8') . '"' : '';
    ?>
    <div class="form-group">
      <label for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></label>
      <?php if ($hint !== ''): ?>
      <small style="color:#6b7280; font-size:0.75rem; display:block; margin-bottom:6px;"><?= htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') ?></small>
      <?php endif; ?>
      <div class="admin-media" data-admin-media<?= $wrapperAttr ?>>
        <label class="admin-media-tile" for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
          <input type="file" id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"<?= $name !== '' ? ' name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"' : '' ?> accept="<?= htmlspecialchars($accept, ENT_QUOTES, 'UTF-8') ?>" class="admin-media-tile__input"<?= $required ? ' required' : '' ?>>
          <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
          <img src="" alt="" class="admin-media-tile__img" id="<?= htmlspecialchars($previewId, ENT_QUOTES, 'UTF-8') ?>" hidden data-image-path="">
        </label>
        <button type="button" class="admin-media-clear" id="<?= htmlspecialchars($clearId, ENT_QUOTES, 'UTF-8') ?>" hidden aria-label="Quitar imagen" title="Quitar">&times;</button>
      </div>
    </div>
    <?php
}

/**
 * Botón + para galería (input file oculto aparte).
 */
function admin_galeria_add_button(string $buttonId = 'galeria-add', string $gridId = 'galeria-grid'): void
{
    ?>
    <div class="admin-galeria">
      <div id="<?= htmlspecialchars($gridId, ENT_QUOTES, 'UTF-8') ?>" class="admin-galeria__items"></div>
      <button type="button" class="admin-galeria__add" id="<?= htmlspecialchars($buttonId, ENT_QUOTES, 'UTF-8') ?>" title="Agregar fotos" aria-label="Agregar fotos">
        <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
      </button>
    </div>
    <?php
}
