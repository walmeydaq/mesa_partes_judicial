# Integridad BD — módulo portal

Documentación del plan de integridad referencial aplicado al módulo portal de `chincha_data` (directorio, guía, eventos, publicaciones, ofertas).

## Scripts

| Script | Uso |
|--------|-----|
| `core/migrations/audit_db_integridad_portal.php` | Auditoría solo lectura (PK, FK, tipos, huérfanos, EXPLAIN) |
| `core/migrations/apply_db_integridad_tipos_portal.php` | Alinear tipos de columnas referenciadas |
| `core/migrations/apply_db_integridad_indices_portal.php` | Índices compuestos para listados |
| `core/migrations/apply_db_integridad_cleanup_portal.php` | Limpieza huérfanos (`--apply`, opcional `--backup`) |
| `core/migrations/apply_db_integridad_fk_portal.php` | FOREIGN KEY idempotentes |

## Orden de ejecución

```bash
php core/migrations/audit_db_integridad_portal.php --pretty > docs/db-audit-portal-baseline.json
php core/migrations/apply_db_integridad_tipos_portal.php
php core/migrations/apply_db_integridad_indices_portal.php
php core/migrations/apply_db_integridad_cleanup_portal.php          # dry-run
php core/migrations/apply_db_integridad_cleanup_portal.php --apply  # si hay huérfanos
php core/migrations/apply_db_integridad_fk_portal.php
php core/migrations/audit_db_integridad_portal.php --pretty > docs/db-audit-portal-post.json
```

## Índices añadidos

- `directorio_afiliados`: `idx_af_estado_rubro`, `idx_af_estado_distrito`, `idx_af_estado_rec_visitas`
- `guia_punto`: `idx_guia_estado_orden`, `idx_guia_estado_tipo`
- `directorio_rubro_grupo`: `idx_grupo_portada`
- `directorio_publicacion`: `idx_pub_autor_punto`
- `oferta_trabajo`: `idx_ot_estado_registro`

## Tipos corregidos

- `directorio_afiliado_catalogo_config.id_afiliado` → `INT(11)` (antes `BIGINT UNSIGNED`)
- `directorio_afiliado_catalogo_visita_historial.id_afiliado` → `INT(11)`
- Contadores `visitas` → `INT UNSIGNED` en afiliados, oferta_trabajo, guía, eventos

## FOREIGN KEY principales

| Tabla hija | Padre | ON DELETE |
|------------|-------|-----------|
| `directorio_afiliado_horarios` | `directorio_afiliados` | CASCADE |
| `directorio_afiliado_galeria` | `directorio_afiliados` | CASCADE |
| `directorio_afiliado_valoracion` | afiliados / `usuario` | CASCADE |
| `directorio_afiliado_favorito` | afiliados / `usuario` | CASCADE |
| `directorio_afiliado_visita_historial` | afiliados / `usuario` | CASCADE / SET NULL |
| `directorio_afiliados` | rubro, plan, usuario, distrito | SET NULL / RESTRICT / SET NULL |
| `directorio_rubro` | `directorio_rubro_grupo` | SET NULL |
| `directorio_publicacion` | afiliado / `guia_punto` (nullable) | CASCADE |
| `directorio_publicacion_*` | publicación / usuario | CASCADE |
| `guia_punto` | `usuario` | SET NULL |
| `guia_punto_visita_historial` | punto / usuario | CASCADE / SET NULL |
| `directorio_afiliado_catalogo_*` | cadena interna + afiliado | CASCADE |
| `oferta_trabajo` | afiliado / categoría / usuario | CASCADE / SET NULL / RESTRICT |

## Publicación polimórfica

`directorio_publicacion` usa `tipo_autor` (`usuario` | `afiliado` | `guia`) con `id_afiliado` e `id_punto` nullable. Se aplicaron FK separadas en columnas nullable (MySQL permite NULL sin validar FK).

## Borrado de afiliado en admin

[`includes/directorio_afiliado_delete_helper.php`](../includes/directorio_afiliado_delete_helper.php) centraliza la eliminación en cascada de dependencias antes de borrar el afiliado. Usado por [`admin/modules/afiliados/models/afiliados_model.php`](../admin/modules/afiliados/models/afiliados_model.php).

## Reportes de auditoría

- Baseline: `docs/db-audit-portal-baseline.json`
- Post-migración: `docs/db-audit-portal-post.json`

## Rollback FK (manual)

```sql
-- Ejemplo: quitar una constraint
ALTER TABLE directorio_afiliado_horarios DROP FOREIGN KEY fk_dah_afiliado;
```

Índices: `ALTER TABLE ... DROP INDEX idx_af_estado_rubro;`

## Exclusiones

- Módulos delivery, e-commerce, sorteos, créditos
- FULLTEXT para búsquedas
- Tablas legacy `directorio_afiliado_solicitud`, `directorio_suscripcion` (solo documentadas)
