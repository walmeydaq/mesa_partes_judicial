-- Migración: URL pública de afiliados sin prefijo /afiliado/
-- Antes: /afiliado/{slug}/
-- Ahora: /{slug}/
-- Redirección 301 configurada en .htaccess
-- Helper: directorio_afiliado_public_url() en includes/directorio_horario_helper.php
-- Slugs reservados validados en admin y directorio_slug_unico()

-- No requiere cambios en tablas. Verificar slugs existentes que coincidan con rutas del sitio:
-- SELECT slug FROM directorio_afiliados
-- WHERE slug IN ('directorio','contacto','login','eventos','catalogo','afiliado','admin');
