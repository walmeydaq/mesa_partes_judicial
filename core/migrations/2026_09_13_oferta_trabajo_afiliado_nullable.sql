-- Vacantes de miembros de Comunidad sin negocio: id_afiliado opcional.
ALTER TABLE oferta_trabajo
  MODIFY id_afiliado INT NULL;
