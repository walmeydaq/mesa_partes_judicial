<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/security_helper.php';
// completar_datos.php
security_session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

$usuario = $_SESSION['usuario'];
require_once 'core/config_load.php';

// Cargar opciones de sexo
$sexoOptions = [];
try {
    $stmtSexo = $pdo->query("SELECT id_sexo, descripcion FROM sexo ORDER BY descripcion ASC");
    $sexoOptions = $stmtSexo->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { error_log($e->getMessage()); }

$imgVisual = 'img/default_completar.png'; 
try {
    $stmtBanner = $pdo->prepare("SELECT url_imagen FROM banner WHERE estado = 'activo' AND ubicacion = 'login' LIMIT 1");
    $stmtBanner->execute();
    $resBanner = $stmtBanner->fetch(PDO::FETCH_ASSOC);
    if ($resBanner) $imgVisual = $resBanner['url_imagen'];
} catch (Exception $e) { error_log($e->getMessage()); }
?>

<?php include 'themes/'.THEME_NAME.'/header.php'; ?>

<style>
  main.auth-page { padding: 0 !important; margin: 0 !important; max-width: 100% !important; }
  .wrapper-datos { display: flex; width: 100%; min-height: 100vh; flex-wrap: nowrap; }
  .side-form { flex: 0 0 40%; background: #003d1c; color: #fff; display: flex; align-items: center; justify-content: center; padding: 40px; }
  .side-visual { flex: 0 0 60%; display: flex; align-items: stretch; background: #f4f4f4; overflow: hidden; }
  .side-visual img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .container-form { width: 100%; max-width: 380px; text-align: center; }
  .wrapper-datos .side-form .container-form h2 {
    color: #ffffff !important;
  }
  .input-box { position: relative; margin-bottom: 15px; text-align: left; }
  .input-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #003d1c; font-size: 1.1rem; z-index: 2; }
  .input-box input, .input-box select { width: 100%; padding: 14px 14px 14px 45px; border-radius: 12px; border: none; font-size: 1rem; box-sizing: border-box; }
  .input-box input[readonly] { background-color: #e9ecef; cursor: not-allowed; color: #495057; }
  .input-group-dni { display: flex; gap: 10px; margin-bottom: 15px; }
  .input-group-dni select { flex: 0 0 80px; padding: 14px; border-radius: 12px; border: none; }
  .input-group-dni input { flex: 1; padding: 14px; border-radius: 12px; border: none; }
  .btn-search-dni { background: #ffc107; color: #003d1c; border: none; border-radius: 12px; padding: 0 15px; cursor: pointer; font-weight: bold; }
  .btn-submit { width: 100%; padding: 15px; background: #ffc107; color: #003d1c; border: none; border-radius: 50px; font-weight: 700; cursor: pointer; font-size: 1.1rem; margin-top: 10px; }
  .btn-skip { display: inline-block; margin-top: 20px; color: #ffffffb0; text-decoration: none; font-size: 0.9rem; }
  #form-completar-datos .register-terms-wrap {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 18px;
    text-align: left;
  }
  #form-completar-datos .register-terms-wrap input[type='checkbox'] {
    margin-top: 4px;
    flex-shrink: 0;
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #ffc107;
  }
  #form-completar-datos .register-terms-wrap label.register-terms-label {
    font-size: 0.82rem;
    line-height: 1.45;
    color: #ffffff !important;
    cursor: pointer;
    margin: 0;
    font-weight: 400;
    display: block;
    flex: 1;
    min-width: 0;
  }
  #form-completar-datos .register-terms-wrap label.register-terms-label a {
    color: #ffc107 !important;
    font-weight: 600;
    text-decoration: underline;
  }
  #form-completar-datos .register-terms-wrap label.register-terms-label a:hover {
    color: #ffd54f !important;
  }
  @media (max-width: 1024px) { .wrapper-datos { flex-wrap: wrap; } .side-form, .side-visual { flex: 0 0 100%; } .side-visual { height: 35vh; } }
</style>

<main class="auth-page">
  <div class="wrapper-datos">
    <div class="side-form">
      <div class="container-form">
        <img src="<?= htmlspecialchars($webConfig['url_logo']) ?>" style="width: 140px; margin-bottom: 20px;">
        <h2 style="font-size: 2rem; margin: 0;">Bienvenido a <span style="color:#ffc107;">Elon</span></h2>
        <p style="color: #ffffffb0; margin: 10px 0 30px;">Completa tus datos para una experiencia personalizada.</p>

        <form id="form-completar-datos">
          <input type="hidden" name="action" value="update_profile">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

          <div class="input-group-dni">
            <select name="tipo_doc"><option value="DNI">DNI</option></select>
            <input type="text" name="dni" id="dni_input" placeholder="Nro Documento" required maxlength="8">
            <button type="button" id="btn-consulta-api" class="btn-search-dni"><i class="fas fa-search"></i></button>
          </div>

          <div class="input-box">
            <i class="fas fa-user"></i>
            <input type="text" name="nombres" id="res_nombres" placeholder="Nombres" required readonly>
          </div>

          <div class="input-box">
            <i class="fas fa-user"></i>
            <input type="text" name="apellidos" id="res_apellidos" placeholder="Apellidos" required readonly>
          </div>

          <div class="input-box">
            <i class="fab fa-whatsapp"></i>
            <input type="tel" name="telefono" placeholder="WhatsApp" required>
          </div>

          <div class="input-box">
            <i class="fas fa-venus-mars"></i>
            <select name="id_sexo" required>
                <option value="">Seleccionar Sexo...</option>
                <?php foreach($sexoOptions as $s): ?>
                    <option value="<?= $s['id_sexo'] ?>"><?= $s['descripcion'] ?></option>
                <?php endforeach; ?>
            </select>
          </div>

          <div class="input-box">
            <i class="fas fa-birthday-cake"></i>
            <input type="date" name="fecha_nacimiento" required>
          </div>

          <div class="register-terms-wrap">
            <input type="checkbox" id="reg-acepto-terminos" name="acepto_terminos" value="1">
            <label for="reg-acepto-terminos" class="register-terms-label">
              Acepto los <a href="terminos.php" target="_blank" rel="noopener noreferrer">Términos de servicio</a>
              y la <a href="privacidad.php" target="_blank" rel="noopener noreferrer">Política de privacidad</a>
              de <?= htmlspecialchars($webConfig['titulo_web'] ?? 'Elon', ENT_QUOTES, 'UTF-8') ?>.
            </label>
          </div>

          <button type="submit" class="btn-submit" id="btn-envio">Continuar</button>
        </form>
        <a href="/cuenta" class="btn-skip">Omitir por ahora</a>
      </div>
    </div>
    <div class="side-visual"><img src="<?= htmlspecialchars($imgVisual) ?>" alt="Banner Elon"></div>
  </div>
</main>

<script>
// Función Formato Título
function formatTitleCase(str) {
    if (!str) return '';
    return str.toLowerCase().split(' ').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
}

// Lógica API DNI
document.getElementById('btn-consulta-api').addEventListener('click', async () => {
    const dni = document.getElementById('dni_input').value;
    const btn = document.getElementById('btn-consulta-api');
    if (dni.length !== 8) return alert("DNI inválido");
    
    btn.disabled = true;
    try {
        const res = await fetch(`includes/api_dni.php?dni=${dni}`);
        const data = await res.json();
        if (data.success) {
            document.getElementById('res_nombres').value = formatTitleCase(data.data.nombres);
            document.getElementById('res_apellidos').value = formatTitleCase(`${data.data.apellido_paterno} ${data.data.apellido_materno}`);
        } else { alert(data.message); }
    } catch (e) { console.error(e); } finally { btn.disabled = false; }
});

// Lógica GUARDAR DATOS (Esto es lo que faltaba)
document.getElementById('form-completar-datos').addEventListener('submit', async (e) => {
    e.preventDefault();
    const aceptoTerminos = document.getElementById('reg-acepto-terminos');
    if (!aceptoTerminos || !aceptoTerminos.checked) {
        alert('Debes aceptar los Términos de servicio y la Política de privacidad para continuar.');
        return;
    }

    const btn = document.getElementById('btn-envio');
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    const formData = new FormData(e.target);
    try {
        const res = await fetch('models/usuario_panel_datos.php', { method: 'POST', body: formData });
        const json = await res.json();
        if(json.ok) {
            window.location.href = '/cuenta'; 
        } else {
            alert(json.msg);
            btn.disabled = false;
            btn.textContent = 'Continuar';
        }
    } catch(err) {
        btn.disabled = false;
        btn.textContent = 'Continuar';
    }
});
</script>
<?php include 'themes/'.THEME_NAME.'/footer.php'; ?>