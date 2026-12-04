-- Actualiza el icono del menú admin "Alertas Ciudadanas" a la campanita sólida
-- (igual a la usada en /cuenta/mis_alertas: fa-solid fa-bell / fas fa-bell).
UPDATE menus_admin
SET icono = 'fas fa-bell'
WHERE current_page = 'alertas_ciudadanas';
