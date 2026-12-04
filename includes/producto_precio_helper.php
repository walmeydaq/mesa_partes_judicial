<?php
declare(strict_types=1);

/**
 * Precio unitario aplicando descuento del producto.
 * Alineado con js/producto.js → normalizarProducto (soles / porcentaje).
 */
function producto_precio_unitario_efectivo(float $precioBase, string $descuentoTipo, float $descuentoValor): float
{
    $tipo = $descuentoTipo !== '' ? $descuentoTipo : 'ninguno';
    $precio = $precioBase;
    if ($descuentoValor > 0.0 && $tipo !== 'ninguno') {
        if ($tipo === 'soles') {
            $precio = $precioBase - $descuentoValor;
        } elseif ($tipo === 'porcentaje') {
            $precio = $precioBase - ($precioBase * ($descuentoValor / 100.0));
        }
    }
    if ($precio < 0.0) {
        $precio = 0.0;
    }
    return round($precio, 2);
}
