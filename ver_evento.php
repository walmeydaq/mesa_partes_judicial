<?php

require_once __DIR__ . '/includes/security_helper.php';
// ver_evento.php

// 1. Iniciar sesión y conexión
security_session_start();

// Rutas a tus archivos de configuración
require_once 'core/db.php';
require_once 'models/evento.php'; 

// 2. Obtener datos del evento
$codigo = $_GET['cod'] ?? '';
$evento = null;
$regalos = [];
$error = '';

if ($codigo) {
    try {
        $evento = obtenerEventoPorCodigo($pdo, $codigo);
        if ($evento) {
            $regalos = obtenerRegalosPublicos($pdo, $evento['id_evento']);
        } else {
            $error = "El evento no existe o ha sido eliminado.";
        }
    } catch (Exception $e) {
        $error = "Error al cargar el evento.";
    }
} else {
    $error = "Enlace incorrecto.";
}

// 3. Generar URL actual para redirecciones
$actual_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

require_once __DIR__ . '/includes/seo_helper.php';
$seoVerTitle = $evento ? (string) $evento['titulo'] : 'Evento no encontrado';
$seoVerDescription = $evento
    ? mb_substr(strip_tags((string) ($evento['descripcion'] ?? $evento['titulo'] ?? '')), 0, 155, 'UTF-8')
    : 'Celebración privada no encontrada.';
$seoVerImage = '';
if ($evento) {
    $imgSeo = 'img/eventos/default.jpg';
    if (!empty($evento['url_imagen_portada'])) {
        $imgSeo = (string) $evento['url_imagen_portada'];
    } else {
        $sexoEvento = !empty($evento['id_sexo']) ? $evento['id_sexo'] : 'M';
        if ($sexoEvento === 'F' && !empty($evento['url_imagen_f'])) {
            $imgSeo = (string) $evento['url_imagen_f'];
        } elseif (!empty($evento['url_imagen_m'])) {
            $imgSeo = (string) $evento['url_imagen_m'];
        }
    }
    if (preg_match('#^[a-zA-Z0-9_./-]+$#', $imgSeo)) {
        $seoVerImage = seo_absolute_url($imgSeo, seo_base_url());
    }
}
$seoVerCanonical = $actual_link;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($seoVerTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($seoVerDescription, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($seoVerCanonical, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($seoVerTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($seoVerDescription, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($seoVerImage !== ''): ?>
    <meta property="og:image" content="<?= htmlspecialchars($seoVerImage, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= htmlspecialchars($seoVerCanonical, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_PE">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($seoVerTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($seoVerDescription, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($seoVerImage !== ''): ?>
    <meta name="twitter:image" content="<?= htmlspecialchars($seoVerImage, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles/eventos.css?v=<?= time() ?>"> 
</head>
<body class="public-event-body">

<?php if ($error): ?>
    <div style="height:100vh; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:20px;">
        <i class="fas fa-heart-broken" style="font-size:3rem; color:#e63946; margin-bottom:20px;"></i>
        <h2 style="color:#2d3748;"><?= $error ?></h2>
        <a href="index.php" style="margin-top:20px; color:#457b9d; font-weight:600; text-decoration:none;">Ir a la página principal</a>
    </div>
    <?php else: 
        $imgPortada = 'img/eventos/default.jpg';
        if (!empty($evento['url_imagen_portada'])) {
            $imgPortada = $evento['url_imagen_portada'];
        } 
        else {
            $sexoEvento = !empty($evento['id_sexo']) ? $evento['id_sexo'] : 'M';
            if ($sexoEvento === 'F' && !empty($evento['url_imagen_f'])) {
                $imgPortada = $evento['url_imagen_f'];
            } elseif (!empty($evento['url_imagen_m'])) {
                $imgPortada = $evento['url_imagen_m'];
            }
        }
        $imgPortada = preg_match('#^[a-zA-Z0-9_./-]+$#', $imgPortada) ? $imgPortada : 'img/eventos/default.jpg';
    ?>

    <header class="event-hero" style="background-image: url('<?= htmlspecialchars($imgPortada, ENT_QUOTES, 'UTF-8') ?>');">
        <div class="hero-content">
            <span class="hero-tag"><?= htmlspecialchars($evento['nombre_tipo'] ?? 'Evento Especial') ?></span>
            <h1 class="event-title"><?= htmlspecialchars($evento['titulo']) ?></h1>
            
            <p class="event-date">
                <i class="far fa-calendar-alt"></i> 
                <?php 
                    // Fecha en Español
                    $timestamp = strtotime($evento['fecha_evento']);
                    $meses = [
                        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                    ];
                    $dia = date('d', $timestamp);
                    $mesIndex = date('n', $timestamp);
                    $anio = date('Y', $timestamp);
                    
                    echo "$dia de " . $meses[$mesIndex] . ", $anio";
                ?>
            </p>
            
            <div id="countdown" class="countdown-box">
                </div>
        </div>
    </header>

    <main class="event-container">
        
        <section class="event-welcome-card">
            <h3 style="margin-top:0; color:#2d3748; font-weight:700; margin-bottom:15px;">¡Bienvenidos a mi evento!</h3>
            <p class="welcome-text">
                <?= nl2br(htmlspecialchars($evento['descripcion'] ?? $evento['mensaje_bienvenida'] ?? 'Gracias por acompañarme en este momento importante.')) ?>
            </p>
            
            <?php if(!empty($evento['fecha_entrega'])): ?>
                <div style="margin-top:25px; display:inline-block; background:#f7fafc; padding:8px 16px; border-radius:20px; font-size:0.9rem; color:#718096; border:1px solid #edf2f7;">
                    <i class="fas fa-truck" style="margin-right:5px;"></i> Fecha Límite para la entrega de los regalos: <strong><?= date('d/m/Y', strtotime($evento['fecha_entrega'])) ?></strong>
                </div>
            <?php endif; ?>

            <div style="margin-top: 30px; border-top: 1px solid #f0f0f0; padding-top: 20px;">
                <p style="margin: 5px 0; color: #2d3748; font-size: 1rem;">
                    <i class="fas fa-user-circle" style="margin-right: 5px; color: var(--evt-primary);"></i> 
                    Organizado por: <strong><?= htmlspecialchars($evento['nombres'] . ' ' . $evento['apellidos']) ?></strong>
                </p>
                
                <p style="margin: 8px 0 0 0; font-size: 0.9rem; color: #718096;">
                    Código Evento: <span style="font-family: 'Courier New', monospace; background: #f7fafc; padding: 3px 10px; border-radius: 6px; border: 1px solid #e2e8f0; color: #4a5568; letter-spacing: 1px; font-weight: 600;"><?= htmlspecialchars($evento['codigo_corto']) ?></span>
                </p>
                
                <p style="margin: 8px 0 0 0; font-size: 0.9rem; color: #718096;">
                    <i class="fas <?= ($evento['privacidad'] === 'privado') ? 'fa-lock' : 'fa-globe' ?>" style="margin-right: 5px; width: 14px; text-align: center;"></i> 
                    Privacidad: <strong><?= ucfirst($evento['privacidad']) ?></strong>
                </p>
            </div>

        </section>

        <section>
            <h2 style="text-align:center; margin-bottom:30px; color:#2d3748; font-weight:700;">
                <i class="fas fa-gift" style="color:var(--evt-primary);"></i> Lista de Regalos Deseados
            </h2>
            
            <div class="public-gifts-grid">
                <?php foreach ($regalos as $prod): 
                    // USO DEL CALCULO REAL (Excluyendo rechazados)
                    $solicitada = (int)$prod['cantidad_solicitada'];
                    $regaladaReal = isset($prod['cantidad_regalada_real']) ? (int)$prod['cantidad_regalada_real'] : (int)$prod['cantidad_regalada'];
                    
                    // Lógica de bloqueo
                    $isCompleto = ($regaladaReal >= $solicitada);
                    $isBloqueado = $isCompleto; 

                    // Calculamos disponible para el modal
                    $disponible = max(0, $solicitada - $regaladaReal);

                    $classCard = $isBloqueado ? 'gift-card-public reserved' : 'gift-card-public';
                ?>
                <div class="<?= $classCard ?>">
                    
                    <?php if($isCompleto): ?>
                        <div class="gift-ribbon">REGALADO</div>
                    <?php endif; ?>
                    
                    <div class="gift-public-img">
                        <?php if($isBloqueado): ?>
                            <span class="gift-badge"><i class="fas fa-check"></i> Reservado</span>
                        <?php endif; ?>
                        <img src="<?= htmlspecialchars($prod['url_imagen']) ?>" alt="<?= htmlspecialchars($prod['nombre']) ?>" loading="lazy">
                    </div>
                    
                    <div class="gift-public-info">
                        <div class="gift-public-title"><?= htmlspecialchars($prod['nombre']) ?></div>
                        <div class="gift-public-price">S/ <?= number_format($prod['precio'], 2) ?></div>
                        
                        <?php if($solicitada > 1): ?>
                            <div style="font-size: 0.85rem; color: #666; margin-bottom: 8px; font-weight: 500;">
                                <i class="fas fa-gifts" style="color: var(--evt-primary);"></i> 
                                Regalados: <span><?= $regaladaReal ?></span> / <span><?= $solicitada ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($isBloqueado): ?>
                            <button class="btn-reservar" disabled style="opacity: 0.7; cursor: not-allowed;">
                                Regalado
                            </button>

                        <?php elseif (!isset($_SESSION['usuario'])): ?>
                            <a href="login.php?redir=<?= urlencode($actual_link) ?>" class="btn-reservar" style="text-decoration:none; display:block; text-align:center; font-size: 0.85rem; padding: 10px 5px; box-sizing: border-box;">
                                Para reservar debes ingresar
                            </a>

                        <?php else: ?>
                    <button type="button" class="btn-reservar" data-reserva-action="abrir" data-id-producto="<?= (int) $prod['id_producto'] ?>" data-nombre="<?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>" data-solicitada="<?= (int) $solicitada ?>" data-disponible="<?= (int) $disponible ?>">
                                Reservar Regalo
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if(empty($regalos)): ?>
                    <div style="grid-column: 1/-1; text-align:center; padding:40px; color:#aaa;">
                        <i class="far fa-folder-open" style="font-size:2rem; margin-bottom:10px;"></i>
                        <p>La lista de regalos está vacía por el momento.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

    </main>

    <footer style="text-align:center; padding:30px 20px; color:#a0aec0; font-size:0.85rem; border-top:1px solid #eee; margin-top:50px;">
        <p>&copy; <?= date('Y') ?> SISMYPE <br>Todos los derechos reservados.</p>
    </footer>

    <div id="modal-reserva" class="modal-overlay">
        <div class="modal-content-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3 style="margin:0; font-size:1.2rem;">Confirmar Reserva</h3>
                <button type="button" data-modal-close="modal-reserva" style="background:none; border:none; font-size:1.5rem; cursor:pointer; color:#718096;">&times;</button>
            </div>
            
            <p style="margin-bottom:20px; color:#4a5568;">
                Vas a reservar: <br>
                <strong id="modal-prod-name" style="color:var(--evt-primary); font-size:1.1rem;"></strong>
            </p>
            
            <?php if(isset($_SESSION['usuario'])): ?>
                <form id="form-reservar">
                    <input type="hidden" name="accion" value="reservar_regalo">
                    <input type="hidden" name="id_evento" value="<?= $evento['id_evento'] ?>">
                    <input type="hidden" name="id_producto" id="modal-id-producto">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    
                    <div id="box-cantidad-reserva" style="margin-bottom:15px; display:none;">
                        <label style="display:block; font-size:0.9rem; margin-bottom:5px; font-weight:600; color:#2d3748;">
                            ¿Cuántos deseas reservar? <span id="label-max-disp" style="font-weight:400; color:#718096; font-size:0.8rem;"></span>
                        </label>
                        <input type="number" name="cantidad_reserva" id="input-cantidad-reserva" class="form-control" value="1" min="1" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                    </div>

                    <div style="margin-bottom:15px;">
                        <label style="display:block; font-size:0.9rem; margin-bottom:5px; font-weight:600;">Dedicatoria (Opcional)</label>
                        <textarea name="dedicatoria" rows="3" class="form-control" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-family:inherit; resize:none;" placeholder="Escribe un mensaje bonito para el organizador..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-reservar" style="background:var(--evt-primary);">Confirmar Reserva</button>
                </form>
            <?php else: ?>
                <a href="login.php?redir=<?= urlencode($actual_link) ?>" class="btn-reservar" style="text-decoration:none; display:block; text-align:center; font-size: 0.85rem; padding: 10px 5px; box-sizing: border-box;">
                    Para reservar debes ingresar
                </a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // 1. CUENTA REGRESIVA
        const fechaEvento = new Date("<?= $evento['fecha_evento'] ?>T00:00:00").getTime();
        
        function actualizarReloj() {
            const ahora = new Date().getTime();
            const distancia = fechaEvento - ahora;

            if (distancia < 0) {
                document.getElementById("countdown").innerHTML = "<div class='countdown-item' style='width:100%; min-width:auto;'><span class='countdown-number'>¡Es Hoy!</span></div>";
                return;
            }

            const dias = Math.floor(distancia / (1000 * 60 * 60 * 24));
            const horas = Math.floor((distancia % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutos = Math.floor((distancia % (1000 * 60 * 60)) / (1000 * 60));
            const segundos = Math.floor((distancia % (1000 * 60)) / 1000);

            document.getElementById("countdown").innerHTML = `
                <div class="countdown-item"><span class="countdown-number">${dias}</span><span class="countdown-label">Días</span></div>
                <div class="countdown-item"><span class="countdown-number">${horas}</span><span class="countdown-label">Hrs</span></div>
                <div class="countdown-item"><span class="countdown-number">${minutos}</span><span class="countdown-label">Min</span></div>
                <div class="countdown-item"><span class="countdown-number">${segundos}</span><span class="countdown-label">Seg</span></div>
            `;
        }
        setInterval(actualizarReloj, 1000);
        actualizarReloj();

        // 2. MODAL
        const modal = document.getElementById('modal-reserva');
        
        // Modificado para aceptar cantidades
        function abrirModalReserva(id, nombre, solicitada, disponible) {
            document.getElementById('modal-id-producto').value = id;
            document.getElementById('modal-prod-name').textContent = nombre;
            
            const boxCant = document.getElementById('box-cantidad-reserva');
            const inputCant = document.getElementById('input-cantidad-reserva');
            const labelMax = document.getElementById('label-max-disp');
            
            // Si la cantidad solicitada (meta total) es mayor a 1, mostramos el selector
            if (solicitada > 1) {
                boxCant.style.display = 'block';
                inputCant.max = disponible;
                inputCant.value = 1; // Resetear a 1
                labelMax.textContent = '(Máx. disponible: ' + disponible + ')';
            } else {
                boxCant.style.display = 'none';
                inputCant.value = 1; 
            }

            modal.style.display = 'flex';
        }

        function cerrarModal() {
            modal.style.display = 'none';
        }

        document.querySelectorAll('[data-reserva-action="abrir"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                abrirModalReserva(
                    parseInt(btn.getAttribute('data-id-producto') || '0', 10),
                    btn.getAttribute('data-nombre') || '',
                    parseInt(btn.getAttribute('data-solicitada') || '1', 10),
                    parseInt(btn.getAttribute('data-disponible') || '1', 10)
                );
            });
        });

        document.querySelector('[data-modal-close="modal-reserva"]')?.addEventListener('click', cerrarModal);

        modal.addEventListener('click', (e) => {
            if (e.target === modal) cerrarModal();
        });

        // 3. ENVIAR FORMULARIO
        const form = document.getElementById('form-reservar');
        if(form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = form.querySelector('button[type="submit"]');
                const originalText = btn.innerHTML;
                btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

                const fd = new FormData(form);

                try {
                    const res = await fetch('models/evento.php', { method: 'POST', body: fd });
                    const json = await res.json();

                    if(json.ok) {
                        alert("¡Reserva Exitosa! " + json.msg);
                        location.reload(); 
                    } else {
                        if(json.msg === 'FaltaTelefono') {
                            if(confirm("Necesitamos tu número de celular para coordinar la entrega. ¿Ir a tu perfil para agregarlo?")) {
                                window.location.href = '/cuenta';
                            }
                        } else {
                            alert("Error: " + json.msg);
                        }
                    }
                } catch(err) {
                    console.error(err);
                    alert("Error de conexión con el servidor.");
                }
                
                btn.disabled = false; btn.innerHTML = originalText;
            });
        }
    </script>
<?php endif; ?>
</body>
</html>