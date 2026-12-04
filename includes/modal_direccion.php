<?php
declare(strict_types=1);
?>
<div id="modal-direccion" class="modal-direccion modal-direccion--compact" style="display:none;" aria-hidden="true">
  <div class="modal-direccion-content">
    <div class="modal-direccion-header">
      <h3><i class="fas fa-map-marked-alt"></i> <span id="modal-dir-title">Nueva dirección</span></h3>
      <button type="button" class="modal-direccion-close" id="btn-close-dir-modal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-direccion-body">
      <form id="form-direccion" class="register-form" autocomplete="off">
        <input type="hidden" id="dir-id" value="0">
        <input type="hidden" id="dir-lat">
        <input type="hidden" id="dir-lng">

        <fieldset class="afiliate-form-section">
          <legend><i class="fa-solid fa-map-pin" aria-hidden="true"></i> Ubicación en mapa</legend>
          <div class="form-group form-group--map">
            <label for="map-direccion"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Marca tu ubicación *</label>
            <div class="dir-map-wrap">
              <div id="map-direccion" class="dir-map-canvas" role="application" aria-label="Mapa para seleccionar ubicación"></div>
              <i class="fas fa-map-marker-alt dir-map-pin" aria-hidden="true"></i>
            </div>
            <small class="form-hint dir-map-hint">Mueve el mapa para colocar el indicador sobre tu ubicación. La dirección se completará abajo y podrás editarla.</small>
          </div>
        </fieldset>

        <fieldset class="afiliate-form-section">
          <legend>Datos de entrega</legend>
          <div class="form-grid-2">
            <div class="form-group span-full">
              <label for="dir-direccion"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Dirección de entrega *</label>
              <input type="text" id="dir-direccion" maxlength="240" placeholder="Se completa al mover el mapa; puedes editarla">
            </div>
            <div class="form-group span-full">
              <label for="dir-referencia"><i class="fa-solid fa-signs-post" aria-hidden="true"></i> Referencia (opcional)</label>
              <input type="text" id="dir-referencia" maxlength="240" placeholder="Ingresa una referencia para tu dirección...">
            </div>
          </div>
        </fieldset>

        <div class="form-actions dir-form-actions dir-form-actions--footer">
          <label class="dir-check-label dir-check-label--footer" for="dir-predeterminada">
            <input type="checkbox" id="dir-predeterminada">
            <span>Marcar como predeterminada</span>
          </label>
          <div class="dir-form-actions__buttons">
            <button type="button" class="btn secondary" id="btn-cancel-dir">Cancelar</button>
            <button type="submit" class="afiliate-register__submit afiliate-register__submit--inline"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar dirección</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
