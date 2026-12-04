<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
// models/banner_pie_model.php

function getBannersPie($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM banner WHERE estado = 'activo' AND ubicacion = 'pie_pagina' ORDER BY orden ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error en banner_pie_model: " . $e->getMessage());
        return [];
    }
}