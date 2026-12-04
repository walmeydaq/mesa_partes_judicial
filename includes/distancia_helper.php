<?php
declare(strict_types=1);

/**
 * Helper de cálculo de distancia geográfica.
 * Usa la fórmula de Haversine para evitar dependencias externas.
 */

/**
 * Distancia en kilómetros entre dos puntos lat/lon.
 */
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float {
    if ($lat1 == 0.0 && $lon1 == 0.0) return 0.0;
    if ($lat2 == 0.0 && $lon2 == 0.0) return 0.0;

    $R = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLon / 2) ** 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($R * $c, 3);
}

/**
 * Suma de kilómetros recorridos entre asociados consecutivos.
 *
 * @param array<int,array{lat:float,lng:float}> $asociadosCoord Coordenadas en orden de recorrido.
 * @return float Kilómetros totales entre asociados (0 si hay uno solo).
 */
function calcular_distancia_entre_asociados(array $asociadosCoord): float {
    $total = 0.0;
    $n = count($asociadosCoord);
    if ($n < 2) return 0.0;
    for ($i = 1; $i < $n; $i++) {
        $a = $asociadosCoord[$i - 1];
        $b = $asociadosCoord[$i];
        $total += haversine_km(
            (float) ($a['lat'] ?? 0),
            (float) ($a['lng'] ?? 0),
            (float) ($b['lat'] ?? 0),
            (float) ($b['lng'] ?? 0)
        );
    }
    return round($total, 3);
}

/**
 * Distancia máxima desde un punto a un conjunto de puntos.
 * Útil para validar radio máximo de cobertura.
 *
 * @param array{lat:float,lng:float} $origen
 * @param array<int,array{lat:float,lng:float}> $destinos
 */
function distancia_max_a_destinos(array $origen, array $destinos): float {
    $max = 0.0;
    foreach ($destinos as $d) {
        $km = haversine_km(
            (float) ($origen['lat'] ?? 0),
            (float) ($origen['lng'] ?? 0),
            (float) ($d['lat'] ?? 0),
            (float) ($d['lng'] ?? 0)
        );
        if ($km > $max) $max = $km;
    }
    return round($max, 3);
}
