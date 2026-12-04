<?php
declare(strict_types=1);

/**
 * Migración idempotente: plan gratuito con perfil_publico = true.
 * Uso: php core/migrations/apply_directorio_gratuito_perfil_publico.php
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

try {
    $st = $pdo->prepare(
        'SELECT id_plan, caracteristicas_json FROM directorio_plan WHERE slug = ? LIMIT 1'
    );
    $st->execute(['gratuito']);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode([
            'ok' => true,
            'msg' => 'Plan gratuito no existe; nada que actualizar',
            'updated' => false,
        ], JSON_UNESCAPED_UNICODE) . "\n";
        exit(0);
    }

    $raw = $row['caracteristicas_json'] ?? null;
    $features = [];
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $features = $decoded;
        }
    }

    if (!empty($features['perfil_publico'])) {
        if (function_exists('cache_invalidate_directorio_listar')) {
            cache_invalidate_directorio_listar();
        }
        echo json_encode([
            'ok' => true,
            'msg' => 'Plan gratuito ya tenía perfil_publico activo',
            'updated' => false,
        ], JSON_UNESCAPED_UNICODE) . "\n";
        exit(0);
    }

    $features['perfil_publico'] = true;
    $json = json_encode($features, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('No se pudo codificar caracteristicas_json');
    }

    $up = $pdo->prepare(
        'UPDATE directorio_plan SET caracteristicas_json = ? WHERE id_plan = ?'
    );
    $up->execute([$json, (int) $row['id_plan']]);

    if (function_exists('cache_invalidate_directorio_listar')) {
        cache_invalidate_directorio_listar();
    }
    if (function_exists('cache_delete')) {
        cache_delete('directorio_planes:v1');
        cache_delete('directorio_planes:v2');
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'perfil_publico activado en plan gratuito',
        'updated' => true,
        'id_plan' => (int) $row['id_plan'],
    ], JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    exit(1);
}
