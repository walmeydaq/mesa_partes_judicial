<?php
// models/sidebar_model.php

class SidebarModel {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Obtiene menús activos permitidos para el usuario.
     * Compatibilidad: si no hay permisos y es admin, devuelve todos los menús activos.
     */
    public function getActiveMenusByUser(int $idUsuario, string $rol): array {
        try {
            $sql = "SELECT m.nombre, m.url, m.current_page, m.icono
                    FROM menus_admin m
                    INNER JOIN usuario_menus_admin uma ON uma.id_menu = m.id_menu
                    WHERE m.estado = 'activo'
                      AND uma.id_usuario = :id_usuario
                      AND uma.puede_ver = 1
                    ORDER BY m.orden ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $idUsuario]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows) && $rol === 'admin') {
                $sqlAdmin = "SELECT nombre, url, current_page, icono
                             FROM menus_admin
                             WHERE estado = 'activo'
                             ORDER BY orden ASC";
                $stmtAdmin = $this->db->prepare($sqlAdmin);
                $stmtAdmin->execute();
                return $stmtAdmin->fetchAll(PDO::FETCH_ASSOC);
            }

            return $rows;
        } catch (PDOException $e) {
            return [];
        }
    }
}