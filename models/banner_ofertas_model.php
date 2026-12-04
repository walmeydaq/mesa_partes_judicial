<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
// models/banner_ofertas_model.php

function getBannersOfertas($pdo) {
    try {
        // Selecciona banners activos de la ubicación 'ofertas'
        $stmt = $pdo->prepare("SELECT * FROM banner WHERE estado = 'activo' AND ubicacion = 'ofertas' ORDER BY orden ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error en banner_ofertas_model: " . $e->getMessage());
        return [];
    }
}