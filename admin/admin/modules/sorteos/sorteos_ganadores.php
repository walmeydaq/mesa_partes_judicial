<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    require_once __DIR__ . '/../../includes/media_tile_helper.php';
    include '../../includes/head_setup.php';
    $id_sorteo = (int)($_GET['id'] ?? 0);
    if ($id_sorteo <= 0) {
        header('Location: /admin/sorteos');
        exit;
    }
    $stmt = $pdo->prepare("SELECT titulo, token_unico FROM sorteos WHERE id_sorteo = ?");
    $stmt->execute([$id_sorteo]);
    $sorteoInfo = $stmt->fetch();
    if (!$sorteoInfo) {
        header('Location: /admin/sorteos');
        exit;
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ganadores - <?= htmlspecialchars($sorteoInfo['titulo']) ?></title>
    <style>
        .grid-ganadores { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin-top: 20px; }
        .card-ganador { background: #fff; border-radius: 8px; border: 1px solid var(--admin-border); overflow: hidden; position: relative; box-shadow: var(--admin-shadow); }
        .card-ganador img { width: 100%; height: 200px; object-fit: cover; display: block; }
        .btn-del-foto { position: absolute; top: 10px; right: 10px; background: var(--admin-danger); color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; }
        .token-badge { display: block; padding: 8px; background: #f8fafc; font-size: 0.8rem; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'sorteos'; include '../../includes/sidebar.php'; ?>
        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <a href="/admin/sorteos" class="btn secondary"><i class="fas fa-arrow-left"></i> Volver</a>
                    <h1>Ganadores: <?= htmlspecialchars($sorteoInfo['titulo']) ?></h1>
                    <p class="admin-subtitle">Token del sorteo: <strong><?= $sorteoInfo['token_unico'] ?></strong></p>
                </div>
                
            </header>

            <section class="admin-content">
                <div class="admin-panel" id="panel-form-ganadores">
                    <div class="panel-header"><h2>Subir Nueva Foto</h2></div>
                    <form id="form-ganadores" class="panel-form" enctype="multipart/form-data">
                        <input type="hidden" name="id_sorteo" value="<?= $id_sorteo ?>">
                        <fieldset class="form-section">
                            <legend>Imagen del ganador</legend>
                            <div class="form-row">
                                <div class="form-group">
                                    <?php admin_media_tile([
                                        'id' => 'ganador-foto',
                                        'name' => 'foto',
                                        'label' => 'Foto del ganador',
                                        'hint' => 'Formato JPG, PNG o WebP. Clic en el recuadro para elegir archivo.',
                                        'wrapper_id' => 'ganador-foto-media',
                                        'required' => true,
                                    ]); ?>
                                </div>
                            </div>
                        </fieldset>
                        <div class="form-actions" style="justify-content:flex-start;">
                            <button type="submit" class="btn primary"><i class="fas fa-upload"></i> Subir foto</button>
                        </div>
                    </form>
                </div>

                <div class="admin-panel" style="margin-top:20px;">
                    <div class="panel-header"><h2>Galería de Ganadores</h2></div>
                    <div id="listado-ganadores" class="grid-ganadores"></div>
                </div>
            </section>
        </main>
    </div>
    <script src="<?= autoVer('js/sorteos_ganadores.js') ?>" defer></script>
</body>
</html>
