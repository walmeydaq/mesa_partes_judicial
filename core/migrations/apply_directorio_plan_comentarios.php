<?php
declare(strict_types=1);

/**
 * Migración idempotente: agrega clave comentarios a caracteristicas_json de cada plan.
 * Defaults: gratuito=false; basico/total/otros=true (si la clave aún no existe).
 * Uso: php core/migrations/apply_directorio_plan_comentarios.php
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';
require_once __DIR__ . '/../../includes/directorio_plan_helper.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

try {
    $rows = $pdo->query(
        'SELECT id_plan, slug, caracteristicas_json FROM directorio_plan'
    )->fetchAll(PDO::FETCH_ASSOC);

    $updated = 0;
    $skipped = 0;
    $up = $pdo->prepare(
        'UPDATE directorio_plan SET caracteristicas_json = ? WHERE id_plan = ?'
    );

    foreach ($rows as $row) {
        $idPlan = (int) ($row['id_plan'] ?? 0);
        $slug = strtolower(trim((string) ($row['slug'] ?? '')));
        $raw = $row['caracteristicas_json'] ?? null;
        $features = [];
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $features = $decoded;
            }
        }

        if (array_key_exists('comentarios', $features)) {
            $skipped++;
            continue;
        }

        $defaults = directorio_plan_caracteristicas_defaults($slug !== '' ? $slug : 'total');
        $features['comentarios'] = !empty($defaults['comentarios']);

        $json = json_encode($features, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('No se pudo codificar caracteristicas_json para id_plan=' . $idPlan);
        }
        $up->execute([$json, $idPlan]);
        $updated++;
    }

    if (function_exists('cache_invalidate_directorio_listar')) {
        cache_invalidate_directorio_listar();
    }
    if (function_exists('cache_delete')) {
        cache_delete('directorio_planes:v1');
        cache_delete('directorio_planes:v2');
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Característica comentarios aplicada a planes',
        'updated' => $updated,
        'skipped' => $skipped,
    ], JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    exit(1);
}
