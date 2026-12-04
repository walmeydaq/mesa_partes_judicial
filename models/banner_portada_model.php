<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/banner_helper.php';

function getBannersPortadaPrincipal(PDO $pdo): array
{
    return banner_get_portada_principal($pdo);
}
