-- Consentimiento de comunicaciones comerciales/promocionales (Sí/No obligatorio al completar perfil).

ALTER TABLE `usuario`
  ADD COLUMN `acepta_comunicaciones_comerciales` tinyint(1) DEFAULT NULL
    COMMENT '1=autoriza, 0=no autoriza, NULL=pendiente'
    AFTER `id_distrito`;
