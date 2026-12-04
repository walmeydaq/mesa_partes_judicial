<?php
declare(strict_types=1);

/**
 * Paginación reutilizable para modelos del admin.
 *
 * Uso:
 *   require_once __DIR__ . '/../../../includes/pagination_helper.php'; // desde admin/modules/foo/models/
 *   $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int)$_GET['per_page'] : null);
 *   $meta = admin_pagination_meta((int)($_GET['page'] ?? 1), $per, $totalItems);
 *   // $meta['offset'], $meta['per_page'] en LIMIT ? OFFSET ? con enteros validados.
 */

/**
 * @param list<int> $allowed
 */
function admin_pagination_allowed_per_page(?int $requested, array $allowed = [15, 25, 50, 100]): int
{
    $default = $allowed[0] ?? 15;
    if ($requested === null || $requested <= 0) {
        return $default;
    }
    return in_array($requested, $allowed, true) ? $requested : $default;
}

/**
 * @return array{page:int,per_page:int,offset:int,total_pages:int,total_items:int}
 */
function admin_pagination_meta(int $page, int $perPage, int $totalItems): array
{
    $perPage = max(1, $perPage);
    $totalItems = max(0, $totalItems);
    $totalPages = $totalItems > 0 ? (int) ceil($totalItems / $perPage) : 1;
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;

    return [
        'page' => $page,
        'per_page' => $perPage,
        'offset' => $offset,
        'total_pages' => $totalPages,
        'total_items' => $totalItems,
    ];
}
