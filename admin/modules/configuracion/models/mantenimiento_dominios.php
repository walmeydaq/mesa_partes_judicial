<?php

declare(strict_types=1);

/**
 * Mapa de dominios funcionales -> tablas para la limpieza de "Mantenimiento".
 *
 * Fuente única de verdad (whitelist). Los nombres de tabla NUNCA provienen del
 * request: solo la clave de dominio, que se valida contra este mapa.
 *
 * Reglas:
 * - Solo datos transaccionales; los catálogos/semilla NO se listan (se preservan):
 *   directorio_rubro / directorio_rubro_grupo / directorio_plan / distritos /
 *   evento_local_categoria / oferta_trabajo_categoria / noticia_categoria /
 *   alerta_ciudadana_tipo / usuario_rol_catalogo / ventas_series /
 *   caja_movimientos_tipos / trabaja_puesto / directorio_publicacion_palabra.
 * - modo 'truncate': TRUNCATE (reinicia auto_increment a 1) con FOREIGN_KEY_CHECKS=0.
 * - modo 'delete':  DELETE [WHERE ...] (no reinicia auto_increment).
 *
 * @return array<string,array{
 *   label:string,
 *   modo:string,
 *   reinicia_ai:bool,
 *   tablas:array<int,string>,
 *   where?:string,
 *   count_tabla?:string,
 *   count_where?:string,
 *   nota?:string
 * }>
 */
function mantenimiento_dominios(): array
{
    return [
        'directorio' => [
            'label' => 'Directorio',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'directorio_afiliado_catalogo_atributo',
                'directorio_afiliado_catalogo_imagen',
                'directorio_afiliado_catalogo_item',
                'directorio_afiliado_catalogo_categoria',
                'directorio_afiliado_catalogo_config',
                'directorio_afiliado_catalogo_visita_historial',
                'directorio_afiliado_valoracion',
                'directorio_afiliado_favorito',
                'directorio_afiliado_visita_historial',
                'directorio_afiliado_horarios',
                'directorio_afiliado_galeria',
                'directorio_suscripcion',
                'directorio_afiliados',
            ],
            'count_tabla' => 'directorio_afiliados',
            'nota' => 'Negocios del directorio y sus datos (galería, horarios, catálogo, valoraciones, suscripciones). Preserva rubros y planes.',
        ],
        'guia_turistica' => [
            'label' => 'Guía turística',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'guia_punto_visita_historial',
                'guia_punto_video',
                'guia_punto_galeria',
                'guia_punto',
            ],
            'count_tabla' => 'guia_punto',
            'nota' => 'Puntos de la guía turística con su galería y videos.',
        ],
        'alerta_ciudadana' => [
            'label' => 'Alerta Ciudadana',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'alerta_ciudadana_visita_historial',
                'alerta_ciudadana_imagen',
                'alerta_ciudadana',
            ],
            'count_tabla' => 'alerta_ciudadana',
            'nota' => 'Alertas ciudadanas y sus imágenes. Preserva los tipos de alerta.',
        ],
        'eventos' => [
            'label' => 'Eventos',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'evento_local_visita_historial',
                'evento_local_solicitud',
                'evento_local',
            ],
            'count_tabla' => 'evento_local',
            'nota' => 'Eventos locales y sus solicitudes. Preserva las categorías de evento.',
        ],
        'empleos' => [
            'label' => 'Empleos',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'oferta_trabajo_visita_historial',
                'oferta_trabajo',
            ],
            'count_tabla' => 'oferta_trabajo',
            'nota' => 'Ofertas de trabajo de la bolsa de empleo. Preserva las categorías.',
        ],
        'noticias' => [
            'label' => 'Noticias',
            'modo' => 'delete',
            'reinicia_ai' => false,
            'tablas' => [
                'directorio_publicacion',
            ],
            'where' => "tipo_contenido = 'noticia'",
            'count_tabla' => 'directorio_publicacion',
            'count_where' => "tipo_contenido = 'noticia'",
            'nota' => 'Solo publicaciones de tipo noticia (comparten tabla con Publicaciones): el auto_increment no se reinicia.',
        ],
        'sorteos' => [
            'label' => 'Sorteos',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'sorteo_tickets',
                'sorteo_participaciones',
                'sorteo_sorteos_realizados',
                'sorteo_premios',
                'sorteo_asociados',
                'sorteos',
            ],
            'count_tabla' => 'sorteos',
            'nota' => 'Sorteos, premios, participaciones y tickets.',
        ],
        'usuarios' => [
            'label' => 'Usuarios',
            'modo' => 'delete',
            'reinicia_ai' => false,
            'tablas' => [
                'usuario',
            ],
            'where' => "rol <> 'admin'",
            'count_tabla' => 'usuario',
            'count_where' => "rol <> 'admin'",
            'nota' => 'Borra solo cuentas no administrador. Se conservan los admin, por lo que el auto_increment no se reinicia.',
        ],
        'publicaciones' => [
            'label' => 'Publicaciones',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'directorio_publicacion_reporte',
                'directorio_publicacion_compartido',
                'directorio_publicacion_comentario',
                'directorio_publicacion_like',
                'directorio_publicacion',
            ],
            'count_tabla' => 'directorio_publicacion',
            'nota' => 'Feed de publicaciones completo (incluye noticias, ya que comparten tabla).',
        ],
        'ventas' => [
            'label' => 'Ventas',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'ventas_detalle',
                'ventas',
            ],
            'count_tabla' => 'ventas',
            'nota' => 'Comprobantes de venta (boletas/facturas). Preserva series de correlativos. Los pedidos se limpian aparte.',
        ],
        'pedidos' => [
            'label' => 'Pedidos',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'pedido_detalle',
                'pedido_estados_log',
                'pedido_asociados',
                'pedido_asociado_valoracion',
                'pedido_devolucion',
                'pedido_repartidor_valoracion',
                'pedido_valoracion',
                'pedido',
            ],
            'count_tabla' => 'pedido',
            'nota' => 'Pedidos del e-commerce, detalle, estados, asociados, devoluciones y valoraciones.',
        ],
        'productos' => [
            'label' => 'Productos',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'producto_caracteristica_opcion',
                'producto_caracteristica',
                'producto_imagen',
                'producto_comentario',
                'producto_valoracion',
                'producto_visita_historial',
                'producto_stock',
                'producto',
            ],
            'count_tabla' => 'producto',
            'nota' => 'Catálogo de productos (imágenes, características, stock, valoraciones). Preserva categorías. No borra archivos WebP del disco.',
        ],
        'tarifas_kilometraje' => [
            'label' => 'Tarifas kilometraje',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'tarifas_kilometraje',
            ],
            'count_tabla' => 'tarifas_kilometraje',
            'nota' => 'Tarifas por km de envío. Preserva vehículos y tipos de envío.',
        ],
        'estadisticas' => [
            'label' => 'Estadísticas',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'directorio_afiliado_visita_historial',
                'directorio_afiliado_catalogo_visita_historial',
                'guia_punto_visita_historial',
                'alerta_ciudadana_visita_historial',
                'evento_local_visita_historial',
                'oferta_trabajo_visita_historial',
                'noticia_visita_historial',
                'producto_visita_historial',
                'pwa_apertura',
                'pwa_instalacion',
            ],
            'count_tabla' => 'pwa_apertura',
            'nota' => 'Histororiales de visitas por módulo y estadísticas PWA (aperturas/instalaciones). No borra contenidos ni catálogos.',
        ],
        'actividad_visitas_busquedas' => [
            'label' => 'Actividad, visitas y búsquedas',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'directorio_busqueda_log',
                'web_visita_diaria',
                'directorio_afiliado_visita_historial',
                'directorio_afiliado_catalogo_visita_historial',
                'guia_punto_visita_historial',
                'alerta_ciudadana_visita_historial',
                'evento_local_visita_historial',
                'oferta_trabajo_visita_historial',
                'noticia_visita_historial',
                'producto_visita_historial',
            ],
            'count_tabla' => 'web_visita_diaria',
            'nota' => 'Visitas de usuarios y visitantes (web_visita_diaria), búsquedas del directorio e historiales de visitas a fichas. No borra cuentas ni contenidos.',
        ],
        'cupones' => [
            'label' => 'Cupones',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'directorio_cupon',
            ],
            'count_tabla' => 'directorio_cupon',
            'nota' => 'Cupones de descuento.',
        ],
        'clientes' => [
            'label' => 'Clientes',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'clientes_direcciones',
                'clientes',
            ],
            'count_tabla' => 'clientes',
            'nota' => 'Clientes y sus direcciones.',
        ],
        'caja' => [
            'label' => 'Caja',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'caja_movimientos',
                'cajas',
            ],
            'count_tabla' => 'cajas',
            'nota' => 'Cajas y sus movimientos. Preserva los tipos de movimiento.',
        ],
        'trabaja_con_nosotros' => [
            'label' => 'Trabaja con nosotros',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'trabaja_postulacion_puesto',
                'trabaja_postulacion',
            ],
            'count_tabla' => 'trabaja_postulacion',
            'nota' => 'Postulaciones recibidas. Preserva el catálogo de puestos.',
        ],
        'encuestas' => [
            'label' => 'Encuestas',
            'modo' => 'truncate',
            'reinicia_ai' => true,
            'tablas' => [
                'encuesta_respuesta_item',
                'encuesta_respuesta',
                'encuesta_opcion',
                'encuesta_pregunta',
                'encuesta',
            ],
            'count_tabla' => 'encuesta',
            'nota' => 'Encuestas, preguntas, opciones y respuestas. No borra imágenes del disco.',
        ],
    ];
}

/**
 * Indica si una tabla existe en la base de datos actual.
 */
function mantenimiento_tabla_existe(PDO $pdo, string $tabla): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
    );
    $stmt->execute([$tabla]);

    return (bool) $stmt->fetchColumn();
}
