-- Marketplace: ampliar categorías semilla.
-- Aplicador: core/migrations/apply_marketplace_mas_categorias.php

INSERT INTO `marketplace_categoria` (`nombre`, `slug`, `icono`, `orden`, `estado`) VALUES
('Electrónica', 'electronica', 'fa-mobile-screen', 1, 'activo'),
('Celulares y tablets', 'celulares-tablets', 'fa-mobile', 2, 'activo'),
('Computadoras', 'computadoras', 'fa-laptop', 3, 'activo'),
('Electrodomésticos', 'electrodomesticos', 'fa-blender', 4, 'activo'),
('Hogar', 'hogar', 'fa-couch', 5, 'activo'),
('Muebles', 'muebles', 'fa-chair', 6, 'activo'),
('Ropa y accesorios', 'ropa-accesorios', 'fa-shirt', 7, 'activo'),
('Belleza y salud', 'belleza-salud', 'fa-spa', 8, 'activo'),
('Bebés y niños', 'bebes-ninos', 'fa-baby', 9, 'activo'),
('Deportes y fitness', 'deportes-fitness', 'fa-football', 10, 'activo'),
('Juguetes y hobbies', 'juguetes-hobbies', 'fa-puzzle-piece', 11, 'activo'),
('Libros y útiles', 'libros-utiles', 'fa-book', 12, 'activo'),
('Mascotas', 'mascotas', 'fa-paw', 13, 'activo'),
('Herramientas', 'herramientas', 'fa-screwdriver-wrench', 14, 'activo'),
('Agro y jardín', 'agro-jardin', 'fa-seedling', 15, 'activo'),
('Alimentos y bebidas', 'alimentos-bebidas', 'fa-utensils', 16, 'activo'),
('Vehículos', 'vehiculos', 'fa-car', 17, 'activo'),
('Repuestos y accesorios auto', 'repuestos-auto', 'fa-gears', 18, 'activo'),
('Inmuebles', 'inmuebles', 'fa-house', 19, 'activo'),
('Servicios', 'servicios', 'fa-handshake', 20, 'activo'),
('Instrumentos musicales', 'instrumentos-musicales', 'fa-guitar', 21, 'activo'),
('Otros', 'otros', 'fa-box', 99, 'activo')
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `icono` = VALUES(`icono`),
  `orden` = VALUES(`orden`),
  `estado` = 'activo';
