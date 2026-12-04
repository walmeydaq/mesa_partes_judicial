<?php
declare(strict_types=1);
require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$pdo->exec('DELETE FROM menus_portal WHERE id_menu IN (15, 16, 17, 18, 19, 20, 21)');

$menus = [
    'catalogo' => 'Catálogo',
    'contacto' => 'Contáctanos',
    'guia_turistica' => 'Guía Turística',
    'suscribe_afiliado' => 'Afíliate',
];
$stmt = $pdo->prepare('UPDATE menus_portal SET nombre = ? WHERE seccion = ?');
foreach ($menus as $seccion => $nombre) {
    $stmt->execute([$nombre, $seccion]);
}

$pdo->exec("UPDATE directorio_rubro SET nombre = 'Diversión' WHERE slug = 'diversion'");
$pdo->exec("UPDATE menus_admin SET nombre = 'Guía Turística' WHERE current_page = 'guia_turistica'");
$pdo->exec("UPDATE menus_admin SET nombre = 'Contenido Páginas' WHERE current_page = 'contenido_pagina'");

echo json_encode([
    'ok' => true,
    'guia' => $pdo->query("SELECT nombre FROM menus_portal WHERE seccion='guia_turistica'")->fetchColumn(),
    'rubro' => $pdo->query("SELECT nombre FROM directorio_rubro WHERE slug='diversion'")->fetchColumn(),
], JSON_UNESCAPED_UNICODE);
