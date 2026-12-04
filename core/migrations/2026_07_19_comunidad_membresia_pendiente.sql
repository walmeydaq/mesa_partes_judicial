-- Comunidad: nuevo estado "pendiente" para membresías (unirse sin pagar).
-- El usuario se une a la comunidad (estado 'pendiente') y luego sube su pago
-- para verificar la membresía (pasa a 'activo' al subir el comprobante).
-- Aplicador idempotente: core/migrations/apply_comunidad_membresia_pendiente.php

ALTER TABLE `comunidad_membresia`
  MODIFY COLUMN `estado` ENUM('pendiente','activo','vencido','cancelado') NOT NULL DEFAULT 'pendiente';
