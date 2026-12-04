<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../includes/media_tile_helper.php';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Ofertas de trabajo</title></head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'ofertas_trabajo'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Ofertas de trabajo</h1>
      <p class="admin-subtitle">Gestión de vacantes publicadas por afiliados.</p>
    </header>
    <section class="admin-content">
      <div id="ot-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="admin-panel" id="panel-ot-list">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="ot-filters">
                <i class="fas fa-filter"></i> Filtros
              </button>
            </div>
            <button type="button" id="btn-nuevo-ot" class="btn primary"><i class="fas fa-plus"></i> Nueva oferta</button>
          </div>
          <div class="admin-filters__panel filters-bar" id="ot-filters" hidden>
            <div class="filter-group">
              <label for="ot-busqueda">Búsqueda</label>
              <input type="text" id="ot-busqueda" class="filter-input filter-input--md" placeholder="Título, empresa o ubicación...">
            </div>
            <div class="filter-group">
              <label for="ot-estado">Estado</label>
              <select id="ot-estado" class="filter-input">
                <option value="">Todos</option>
                <option value="publicado">Publicado</option>
                <option value="cerrado">Cerrado</option>
                <option value="oculto">Oculto</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="ot-categoria">Categoría</label>
              <select id="ot-categoria" class="filter-input"><option value="">Todas</option></select>
            </div>
            <div class="filter-group">
              <label for="ot-afiliado">Afiliado</label>
              <select id="ot-afiliado" class="filter-input"><option value="">Todos</option></select>
            </div>
            <div class="filter-group filter-actions">
              <button type="button" id="btn-buscar-ot" class="btn primary small"><i class="fas fa-search"></i> Buscar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-ot">
            <thead>
              <tr>
                <th class="sortable" data-sort="id_oferta">ID <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="titulo">Título <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="empresa_nombre">Empresa <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="afiliado_slug">Afiliado <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="categoria_nombre">Categoría <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="visitas">Visitas <span class="sort-icon"></span></th>
                <th class="sortable desc" data-sort="fecha_registro">Fecha <span class="sort-icon"></span></th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>

      <div class="admin-panel" id="panel-ot-form" style="display:none;">
        <div class="panel-header">
          <h2 id="ot-form-title">Nueva oferta</h2>
        </div>
        <form id="form-ot" enctype="multipart/form-data" class="panel-form panel-form-wide">
          <input type="hidden" name="action" value="guardar">
          <input type="hidden" name="id_oferta" id="ot-id" value="0">
          <input type="hidden" name="url_imagen_actual" id="ot-imagen-actual" value="">

          <fieldset class="form-section">
            <legend>Datos principales</legend>
            <div class="form-grid-3">
              <div class="form-group">
                <label for="ot-form-afiliado">Afiliado *</label>
                <select name="id_afiliado" id="ot-form-afiliado" required></select>
              </div>
              <div class="form-group">
                <label for="ot-form-estado">Estado</label>
                <select name="estado" id="ot-form-estado">
                  <option value="publicado">Publicado</option>
                  <option value="cerrado">Cerrado</option>
                  <option value="oculto">Oculto</option>
                </select>
              </div>
              <div class="form-group">
                <label for="ot-form-categoria">Categoría</label>
                <select name="id_categoria" id="ot-form-categoria"><option value="">Sin categoría</option></select>
              </div>
              <div class="form-group span-2">
                <label for="ot-form-titulo">Título del puesto *</label>
                <input type="text" name="titulo" id="ot-form-titulo" maxlength="200" required placeholder="Ej. Asistente administrativo">
              </div>
              <div class="form-group">
                <label for="ot-form-empresa">Empresa (nombre visible)</label>
                <input type="text" name="empresa_nombre" id="ot-form-empresa" maxlength="150" placeholder="Nombre comercial">
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Condiciones laborales</legend>
            <div class="form-grid-3">
              <div class="form-group">
                <label for="ot-form-modalidad">Modalidad</label>
                <select name="modalidad" id="ot-form-modalidad">
                  <option value="presencial">Presencial</option>
                  <option value="remoto">Remoto</option>
                  <option value="hibrido">Híbrido</option>
                </select>
              </div>
              <div class="form-group">
                <label for="ot-form-contrato">Tipo de contrato</label>
                <select name="tipo_contrato" id="ot-form-contrato">
                  <option value="tiempo_completo">Tiempo completo</option>
                  <option value="medio_tiempo">Medio tiempo</option>
                  <option value="temporal">Temporal</option>
                  <option value="practicas">Prácticas</option>
                </select>
              </div>
              <div class="form-group">
                <label for="ot-form-cierre">Fecha cierre vacante</label>
                <input type="date" name="fecha_cierre" id="ot-form-cierre">
              </div>
              <div class="form-group">
                <label for="ot-form-salario-tipo">Salario</label>
                <select name="salario_tipo" id="ot-form-salario-tipo">
                  <option value="a_convenir">A convenir</option>
                  <option value="fijo">Fijo</option>
                  <option value="rango">Rango</option>
                  <option value="no_mostrar">No mostrar</option>
                </select>
              </div>
              <div class="form-group" id="ot-grupo-salario-min">
                <label for="ot-form-salario-min">Salario mín. (S/)</label>
                <input type="number" name="salario_min" id="ot-form-salario-min" min="0" step="0.01">
              </div>
              <div class="form-group" id="ot-grupo-salario-max">
                <label for="ot-form-salario-max">Salario máx. (S/)</label>
                <input type="number" name="salario_max" id="ot-form-salario-max" min="0" step="0.01">
              </div>
              <div class="form-group span-full">
                <label for="ot-form-ubicacion">Ubicación</label>
                <input type="text" name="ubicacion" id="ot-form-ubicacion" maxlength="255" placeholder="Ej. Chincha Alta, Av. ...">
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Descripción de la vacante</legend>
            <div class="form-grid-3">
              <div class="form-group span-full">
                <label for="ot-form-descripcion">Descripción *</label>
                <textarea name="descripcion" id="ot-form-descripcion" rows="5" required placeholder="Funciones, horario, beneficios..."></textarea>
              </div>
              <div class="form-group span-full">
                <label for="ot-form-requisitos">Requisitos</label>
                <textarea name="requisitos" id="ot-form-requisitos" rows="4" placeholder="Experiencia, estudios, habilidades..."></textarea>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Contacto para postulaciones</legend>
            <p class="form-hint">Indique al menos un medio para que los interesados puedan contactar.</p>
            <div class="form-grid-3">
              <div class="form-group">
                <label for="ot-form-email">Email</label>
                <input type="email" name="contacto_email" id="ot-form-email" maxlength="100" placeholder="rrhh@empresa.com">
              </div>
              <div class="form-group">
                <label for="ot-form-telefono">Teléfono</label>
                <input type="text" name="contacto_telefono" id="ot-form-telefono" maxlength="30" placeholder="Ej. 956 123 456">
              </div>
              <div class="form-group">
                <label for="ot-form-whatsapp">WhatsApp</label>
                <input type="text" name="contacto_whatsapp" id="ot-form-whatsapp" maxlength="30" placeholder="Solo números">
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Imagen</legend>
            <?php admin_media_tile([
              'id' => 'ot-form-imagen',
              'name' => 'imagen',
              'label' => 'Subir imagen (opcional)',
              'hint' => 'Formato JPG, PNG o WebP. Máximo 5 MB.',
              'wrapper_id' => 'ot-imagen-media',
            ]); ?>
          </fieldset>

          <div class="form-actions">
            <button type="submit" class="btn primary">Guardar</button>
            <button type="button" class="btn secondary" id="btn-volver-ot">Cancelar</button>
          </div>
        </form>
      </div>
    </section>
  </main>
</div>
<script src="<?= autoVer('js/ofertas_trabajo.js') ?>" defer></script>
</body>
</html>
