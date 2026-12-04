<?php
declare(strict_types=1);

/**
 * Secciones e ítems del mapa del sitio (páginas públicas de entrada).
 *
 * @return list<array{id:string,titulo:string,icon:string,items:list<array{titulo:string,url:string,icon:string,desc:string}>}>
 */
function mapa_sitio_secciones(): array
{
    return [
        [
            'id' => 'explorar',
            'titulo' => 'Explorar',
            'icon' => 'fa-compass',
            'items' => [
                [
                    'titulo' => 'Inicio',
                    'url' => site_url(),
                    'icon' => 'fa-house',
                    'desc' => 'Portada del portal Chincha.',
                ],
                [
                    'titulo' => 'Directorio',
                    'url' => site_url('directorio'),
                    'icon' => 'fa-store',
                    'desc' => 'Negocios y servicios de Chincha.',
                ],
                [
                    'titulo' => 'Afíliate',
                    'url' => site_url('afiliate'),
                    'icon' => 'fa-handshake',
                    'desc' => 'Registra tu negocio en el directorio.',
                ],
                [
                    'titulo' => 'Guía turística',
                    'url' => site_url('guia_turistica'),
                    'icon' => 'fa-map-marked-alt',
                    'desc' => 'Lugares y puntos de interés.',
                ],
                [
                    'titulo' => 'Eventos',
                    'url' => site_url('eventos'),
                    'icon' => 'fa-calendar-week',
                    'desc' => 'Agenda de eventos locales.',
                ],
                [
                    'titulo' => 'Festividades',
                    'url' => site_url('festividades'),
                    'icon' => 'fa-calendar-days',
                    'desc' => 'Calendario de fechas que se celebran todos los años.',
                ],
                [
                    'titulo' => 'Alertas ciudadanas',
                    'url' => site_url('alertas_ciudadanas'),
                    'icon' => 'fa-bullhorn',
                    'desc' => 'Avisos y reportes de la comunidad.',
                ],
                [
                    'titulo' => 'Empleos',
                    'url' => site_url('empleos'),
                    'icon' => 'fa-briefcase',
                    'desc' => 'Ofertas de trabajo en Chincha.',
                ],
                [
                    'titulo' => 'Marketplace',
                    'url' => site_url('marketplace'),
                    'icon' => 'fa-shop',
                    'desc' => 'Compra y venta entre vecinos.',
                ],
                [
                    'titulo' => 'Red Social',
                    'url' => site_url('red_social'),
                    'icon' => 'fa-share-nodes',
                    'desc' => 'Publicaciones y feed de la comunidad.',
                ],
                [
                    'titulo' => 'Sorteos',
                    'url' => site_url('sorteos'),
                    'icon' => 'fa-gift',
                    'desc' => 'Participa en sorteos activos.',
                ],
                [
                    'titulo' => 'Comunidad',
                    'url' => site_url('comunidad'),
                    'icon' => 'fa-people-group',
                    'desc' => 'Membresía para publicar y participar en el portal.',
                ],
                [
                    'titulo' => 'Noticias',
                    'url' => site_url('noticias'),
                    'icon' => 'fa-newspaper',
                    'desc' => 'Noticias y novedades locales.',
                ],
                [
                    'titulo' => 'Conoce Chincha',
                    'url' => site_url('conoce_chincha'),
                    'icon' => 'fa-landmark',
                    'desc' => 'Historia y cultura de Chincha.',
                ],
                [
                    'titulo' => 'Clima Chincha Alta',
                    'url' => site_url('clima_chincha'),
                    'icon' => 'fa-cloud-sun',
                    'desc' => 'Temperatura y clima del día.',
                ],
                [
                    'titulo' => 'Encuestas',
                    'url' => site_url('encuestas'),
                    'icon' => 'fa-poll',
                    'desc' => 'Opina en las encuestas activas.',
                ],
            ],
        ],
        [
            'id' => 'tienda',
            'titulo' => 'Tienda',
            'icon' => 'fa-bag-shopping',
            'items' => [
                [
                    'titulo' => 'Catálogo',
                    'url' => site_url('catalogo'),
                    'icon' => 'fa-tags',
                    'desc' => 'Productos de la tienda del portal.',
                ],
                [
                    'titulo' => 'Ofertas',
                    'url' => site_url('ofertas'),
                    'icon' => 'fa-percent',
                    'desc' => 'Promociones vigentes.',
                ],
                [
                    'titulo' => 'Carrito',
                    'url' => site_url('carrito'),
                    'icon' => 'fa-cart-shopping',
                    'desc' => 'Revisa tu carrito de compras.',
                ],
            ],
        ],
        [
            'id' => 'institucional',
            'titulo' => 'Institucional y ayuda',
            'icon' => 'fa-building',
            'items' => [
                [
                    'titulo' => 'Nosotros',
                    'url' => site_url('nosotros'),
                    'icon' => 'fa-users',
                    'desc' => 'Quiénes somos y qué hacemos.',
                ],
                [
                    'titulo' => 'CEO',
                    'url' => site_url('ceo'),
                    'icon' => 'fa-user-tie',
                    'desc' => 'Perfil de Walter Almeyda, «El Chalan», CEO de Chincha.pe.',
                ],
                [
                    'titulo' => 'Contacto',
                    'url' => site_url('contacto'),
                    'icon' => 'fa-envelope',
                    'desc' => 'Escríbenos o encuentra cómo contactarnos.',
                ],
                [
                    'titulo' => 'Sugerencias',
                    'url' => site_url('sugerencias'),
                    'icon' => 'fa-lightbulb',
                    'desc' => 'Envía ideas, recomendaciones y mejoras.',
                ],
                [
                    'titulo' => 'Preguntas frecuentes',
                    'url' => site_url('preguntas_frecuentes'),
                    'icon' => 'fa-circle-question',
                    'desc' => 'Manual rápido del portal.',
                ],
                [
                    'titulo' => 'Libro de reclamaciones',
                    'url' => site_url('libro_reclamaciones'),
                    'icon' => 'fa-book',
                    'desc' => 'Presenta una reclamación o queja.',
                ],
                [
                    'titulo' => 'Trabaja con nosotros',
                    'url' => site_url('trabaja_con_nosotros'),
                    'icon' => 'fa-user-tie',
                    'desc' => 'Vacantes del equipo Chincha.pe.',
                ],
                [
                    'titulo' => 'Términos de servicio',
                    'url' => site_url('terminos'),
                    'icon' => 'fa-file-contract',
                    'desc' => 'Condiciones de uso del portal.',
                ],
                [
                    'titulo' => 'Política de privacidad',
                    'url' => site_url('privacidad'),
                    'icon' => 'fa-user-shield',
                    'desc' => 'Cómo tratamos tus datos.',
                ],
            ],
        ],
        [
            'id' => 'cuenta',
            'titulo' => 'Cuenta',
            'icon' => 'fa-user',
            'items' => [
                [
                    'titulo' => 'Ingresar',
                    'url' => site_url('login'),
                    'icon' => 'fa-right-to-bracket',
                    'desc' => 'Accede con tu cuenta.',
                ],
                [
                    'titulo' => 'Registrarse',
                    'url' => site_url('registro'),
                    'icon' => 'fa-user-plus',
                    'desc' => 'Crea una cuenta nueva.',
                ],
            ],
        ],
    ];
}
