-- Desactivar módulo Solicitudes Afiliados (publicación instantánea)
UPDATE `menus_admin`
SET `estado` = 'inactivo'
WHERE `current_page` = 'directorio_solicitudes';

-- Activar afiliados que quedaron pendientes de revisión manual
UPDATE `directorio_afiliados`
SET `estado` = 'activo'
WHERE `estado` = 'pendiente';

UPDATE `directorio_afiliado_solicitud`
SET `estado` = 'aprobada', `fecha_resolucion` = NOW()
WHERE `estado` = 'pendiente';

UPDATE `directorio_suscripcion`
SET `estado` = 'activo', `fecha_inicio` = CURDATE()
WHERE `estado` = 'pendiente';
