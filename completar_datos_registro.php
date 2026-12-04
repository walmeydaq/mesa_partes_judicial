<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/usuario_perfil_helper.php';
security_session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: /login/');
    exit;
}

require_once 'core/config_load.php';

$idUsuarioComp = (int) ($_SESSION['usuario']['id'] ?? 0);
if ($idUsuarioComp > 0 && usuario_perfil_registro_completo($pdo, $idUsuarioComp)) {
    header('Location: /cuenta/');
    exit;
}

security_csrf_token();

require_once __DIR__ . '/includes/usuario_chincha_helper.php';

$sexoOptions = [];
try {
    $stmtSexo = $pdo->query('SELECT id_sexo, descripcion FROM sexo ORDER BY descripcion ASC');
    $sexoOptions = $stmtSexo->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log($e->getMessage());
}

$distritosChincha = [];
try {
    $distritosChincha = usuario_chincha_distritos_listar($pdo);
} catch (Exception $e) {
    error_log($e->getMessage());
}

$compUsuarioRow = null;
$compDniActual = '';
$compNombresActual = '';
$compApellidosActual = '';
$compFotoPerfilUrl = '';
$compRequiereCelular = true;
try {
    require_once __DIR__ . '/includes/usuario_avatar_helper.php';
    $stU = $pdo->prepare('SELECT dni, nombres, apellidos, url_imagen, telefono, whatsapp FROM usuario WHERE id_usuario = ? LIMIT 1');
    $stU->execute([$idUsuarioComp]);
    $compUsuarioRow = $stU->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($compUsuarioRow) {
        $compDniActual = preg_replace('/\D+/', '', (string) ($compUsuarioRow['dni'] ?? '')) ?? '';
        $compDniActual = substr($compDniActual, 0, 8);
        $compNombresActual = trim((string) ($compUsuarioRow['nombres'] ?? ''));
        $compApellidosActual = trim((string) ($compUsuarioRow['apellidos'] ?? ''));
        $urlImg = (string) ($compUsuarioRow['url_imagen'] ?? '');
        if (usuario_tiene_foto_avatar($urlImg)) {
            $compFotoPerfilUrl = '/' . ltrim(str_replace('\\', '/', $urlImg), '/');
        }
        $compRequiereCelular = (usuario_contacto_telefonico_desde_fila($compUsuarioRow) === '');
    }
} catch (Exception $e) {
    error_log($e->getMessage());
}
$compNombreCompleto = trim($compApellidosActual . ' ' . $compNombresActual);
$compTieneDni = strlen($compDniActual) === 8;

$imgVisual = 'img/default_login.png';
try {
    $stmtBanner = $pdo->prepare("SELECT url_imagen FROM banner WHERE estado = 'activo' AND ubicacion = 'login' LIMIT 1");
    $stmtBanner->execute();
    $resBanner = $stmtBanner->fetch(PDO::FETCH_ASSOC);
    if ($resBanner) {
        $imgVisual = $resBanner['url_imagen'];
    }
} catch (Exception $e) {
    error_log($e->getMessage());
}

$compAbsAsset = static function (string $url): string {
    $url = trim($url);
    if ($url === '' || preg_match('/^https?:\/\//i', $url)) {
        return $url;
    }
    return '/' . ltrim($url, '/');
};
$imgVisual = $compAbsAsset((string) $imgVisual);
$logoComp = $compAbsAsset((string) ($webConfig['url_logo'] ?? ''));

$currentPage = 'completar_registro';
$bodyPageClass = 'page-auth';
$pageStyles = ['admin/styles/admin-media-tile.css'];
$pageScripts = ['/admin/js/admin_media_tile.js?v=' . time()];
require_once __DIR__ . '/admin/includes/media_tile_helper.php';
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<style>
  .wrapper-datos {
    display: flex;
    width: 100%;
    min-height: calc(100vh - var(--site-header-offset, 120px));
    flex-wrap: nowrap;
    margin: 0;
  }
  .side-form {
    flex: 0 0 40%;
    background: var(--color-brand-gold, #B9984B);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
  }
  .side-visual {
    flex: 0 0 60%;
    display: flex;
    align-items: stretch;
    justify-content: center;
    background: #f4f4f4;
    overflow: hidden;
    min-width: 0;
  }
  .side-visual img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    border: none;
    max-width: 100%;
  }
  .container-form { width: 100%; max-width: 380px; text-align: center; }
  .wrapper-datos .side-form .container-form h2 {
    color: #ffffff !important;
    font-size: 1.8rem;
    font-weight: 700;
    margin: 0;
  }
  .input-box { position: relative; margin-bottom: 15px; text-align: left; }
  .input-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-brand-gold-dark, #947A3C);
    font-size: 1.1rem;
    z-index: 2;
  }
  .input-box input, .input-box select { width: 100%; padding: 14px 14px 14px 45px; border-radius: 12px; border: none; font-size: 1rem; box-sizing: border-box; }
  .btn-submit {
    width: 100%;
    padding: 15px;
    background: var(--color-surface, #fff);
    color: var(--color-brand-gold-dark, #947A3C);
    border: none;
    border-radius: 50px;
    font-weight: 700;
    cursor: pointer;
    font-size: 1.1rem;
    margin-top: 10px;
  }
  .btn-submit:hover {
    background: var(--color-brand-primary, #B20F0F);
    color: #fff;
  }
  .comp-q {
    text-align: left;
    margin-bottom: 16px;
  }
  .comp-q__label {
    display: block;
    color: #ffffffc0;
    font-size: 0.88rem;
    font-weight: 600;
    margin-bottom: 8px;
  }
  .container-form form > .comp-q__label {
    text-align: left;
  }
  .comp-q__opts {
    display: flex;
    gap: 10px;
  }
  .comp-q__opts label {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 10px;
    border-radius: 12px;
    border: 1px solid #ffffff40;
    background: #ffffff12;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
    margin: 0;
  }
  .comp-q__opts input {
    accent-color: var(--color-brand-primary, #B20F0F);
  }
  .comp-q__opts label:has(input:checked) {
    background: var(--color-surface, #fff);
    color: var(--color-brand-gold-dark, #947A3C);
    border-color: transparent;
  }
  .comp-q__hint {
    display: block;
    margin-top: 8px;
    color: #ffffff90;
    font-size: 0.75rem;
    line-height: 1.4;
  }
  .comp-q__warn {
    margin: 10px 0 0;
    padding: 10px 12px;
    border-radius: 10px;
    background: rgba(178, 15, 15, 0.35);
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #fff;
    font-size: 0.8rem;
    line-height: 1.45;
    text-align: left;
  }
  .comp-q__warn[hidden] { display: none !important; }
  .comp-distrito {
    text-align: left;
    margin-bottom: 16px;
  }
  .comp-distrito[hidden] { display: none !important; }
  .comp-distrito .input-box { margin-bottom: 0; }
  .comp-dni-group {
    display: flex;
    gap: 8px;
    align-items: stretch;
    margin-bottom: 0;
  }
  .comp-dni-group .input-box {
    flex: 1;
    min-width: 0;
    margin-bottom: 0;
  }
  .comp-dni-group .input-box input {
    height: 48px;
    padding-top: 0;
    padding-bottom: 0;
  }
  .btn-consultar-dni-comp {
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    padding: 0;
    border-radius: 12px;
    border: 1px solid #ffffff80;
    box-sizing: border-box;
    background: var(--color-surface, #fff);
    color: var(--color-brand-gold-dark, #947A3C);
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  .btn-consultar-dni-comp:disabled {
    opacity: 0.55;
    cursor: not-allowed;
  }
  .comp-nombre-group {
    display: flex;
    gap: 8px;
    align-items: stretch;
    margin-bottom: 0;
  }
  .comp-nombre-group .input-box {
    flex: 1;
    min-width: 0;
    margin-bottom: 0;
  }
  .comp-nombre-check {
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    border-radius: 12px;
    box-sizing: border-box;
    display: none;
    align-items: center;
    justify-content: center;
    background: #22c55e;
    border: 1px solid #16a34a;
    color: #fff;
    font-size: 1.25rem;
  }
  .comp-nombre-check.is-visible {
    display: inline-flex;
  }
  .comp-error {
    display: none;
    background: rgba(178, 15, 15, 0.35);
    border: 1px solid rgba(255, 255, 255, 0.35);
    padding: 10px 12px;
    border-radius: 10px;
    margin-bottom: 15px;
    font-size: 0.85rem;
    text-align: left;
    color: #fff;
    scroll-margin-top: calc(var(--site-header-offset, 120px) + 12px);
  }
  .input-box input[readonly] {
    background: #e9ecef;
    color: #495057;
    cursor: not-allowed;
  }
  .comp-foto-tile {
    margin-bottom: 18px;
    text-align: left;
  }
  .comp-foto-tile .form-group {
    margin-bottom: 0;
  }
  .comp-foto-tile .form-group > label {
    display: block;
    color: #ffffffc0;
    font-size: 0.82rem;
    font-weight: 600;
    margin-bottom: 4px;
    text-align: left;
  }
  .comp-foto-tile .form-group > small {
    color: #ffffff90 !important;
    font-size: 0.72rem !important;
    margin-bottom: 8px !important;
  }
  @media (max-width: 1024px) {
    .wrapper-datos { flex-wrap: wrap; }
    .side-form, .side-visual { flex: 0 0 100%; }
    .side-visual { height: 45vh; display: flex; }
  }
  @media (min-width: 1025px) {
    .wrapper-datos { overflow: hidden; }
    .side-visual { min-width: 0; overflow: hidden; }
  }
</style>

<main class="auth-page auth-page--split">
  <div class="wrapper-datos">
    <div class="side-form">
      <div class="container-form">
        <?php if ($logoComp !== ''): ?>
        <img src="<?= htmlspecialchars($logoComp, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" style="width: 140px; margin-bottom: 12px;">
        <?php endif; ?>
        <h2>Completa tu Perfil</h2>
        <p style="color: #ffffffb0; font-size: 0.95rem; margin: 4px 0 18px;">Ingresa tu DNI y el resto de datos para terminar de crear tu cuenta.</p>

        <div id="comp-error" class="comp-error" role="alert"></div>

        <form id="form-completar-registro" method="post" enctype="multipart/form-data" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="nombres" id="comp-nombres" value="<?= htmlspecialchars($compNombresActual, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="apellidos" id="comp-apellidos" value="<?= htmlspecialchars($compApellidosActual, ENT_QUOTES, 'UTF-8') ?>">

          <label class="comp-q__label" for="comp-dni">DNI</label>
          <div class="comp-dni-group">
            <div class="input-box">
              <i class="fas fa-id-card"></i>
              <input type="text" name="dni" id="comp-dni" maxlength="8" inputmode="numeric"
                     placeholder="8 dígitos" required autocomplete="off"
                     value="<?= htmlspecialchars($compDniActual, ENT_QUOTES, 'UTF-8') ?>"
                     <?= $compTieneDni ? 'readonly' : '' ?>>
            </div>
            <?php if (!$compTieneDni): ?>
            <button type="button" class="btn-consultar-dni-comp" id="comp-btn-dni" title="Consultar en RENIEC" aria-label="Consultar DNI">
              <i class="fas fa-search" aria-hidden="true"></i>
            </button>
            <?php endif; ?>
          </div>

          <label class="comp-q__label" for="comp-nombre-completo" style="margin-top:15px;">Apellidos y nombres</label>
          <div class="comp-nombre-group">
            <div class="input-box">
              <i class="fas fa-user"></i>
              <input type="text" id="comp-nombre-completo" readonly required
                     placeholder="<?= $compTieneDni ? '' : 'Consulte el DNI' ?>"
                     value="<?= htmlspecialchars($compNombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                     title="Datos según RENIEC">
            </div>
            <span class="comp-nombre-check<?= $compTieneDni && $compNombreCompleto !== '' ? ' is-visible' : '' ?>"
                  id="comp-nombre-check" title="DNI validado" aria-hidden="<?= $compTieneDni && $compNombreCompleto !== '' ? 'false' : 'true' ?>">
              <i class="fas fa-check" aria-hidden="true"></i>
            </span>
          </div>

          <label class="comp-q__label" for="comp-id-sexo">Sexo</label>
          <div class="input-box">
            <i class="fas fa-venus-mars"></i>
            <select name="id_sexo" id="comp-id-sexo" required>
              <option value="">Selecciona una opción</option>
              <?php foreach ($sexoOptions as $s): ?>
                <option value="<?= htmlspecialchars((string) $s['id_sexo'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $s['descripcion'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <label class="comp-q__label" for="comp-fecha-nac">Fecha de Nacimiento</label>
          <div class="input-box">
            <i class="fas fa-birthday-cake"></i>
            <input type="date" name="fecha_nacimiento" id="comp-fecha-nac" required
                   max="<?= htmlspecialchars(usuario_fecha_nacimiento_max_permitida(), ENT_QUOTES, 'UTF-8') ?>"
                   title="Debes ser mayor de <?= (int) usuario_edad_minima_registro() ?> años">
          </div>

          <?php if ($compRequiereCelular): ?>
          <label class="comp-q__label" for="comp-whatsapp">Celular / WhatsApp</label>
          <div class="input-box">
            <i class="fab fa-whatsapp"></i>
            <input type="tel" name="whatsapp" id="comp-whatsapp" maxlength="20" inputmode="numeric"
                   placeholder="Ej. 987654321" required autocomplete="tel"
                   title="Celular peruano de 9 dígitos">
          </div>
          <small class="comp-q__hint" style="display:block;margin:-6px 0 14px;text-align:left;">Obligatorio. Solo números, 9 dígitos que empiecen en 9.</small>
          <?php endif; ?>

          <div class="comp-q">
            <span class="comp-q__label">¿Naciste en Chincha?</span>
            <div class="comp-q__opts" role="radiogroup" aria-label="¿Naciste en Chincha?">
              <label><input type="radio" name="naciste_chincha" value="1" required> Sí</label>
              <label><input type="radio" name="naciste_chincha" value="0" required> No</label>
            </div>
          </div>

          <div class="comp-q">
            <span class="comp-q__label">¿Vives actualmente en Chincha?</span>
            <div class="comp-q__opts" role="radiogroup" aria-label="¿Vives actualmente en Chincha?">
              <label><input type="radio" name="vives_chincha" value="1" required> Sí</label>
              <label><input type="radio" name="vives_chincha" value="0" required> No</label>
            </div>
          </div>

          <div class="comp-distrito" id="comp-distrito-wrap" hidden>
            <div class="input-box">
              <i class="fas fa-map-marker-alt"></i>
              <select name="id_distrito" id="comp-id-distrito">
                <option value="">Distrito donde vives</option>
                <?php foreach ($distritosChincha as $d): ?>
                  <option value="<?= htmlspecialchars((string) $d['id_distrito'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $d['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="comp-q" id="comp-comunicaciones-wrap">
            <span class="comp-q__label">¿Autorizas el envío de comunicaciones comerciales o promocionales? (opcional)</span>
            <div class="comp-q__opts" role="radiogroup" aria-label="Comunicaciones comerciales o promocionales">
              <label><input type="radio" name="acepta_comunicaciones_comerciales" value="1" required> Sí, autorizo</label>
              <label><input type="radio" name="acepta_comunicaciones_comerciales" value="0" required> No autorizo</label>
            </div>
            <small class="comp-q__hint">Puedes elegir «No autorizo» y seguir usando tu cuenta. Solo enviaremos publicidad si autorizas. Los avisos del servicio (pedidos, seguridad, verificación) no dependen de esta opción. Puedes cambiarla después en Mi cuenta.</small>
          </div>

          <div class="comp-foto-tile">
            <?php
            admin_media_tile([
              'id' => 'comp-foto-perfil-file',
              'name' => 'foto',
              'label' => 'Foto de perfil (opcional)',
              'hint' => $compFotoPerfilUrl !== ''
                ? 'Foto tomada de tu cuenta de Google. Puedes cambiarla o dejarla así. WebP, JPG o PNG. Máx. 5 MB.'
                : 'Clic en el recuadro para elegir. WebP, JPG o PNG. Máx. 5 MB.',
              'wrapper_id' => 'comp-foto-perfil-media',
              'title' => 'Subir foto de perfil',
            ]);
            ?>
          </div>

          <button type="submit" class="btn-submit" id="btn-envio-completar">Continuar</button>
        </form>
      </div>
    </div>
    <div class="side-visual">
      <img src="<?= htmlspecialchars($imgVisual, ENT_QUOTES, 'UTF-8') ?>" alt="Banner Login">
    </div>
  </div>
</main>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const container = document.getElementById('comp-foto-perfil-media');
  const input = document.getElementById('comp-foto-perfil-file');
  const fotoActualUrl = <?= json_encode($compFotoPerfilUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  if (container && input && window.AdminMediaTile) {
    AdminMediaTile.bind(container, {
      onChange: function (file) {
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) {
          alert('La imagen supera 5 MB.');
          input.value = '';
          AdminMediaTile.clear(container);
          if (fotoActualUrl) {
            AdminMediaTile.update(container, fotoActualUrl, {
              urlPrefix: '/',
              emptyMarkers: ['default.jpg', 'default.webp', 'default.png', 'no-image', 'imagen-no-disponible'],
            });
          }
        }
      }
    });
    if (fotoActualUrl) {
      AdminMediaTile.update(container, fotoActualUrl, {
        urlPrefix: '/',
        emptyMarkers: ['default.jpg', 'default.webp', 'default.png', 'no-image', 'imagen-no-disponible'],
      });
    }
  }

  const form = document.getElementById('form-completar-registro');
  if (!form) return;

  const errorEl = document.getElementById('comp-error');
  const inputDni = document.getElementById('comp-dni');
  const btnDni = document.getElementById('comp-btn-dni');
  const inputNombres = document.getElementById('comp-nombres');
  const inputApellidos = document.getElementById('comp-apellidos');
  const inputNombreCompleto = document.getElementById('comp-nombre-completo');
  const nombreCheck = document.getElementById('comp-nombre-check');
  const dniYaGuardado = <?= $compTieneDni ? 'true' : 'false' ?>;
  const requiereCelular = <?= $compRequiereCelular ? 'true' : 'false' ?>;
  let dniConsultadoOk = dniYaGuardado && inputDni ? inputDni.value.trim() : null;

  const inputWhatsapp = document.getElementById('comp-whatsapp');
  if (inputWhatsapp) {
    inputWhatsapp.addEventListener('input', function () {
      inputWhatsapp.value = inputWhatsapp.value.replace(/\D+/g, '').slice(0, 15);
    });
  }

  function validarCelularCliente(raw) {
    let digits = String(raw || '').replace(/\D+/g, '');
    if (digits.length === 11 && digits.indexOf('51') === 0) {
      digits = digits.slice(2);
    }
    if (digits.length !== 9 || digits.charAt(0) !== '9') {
      return { ok: false, msg: 'Ingresa un celular peruano válido de 9 dígitos (ej. 987654321).' };
    }
    return { ok: true, digits: digits };
  }

  function setNombreCheckVisible(ok) {
    if (!nombreCheck) return;
    nombreCheck.classList.toggle('is-visible', !!ok);
    nombreCheck.setAttribute('aria-hidden', ok ? 'false' : 'true');
  }

  function showCompError(msg) {
    if (!errorEl) {
      alert(msg);
      return;
    }
    errorEl.textContent = msg;
    errorEl.style.display = 'block';
    requestAnimationFrame(function () {
      errorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }

  function hideCompError() {
    if (errorEl) {
      errorEl.textContent = '';
      errorEl.style.display = 'none';
    }
  }

  function titleCaseWords(s) {
    return String(s || '').toLowerCase().replace(/(^|\s|-)(\S)/g, function (_, a, b) {
      return a + b.toUpperCase();
    });
  }

  function syncNombreCompleto() {
    if (!inputNombreCompleto) return;
    const ape = (inputApellidos && inputApellidos.value.trim()) || '';
    const nom = (inputNombres && inputNombres.value.trim()) || '';
    inputNombreCompleto.value = (ape + ' ' + nom).trim();
  }

  function aplicarDatosReniec(data) {
    if (!data) return;
    let nombresRaw = (data.nombres || '').trim();
    const apPat = (data.apellido_paterno || '').trim();
    const apMat = (data.apellido_materno || '').trim();
    let apellidosRaw = [apPat, apMat].filter(Boolean).join(' ').trim();
    if (!nombresRaw && !apellidosRaw) {
      const completo = (data.nombre_completo || '').trim();
      if (completo) {
        const parts = completo.split(/\s+/).filter(Boolean);
        if (parts.length >= 3) {
          apellidosRaw = parts[0] + ' ' + parts[1];
          nombresRaw = parts.slice(2).join(' ');
        } else if (parts.length === 2) {
          apellidosRaw = parts[0];
          nombresRaw = parts[1];
        } else {
          nombresRaw = completo;
        }
      }
    }
    if (inputNombres) inputNombres.value = titleCaseWords(nombresRaw);
    if (inputApellidos) inputApellidos.value = titleCaseWords(apellidosRaw);
    syncNombreCompleto();
  }

  if (inputDni && !dniYaGuardado) {
    inputDni.addEventListener('input', function () {
      inputDni.value = inputDni.value.replace(/\D+/g, '').slice(0, 8);
      const actual = inputDni.value.trim();
      if (dniConsultadoOk !== null && actual !== dniConsultadoOk) {
        if (inputNombres) inputNombres.value = '';
        if (inputApellidos) inputApellidos.value = '';
        syncNombreCompleto();
        dniConsultadoOk = null;
        setNombreCheckVisible(false);
      }
    });
  }

  if (btnDni && inputDni) {
    btnDni.addEventListener('click', async function () {
      const dni = inputDni.value.trim();
      if (dni.length !== 8) {
        showCompError('Ingrese un DNI de 8 dígitos.');
        return;
      }
      hideCompError();
      const labelOriginal = btnDni.innerHTML;
      btnDni.disabled = true;
      btnDni.innerHTML = '...';
      if (inputNombreCompleto) inputNombreCompleto.placeholder = 'Consultando...';
      try {
        const resp = await fetch('/includes/api_dni.php?dni=' + encodeURIComponent(dni));
        let res;
        try {
          res = await resp.json();
        } catch (err) {
          showCompError('Respuesta inválida del servicio de DNI.');
          dniConsultadoOk = null;
          setNombreCheckVisible(false);
          return;
        }
        if (res.success && res.data) {
          aplicarDatosReniec(res.data);
          const nomOk = inputNombres && inputNombres.value.trim();
          const apeOk = inputApellidos && inputApellidos.value.trim();
          if (!nomOk || !apeOk) {
            showCompError('No se obtuvieron apellidos y nombres completos para este DNI.');
            if (inputNombres) inputNombres.value = '';
            if (inputApellidos) inputApellidos.value = '';
            syncNombreCompleto();
            dniConsultadoOk = null;
            setNombreCheckVisible(false);
          } else {
            dniConsultadoOk = dni;
            hideCompError();
            setNombreCheckVisible(true);
          }
        } else {
          showCompError(res.message || 'No se pudo obtener datos del DNI.');
          if (inputNombres) inputNombres.value = '';
          if (inputApellidos) inputApellidos.value = '';
          syncNombreCompleto();
          dniConsultadoOk = null;
          setNombreCheckVisible(false);
        }
      } catch (err) {
        showCompError('Error al consultar el DNI.');
        dniConsultadoOk = null;
        setNombreCheckVisible(false);
      } finally {
        btnDni.disabled = false;
        btnDni.innerHTML = labelOriginal;
        if (inputNombreCompleto) inputNombreCompleto.placeholder = 'Consulte el DNI';
      }
    });
  }

  const distritoWrap = document.getElementById('comp-distrito-wrap');
  const distritoSelect = document.getElementById('comp-id-distrito');
  function syncDistritoVisibility() {
    const vivesSi = form.querySelector('input[name="vives_chincha"][value="1"]');
    const show = !!(vivesSi && vivesSi.checked);
    if (distritoWrap) distritoWrap.hidden = !show;
    if (distritoSelect) {
      distritoSelect.required = show;
      if (!show) distritoSelect.value = '';
    }
  }
  form.querySelectorAll('input[name="vives_chincha"]').forEach(function (el) {
    el.addEventListener('change', syncDistritoVisibility);
  });
  syncDistritoVisibility();

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    hideCompError();

    const dniVal = inputDni ? inputDni.value.trim() : '';
    const nomVal = inputNombres ? inputNombres.value.trim() : '';
    const apeVal = inputApellidos ? inputApellidos.value.trim() : '';
    if (!dniYaGuardado && (nomVal === '' || apeVal === '' || dniConsultadoOk === null || dniVal !== dniConsultadoOk)) {
      showCompError('Debe consultar tu DNI con el botón de la lupa para poder validarlo.');
      return;
    }
    if (dniVal.length !== 8) {
      showCompError('Ingrese un DNI de 8 dígitos.');
      return;
    }

    const sexoEl = document.getElementById('comp-id-sexo');
    if (!sexoEl || !sexoEl.value) {
      showCompError('Selecciona tu sexo.');
      return;
    }

    const fechaInput = document.getElementById('comp-fecha-nac');
    if (!fechaInput || !fechaInput.value) {
      showCompError('Ingresa tu fecha de nacimiento.');
      return;
    }
    const maxFecha = fechaInput.getAttribute('max');
    if (maxFecha && fechaInput.value > maxFecha) {
      showCompError('Solo pueden registrarse personas mayores de <?= (int) usuario_edad_minima_registro() ?> años.');
      return;
    }

    if (requiereCelular) {
      const waVal = validarCelularCliente(inputWhatsapp ? inputWhatsapp.value : '');
      if (!waVal.ok) {
        showCompError(waVal.msg || 'Ingresa tu número de celular o WhatsApp.');
        if (inputWhatsapp) inputWhatsapp.focus();
        return;
      }
      if (inputWhatsapp) inputWhatsapp.value = waVal.digits;
    }

    if (!form.querySelector('input[name="naciste_chincha"]:checked')) {
      showCompError('Indica si naciste en Chincha.');
      return;
    }
    if (!form.querySelector('input[name="vives_chincha"]:checked')) {
      showCompError('Indica si vives actualmente en Chincha.');
      return;
    }
    const vivesSi = form.querySelector('input[name="vives_chincha"][value="1"]');
    if (vivesSi && vivesSi.checked) {
      const dist = document.getElementById('comp-id-distrito');
      if (!dist || !dist.value) {
        showCompError('Selecciona el distrito donde vives.');
        return;
      }
    }
    if (!form.querySelector('input[name="acepta_comunicaciones_comerciales"]:checked')) {
      showCompError('Indica si autorizas o no las comunicaciones comerciales.');
      return;
    }

    const btn = document.getElementById('btn-envio-completar');
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    const formData = new FormData(form);
    try {
      const res = await fetch('/models/completar_datos_registro_model.php', { method: 'POST', body: formData });
      const json = await res.json();
      if (json.ok) {
        window.location.href = json.redir || '/cuenta/';
      } else {
        showCompError(json.msg || 'No se pudo guardar.');
        btn.disabled = false;
        btn.textContent = 'Continuar';
      }
    } catch (err) {
      btn.disabled = false;
      btn.textContent = 'Continuar';
      showCompError('Error de conexión.');
    }
  });
});
</script>
