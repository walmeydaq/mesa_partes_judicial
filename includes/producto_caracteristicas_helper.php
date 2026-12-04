<?php
declare(strict_types=1);

/**
 * Normaliza una opción de característica (string legacy u objeto).
 *
 * @return array{etiqueta:string,precio_extra:float}
 */
function producto_caracteristica_opcion_normalizar(mixed $op): array
{
    if (is_array($op)) {
        $etiqueta = trim((string) ($op['etiqueta'] ?? ''));
        $precio = (float) ($op['precio_extra'] ?? 0);
        return [
            'etiqueta' => $etiqueta,
            'precio_extra' => $precio >= 0 ? round($precio, 2) : 0.0,
        ];
    }
    return [
        'etiqueta' => trim((string) $op),
        'precio_extra' => 0.0,
    ];
}

/**
 * Suma importes adicionales de opciones seleccionadas según BD (no confía en precios del cliente).
 */
function producto_caracteristicas_extras_total(PDO $pdo, int $idProducto, ?string $opcionesJson): float
{
    if ($opcionesJson === null || trim($opcionesJson) === '') {
        return 0.0;
    }

    $decoded = json_decode($opcionesJson, true);
    if (!is_array($decoded) || empty($decoded)) {
        return 0.0;
    }

    $idsCar = [];
    foreach ($decoded as $idCarRaw => $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $idCar = (int) $idCarRaw;
        if ($idCar > 0) {
            $idsCar[] = $idCar;
        }
    }
    if (empty($idsCar)) {
        return 0.0;
    }

    $idsUnicos = array_values(array_unique($idsCar));
    $ph = implode(',', array_fill(0, count($idsUnicos), '?'));

    $stmtCar = $pdo->prepare(
        "SELECT id_caracteristica, tipo
           FROM producto_caracteristica
          WHERE id_producto = ? AND id_caracteristica IN ($ph)"
    );
    $stmtCar->execute(array_merge([$idProducto], $idsUnicos));
    $carInfo = [];
    foreach ($stmtCar->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $carInfo[(int) $row['id_caracteristica']] = (string) $row['tipo'];
    }
    if (empty($carInfo)) {
        return 0.0;
    }

    $stmtOp = $pdo->prepare(
        'SELECT etiqueta, precio_extra
           FROM producto_caracteristica_opcion
          WHERE id_caracteristica = ?'
    );

    $total = 0.0;

    foreach ($decoded as $idCarRaw => $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $idCar = (int) $idCarRaw;
        if ($idCar <= 0 || !isset($carInfo[$idCar])) {
            continue;
        }
        $tipo = $carInfo[$idCar];
        if ($tipo === 'parrafo') {
            continue;
        }

        $etiquetas = [];
        if ($tipo === 'casillas') {
            $vals = $entry['valores'] ?? [];
            if (!is_array($vals)) {
                continue;
            }
            foreach ($vals as $v) {
                $t = trim((string) $v);
                if ($t !== '') {
                    $etiquetas[] = $t;
                }
            }
        } else {
            $t = trim((string) ($entry['valor'] ?? ''));
            if ($t !== '') {
                $etiquetas[] = $t;
            }
        }
        if (empty($etiquetas)) {
            continue;
        }

        $stmtOp->execute([$idCar]);
        $precioPorEtiqueta = [];
        foreach ($stmtOp->fetchAll(PDO::FETCH_ASSOC) as $opRow) {
            $precioPorEtiqueta[(string) $opRow['etiqueta']] = (float) ($opRow['precio_extra'] ?? 0);
        }

        foreach ($etiquetas as $et) {
            if (isset($precioPorEtiqueta[$et])) {
                $total += max(0.0, (float) $precioPorEtiqueta[$et]);
            }
        }
    }

    return round($total, 2);
}
