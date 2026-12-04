<?php
declare(strict_types=1);

/**
 * Contenido del manual / preguntas frecuentes del portal.
 * Actualizar vía skill `.cursor/skills/actualizar-preguntas-frecuentes/`.
 *
 * @return list<array{id:string,titulo:string,icon:string,items:list<array{q:string,a:string}>}>
 */
function preguntas_frecuentes_categorias(): array
{
    return [
        [
            'id' => 'cuenta',
            'titulo' => 'Cuenta y acceso',
            'icon' => 'fa-user',
            'items' => [
                [
                    'q' => '¿Cómo creo una cuenta?',
                    'a' => 'Entra a Registro, completa DNI, nombres, apellidos, correo, contraseña y WhatsApp (celular peruano de 9 dígitos). Te enviaremos un correo para verificar tu dirección (puedes omitirlo y continuar). Luego debes completar tu perfil (sexo, fecha de nacimiento, vínculo con Chincha, distrito y si autorizas o no comunicaciones comerciales). Si aún no tienes celular/WhatsApp en la cuenta, también te lo pediremos ahí de forma obligatoria. La publicidad es opcional: puedes elegir «No autorizo» y usar la cuenta igual. Solo mayores de 18 años pueden registrarse. Si entras con Google o Facebook, el correo se considera verificado y en Completar perfil te pediremos el DNI (consulta RENIEC), el celular/WhatsApp y el resto de datos obligatorios.',
                ],
                [
                    'q' => '¿Debo aceptar publicidad para usar mi cuenta?',
                    'a' => 'No. Al completar el perfil o en Mi cuenta eliges si autorizas comunicaciones comerciales. «No autorizo» no bloquea el acceso. Solo enviamos publicidad si autorizaste. Los avisos del servicio (pedidos, seguridad, verificación de correo) no dependen de esa opción.',
                ],
                [
                    'q' => '¿Debo verificar mi correo?',
                    'a' => 'Sí te recomendamos hacerlo: tras registrarte recibirás un enlace que caduca en 24 horas. Al confirmarlo te enviamos un correo de bienvenida con beneficios de la cuenta e invitación a la Comunidad. Si lo omitiste, en Mi panel o Mis datos verás un aviso y podrás reenviar el correo. Si no puedes confirmar, en Mis datos hay un botón de WhatsApp hacia el contacto del portal con el mensaje «No puedo confirmar mi cuenta» y tus datos. Con Google o Facebook el correo se considera verificado automáticamente.',
                ],
                [
                    'q' => '¿Puedo iniciar sesión con Google o Facebook?',
                    'a' => 'Sí, si esas opciones están habilitadas en el portal. Al crear la cuenta por primera vez con Google o Facebook te enviamos un correo de bienvenida (si el correo SMTP está activo). Luego debes completar el perfil (DNI con consulta RENIEC, celular o WhatsApp, sexo, fecha de nacimiento, vínculo con Chincha, distrito y preferencia de publicidad) antes de usar la cuenta con normalidad.',
                ],
                [
                    'q' => 'Olvidé mi contraseña. ¿Qué hago?',
                    'a' => 'En Ingresar elige «¿Olvidaste tu contraseña?». Escribe el correo con el que te registraste y el código de seguridad (captcha). Si la cuenta existe, te enviamos un correo con un enlace válido 1 hora y de un solo uso para crear tu nueva clave (mínimo 8 caracteres, con letras y números). No pedimos DNI en este paso. Revisa también spam o correo no deseado.',
                ],
                [
                    'q' => '¿Por qué veo «Acceso bloqueado»?',
                    'a' => 'El portal puede restringir temporal o indefinidamente el acceso desde una dirección IP ante muchos intentos fallidos de ingreso, exceso de solicitudes o usos indebidos detectados. Si crees que es un error, contáctanos por WhatsApp o Contacto del portal para revisar el caso.',
                ],
                [
                    'q' => 'Pedí recuperar la clave y no me llega el correo. ¿Qué hago?',
                    'a' => 'Espera unos minutos y revisa spam. Confirma que usaste el mismo correo del registro. Por seguridad el portal no confirma si el correo existe: si no hay cuenta asociada, no se envía nada. Si el enlace caducó (más de 1 hora) o ya lo usaste, vuelve a Solicitar desde Recuperar contraseña. Si el problema continúa, escribe a Contacto o usa el WhatsApp de soporte del portal.',
                ],
                [
                    'q' => '¿Dónde gestiono mis datos y mi cuenta?',
                    'a' => 'Desde Mi cuenta (/cuenta) puedes ver tu panel, datos personales, pedidos, publicaciones, comunidad, monedero y más, según lo que tengas habilitado. El DNI, nombres y apellidos no se pueden editar ahí (quedan según el registro o la consulta RENIEC); sí puedes actualizar teléfono, WhatsApp, sexo, fecha de nacimiento, vínculo con Chincha, distrito, foto y preferencia de publicidad. Si ya iniciaste sesión y quieres cambiar la clave, también puedes hacerlo desde Mis datos / cambiar contraseña cuando esa opción esté disponible.',
                ],
                [
                    'q' => '¿Qué es Legajos en mi cuenta?',
                    'a' => 'En Mi panel ves el resumen de tus legajos: total, por estado, expedientes y casos. En Legajos (/cuenta/legajos) puedes registrar un legajo de juzgado o de fiscalía. Al guardar, el sistema asigna el número visible, por ejemplo LG/00000001-2026 o LF/00000001-2026. Ese correlativo avanza por año y solo dentro del mismo tipo (juzgado o fiscalía); no es el identificador interno. El primer registro es un expediente (número, año, cuaderno, DJ, dependencia, especialidad y juzgado) o un caso (número, año y correlativo), según el tipo elegido al final de los datos del personal. La materia se lista según la especialidad, y el área y el cargo según el personal. Solo ves los legajos que creaste tú. Puedes editarlos, agregar partes del proceso (indicando si es demandante o demandado) y anular uno que esté en trámite. Desde el legajo abres Expedientes y casos para agregar los siguientes, elegir uno como predeterminado (su área pasa a ser el área actual del legajo) y, si quieres, marcar las partes que corresponden a cada uno. En un legajo de juzgado puedes crear expediente o caso; en uno de fiscalía, solo caso. No se anula el predeterminado hasta elegir otro. El cambio a otros estados del legajo lo hace la administración. Antes de guardar deben existir el distrito, el órgano, la especialidad, la materia, el tipo de expediente, el área, el personal y el cargo: se cargan en Catálogos de legajo y en Personal.',
                ],
                [
                    'q' => '¿Dónde cargo distritos, áreas y personal del legajo?',
                    'a' => 'En el menú de la cuenta, Catálogos de legajo mantiene distritos judiciales, sedes, órganos jurisdiccionales, especialidades, materias, vías procedimentales, el tipo expediente o caso, áreas de trabajo y cargos. Cada órgano jurisdiccional tiene un distrito judicial y una sede asignados, y cada materia tiene una especialidad asignada. Al crear un legajo, los órganos se listan según el distrito, las materias según la especialidad, y el área y el cargo según el personal elegido. Si el tipo es expediente se registran número, año, cuaderno, DJ, dependencia, especialidad y juzgado; si es caso, el número, el año y el correlativo. El id de esos catálogos se asigna solo al guardar; no se escribe un código. El tipo expediente o caso conserva las siglas EX y CA. Personal es otro menú: ahí registras a la persona con código, nombres, DNI, dirección, teléfono, correo, área y cargo. Esos datos los usan todos los legajos y no se publican en el sitio.',
                ],
                [
                    'q' => '¿Cómo registro un documento y lo veo en la bandeja?',
                    'a' => 'En Documentos (/cuenta/documentos) ves los documentos que registraste y, con Nuevo, das de alta un ingreso (PI) o una salida (PS). El tipo de documento puede ser demanda, resolución u otro de la lista; el número y el año son los del documento. El número, como PI/00000001-2026, se asigna al guardar. Puedes vincular un legajo tuyo y uno de sus expedientes, elegir el personal de destino (el área y el cargo salen de esa persona) y el usuario que lo recibirá en su bandeja, y adjuntar hasta ocho PDF de 5 MB. Un archivo de legajo pasa ese legajo y sus expedientes en trámite a archivo; un archivo de expediente archiva solo ese expediente; una ejecución pasa el legajo a ejecución y tú eliges si aplica a todos los expedientes o solo al seleccionado. En Bandeja de documentos ves lo que creaste o te enviaron. Lo enviado se recepciona; lo registrado o ya en bandeja se califica hasta tres veces y, si corresponde, se emite una parte de salida hacia el usuario que elijas. En Consulta de legajos buscas solo entre tus legajos, por número, expediente o parte, y al elegir un expediente ves sus documentos. El PDF se abre si el legajo es tuyo o si participas en un movimiento de ese documento.',
                ],
                [
                    'q' => '¿Puedo corregir mi nombre o apellidos en Mi cuenta?',
                    'a' => 'No desde el formulario de Mi cuenta: nombres y apellidos (y el DNI) quedan fijos tras el registro o Completar perfil. Si hay un error excepcional, solicita una rectificación por los canales ARCO indicados en la Política de privacidad o Contacto.',
                ],
            ],
        ],
        [
            'id' => 'directorio',
            'titulo' => 'Directorio y afiliados',
            'icon' => 'fa-store',
            'items' => [
                [
                    'q' => '¿Qué es el Directorio?',
                    'a' => 'Es el mapa y listado de negocios y servicios de Chincha. Puedes buscar por nombre, rubro o ubicación y abrir la ficha pública de cada afiliado. Algunos resultados pueden ser fichas recopiladas de internet (no verificadas).',
                ],
                [
                    'q' => '¿Qué significa «Buscado en Internet con IA» en un resultado?',
                    'a' => 'Es un listado recopilado de fuentes públicas (con ayuda de búsqueda en internet), no un negocio afiliado ni un plan Gratuito/Pro/Plus. La información no está confirmada: aparece al final de los resultados, con un aviso y, si hay enlace registrado, «Ver fuente». No forma parte de Mi Directorio ni de los Recomendados de la portada.',
                ],
                [
                    'q' => '¿Cómo afilio mi negocio?',
                    'a' => 'Ve a Afíliate, inicia sesión (o regístrate) y elige un plan (mensual, trimestral o anual, según los precios publicados) en Mi Directorio. Incluso el plan gratuito puede tener página pública en /{slug}/; el plan define qué secciones verás (contacto, portada, galería, catálogo, comentarios, etc.).',
                ],
                [
                    'q' => '¿Pueden dejar comentarios en mi ficha?',
                    'a' => 'Depende del plan: si incluye «Comentarios y valoraciones», los usuarios con cuenta pueden calificar y comentar en tu página pública. En el plan gratuito esta opción no viene activa por defecto.',
                ],
                [
                    'q' => '¿Cómo obtengo el código QR de mi negocio?',
                    'a' => 'Si tu plan incluye página pública, en la ficha verás «Ver código QR». En Mi Directorio (botón QR) puedes abrirlo, descargarlo en PNG, imprimirlo o compartirlo por WhatsApp. Si tienes catálogo activo, también hay QR en Mis catálogos y en la página pública /{slug}/catalogo.',
                ],
                [
                    'q' => '¿Qué es el catálogo del negocio?',
                    'a' => 'Si tu plan lo incluye, desde Mis catálogos en tu cuenta puedes publicar productos o servicios asociados a tu ficha del directorio. Es distinto de la tienda en línea del portal y del Marketplace.',
                ],
                [
                    'q' => '¿Cómo solicito un cupón para el Directorio?',
                    'a' => 'En Cuenta → Mi Directorio usa «Solicitar cupón». El equipo revisa tu pedido y te contacta por WhatsApp. Mientras tengas una solicitud en verificación no puedes enviar otra para el Directorio.',
                ],
            ],
        ],
        [
            'id' => 'guia',
            'titulo' => 'Guía turística',
            'icon' => 'fa-map-location-dot',
            'items' => [
                [
                    'q' => '¿Para qué sirve la Guía turística?',
                    'a' => 'Muestra puntos de interés, lugares y recomendaciones para conocer Chincha. Puedes explorar en listado y en mapa.',
                ],
                [
                    'q' => '¿Quién puede publicar en un punto de la guía?',
                    'a' => 'Las publicaciones a nombre de un punto de la guía las gestiona quien esté autorizado como titular o administrador de ese lugar desde su cuenta.',
                ],
                [
                    'q' => '¿Cómo asocio mi cuenta para gestionar un punto de la guía?',
                    'a' => 'En la ficha pública del punto, pulsa «Solicitar gestionar perfil» e inicia sesión si hace falta. Si ya tienes el código, ingrésalo para vincular el punto a tu cuenta. Si aún no lo tienes, usa «Solicitar código», indica tu correo y envía la solicitud: la administración la recibe con tus datos de cuenta y te contactará. También puedes recibir una invitación por correo de la administración con el código, el QR/enlace de la ficha y el acceso para crear cuenta. Cuando el código sea correcto y el punto no tenga gestor, podrás editarlo desde Mi guía turística.',
                ],
                [
                    'q' => '¿Cómo solicito el código para gestionar un punto de la guía?',
                    'a' => 'Abre «Solicitar gestionar perfil» en la ficha del punto, elige «Solicitar código» e ingresa tu correo. Debes estar con la sesión iniciada. La solicitud llega al correo de notificaciones de la administración; no genera el código automáticamente. Tras enviarla, debes esperar unos minutos antes de poder solicitar de nuevo. Si la administración ya te envió una invitación, usa el código y los enlaces de ese correo.',
                ],
                [
                    'q' => '¿Qué es la vista 360° en un punto de la guía?',
                    'a' => 'Algunas fichas muestran una sección «Vista 360°» con Street View de Google Maps cuando el administrador o el gestor del punto ha registrado el enlace. Para verla debes permitir mapas y terceros (igual que el mapa de ubicación). También puedes abrir el enlace en Google Maps.',
                ],
            ],
        ],
        [
            'id' => 'eventos',
            'titulo' => 'Eventos locales',
            'icon' => 'fa-calendar-week',
            'items' => [
                [
                    'q' => '¿Quién puede ver los eventos?',
                    'a' => 'Cualquier visitante puede consultar el listado y el detalle de eventos publicados. En /eventos solo aparecen mientras estén dentro de su ventana de disponibilidad (desde–hasta). La fecha del evento se muestra aparte.',
                ],
                [
                    'q' => '¿Quién puede enviar un evento?',
                    'a' => 'Necesitas cuenta iniciada y ser miembro activo de la Comunidad o titular de un negocio activo en el directorio. El evento se revisa antes de publicarse. Debes indicar la fecha del evento, desde cuándo y hasta cuándo se verá en /eventos, y un banner de cabecera. El banner de publicidad (encima del mapa) y el mapa son opcionales. En el formulario puedes marcar si se muestra el mapa y si se permiten comentarios. Si publicas como administrador, puedes marcar si se muestra tu nombre.',
                ],
                [
                    'q' => '¿Qué fechas debo indicar al publicar?',
                    'a' => 'La fecha del evento es el día y hora de la actividad. «Disponible desde» y «Disponible hasta» controlan cuándo se lista en /eventos. Si no cargas una imagen, esa imagen no se muestra en la ficha.',
                ],
                [
                    'q' => '¿Todas las fichas muestran mapa y comentarios?',
                    'a' => 'No. Al publicar un evento puedes marcar si se muestra el mapa (hace falta ubicación) y si se permiten comentarios. El equipo puede cambiar esas opciones al revisar. Si los comentarios están activos, cualquiera puede leerlos y para escribir debes iniciar sesión. El banner de publicidad solo aparece si se subió uno.',
                ],
            ],
        ],
        [
            'id' => 'festividades',
            'titulo' => 'Festividades',
            'icon' => 'fa-calendar-days',
            'items' => [
                [
                    'q' => '¿Qué son las Festividades?',
                    'a' => 'Es el calendario de fechas de Chincha que se celebran todos los años el mismo día (por ejemplo Fiestas Patrias, Navidad o patronales). Cualquier visitante puede ver el calendario y el listado en /festividades y abrir el detalle de cada fecha.',
                ],
                [
                    'q' => '¿En qué se diferencian de los eventos?',
                    'a' => 'Los eventos de /eventos se muestran según su ventana de disponibilidad (desde–hasta) y aparte indican la fecha de la actividad. Las Festividades se listan todos los años en la misma fecha. Cuando toca esa fecha en el año en curso, también pueden aparecer en la agenda de Eventos. El calendario lo publica el equipo; no se envía desde la cuenta de un usuario.',
                ],
                [
                    'q' => '¿Las Festividades tienen mapa y comentarios?',
                    'a' => 'Depende de cada ficha. El mapa y los comentarios se activan en la administración; si los comentarios están abiertos, se lee la ficha sin cuenta y para escribir hay que iniciar sesión.',
                ],
            ],
        ],
        [
            'id' => 'alertas',
            'titulo' => 'Alerta ciudadana',
            'icon' => 'fa-triangle-exclamation',
            'items' => [
                [
                    'q' => '¿Qué son las alertas ciudadanas?',
                    'a' => 'Son avisos enviados por la comunidad sobre situaciones locales (punto infeccioso, bloqueo de vías, calle sin luz, huecos en pista, postes en mal estado, entre otros). Se muestran en el portal y pueden incluir ubicación en mapa según lo publicado.',
                ],
                [
                    'q' => '¿Las alertas se publican al instante?',
                    'a' => 'Pueden quedar en revisión según las reglas del portal. Usa información veraz y respeta las normas de contenido; el equipo puede moderar o retirar avisos.',
                ],
            ],
        ],
        [
            'id' => 'se_busca',
            'titulo' => 'Se busca',
            'icon' => 'fa-magnifying-glass',
            'items' => [
                [
                    'q' => '¿Qué es «Se busca»?',
                    'a' => 'Es el módulo para publicar avisos de personas o animales extraviados en Chincha, con fotos, ubicación aproximada, recompensa opcional y un WhatsApp de contacto.',
                ],
                [
                    'q' => '¿Quién puede publicar un aviso?',
                    'a' => 'Solo los miembros activos de la Comunidad, desde Cuenta → Se busca. El aviso queda en revisión hasta que el equipo lo apruebe. Si aún no eres miembro, únete en Comunidad.',
                ],
                [
                    'q' => '¿Por qué piden documento policial si busco una persona?',
                    'a' => 'Para avisos de personas debes adjuntar la denuncia o constancia policial de pérdida. Ese archivo lo ve la moderación y tú en «Mis avisos»; no se muestra en la ficha pública.',
                ],
                [
                    'q' => '¿Puedo poner otro WhatsApp distinto al de mi cuenta?',
                    'a' => 'Sí. El número de contacto del aviso es editable y puede ser distinto al WhatsApp de tu perfil.',
                ],
            ],
        ],
        [
            'id' => 'empleos',
            'titulo' => 'Empleos y trabaja con nosotros',
            'icon' => 'fa-briefcase',
            'items' => [
                [
                    'q' => '¿Cómo busco trabajo en el portal?',
                    'a' => 'En Empleos verás las vacantes publicadas. Abre cada oferta para leer requisitos, modalidad y datos de contacto del anunciante (WhatsApp, correo o teléfono cuando estén disponibles).',
                ],
                [
                    'q' => '¿Quién puede publicar una vacante?',
                    'a' => 'Usuarios con cuenta y membresía activa de la Comunidad, o con un negocio registrado en el directorio (también si el pago o el alta están en revisión). La publicación se gestiona desde la cuenta (/cuenta/mis_empleos).',
                ],
                [
                    'q' => '¿Qué es «Trabaja con nosotros»?',
                    'a' => 'Es el canal para postular a puestos del propio portal (no a la bolsa de empleos de terceros). Envías tus datos, eliges puestos vigentes y adjuntas tu CV en PDF (máx. 5 MB). Personal y Administración revisan tu postulación. Se conserva 90 días y luego se elimina totalmente (datos y PDF).',
                ],
                [
                    'q' => '¿Cuánto tiempo guardan mi CV de «Trabaja con nosotros»?',
                    'a' => 'Hasta 90 días desde que envías la postulación. Pasado ese plazo se borra por completo de la base de datos y del panel admin, incluido el archivo PDF. El detalle está en el aviso del formulario y en la Política de privacidad.',
                ],
            ],
        ],
        [
            'id' => 'comunidad',
            'titulo' => 'Comunidad',
            'icon' => 'fa-people-group',
            'items' => [
                [
                    'q' => '¿Qué gano siendo miembro de la Comunidad?',
                    'a' => 'La membresía (mensual o anual) habilita publicar como usuario, usar el Marketplace como anunciante (según reglas), enviar eventos y vacantes, y participar en sorteos con ticket automático cuando aplique. El detalle y los precios están en /comunidad y en tu cuenta.',
                ],
                [
                    'q' => '¿Cómo me suscribo?',
                    'a' => 'Entra a Comunidad o a Cuenta → Comunidad, únete y luego elige Subir pago o Usar cupón. Escoge plan mensual o anual, y con cupón ingresas el código (6 caracteres). Si queda monto por pagar, continúas a subir el comprobante Yape/Plin. La membresía se activa al registrar el voucher; el equipo verifica el pago después. Al quedar verificada te enviamos un correo de bienvenida a la Comunidad. Si el cupón cubre el 100%, la membresía queda verificada al validarlo y también recibes ese correo.',
                ],
                [
                    'q' => '¿Cuánto tiempo tengo para pagar después de unirme?',
                    'a' => 'Tienes 7 días desde que te unes para subir tu pago (mensual o anual) o usar un cupón. En Cuenta → Comunidad verás los días que te quedan. Si no pagas a tiempo, la membresía se anula y vuelves al estado inicial (puedes unirte de nuevo). El equipo puede enviarte un correo recordatorio del pago pendiente.',
                ],
                [
                    'q' => '¿Cómo solicito un cupón para la Comunidad?',
                    'a' => 'En Cuenta → Comunidad usa «Solicitar cupón». El equipo revisa tu pedido y te contacta por WhatsApp. Mientras tengas una solicitud en verificación no puedes enviar otra para Comunidad.',
                ],
            ],
        ],
        [
            'id' => 'marketplace',
            'titulo' => 'Marketplace',
            'icon' => 'fa-tags',
            'items' => [
                [
                    'q' => '¿Cómo busco anuncios en el Marketplace?',
                    'a' => 'En /marketplace usa los filtros de buscar, categoría, condición, distrito y rango de precio (mínimo y máximo en soles). Puedes combinarlos y limpiarlos cuando quieras.',
                ],
                [
                    'q' => '¿El portal intermedia la compra en el Marketplace?',
                    'a' => 'No. El Marketplace es una vitrina de anuncios. El trato y el pago se acuerdan directamente entre comprador y vendedor. Todo anuncio debe indicar precio en soles.',
                ],
                [
                    'q' => '¿Quién puede publicar o contactar?',
                    'a' => 'Pueden publicar miembros activos de la Comunidad o afiliados con negocio activo. Cualquiera puede ver anuncios, la fecha en que el vendedor se unió, las visitas y la valoración. El nombre del vendedor y el WhatsApp/teléfono solo se muestran si tienes sesión iniciada.',
                ],
                [
                    'q' => '¿Puedo editar o suspender un artículo que ya publiqué?',
                    'a' => 'Sí. En tu cuenta, Marketplace, cada anuncio tiene Editar y Suspender. Si estás logueado como autor, también verás el menú de tres puntos en tu tarjeta del listado y un botón Editar en la ficha pública. Al suspenderlo deja de verse en el listado; puedes volver a Activarlo. Si la administración lo suspendió, no podrás editarlo ni reactivarlo: contacta al equipo.',
                ],
                [
                    'q' => '¿Cuántas fotos puedo subir a un artículo?',
                    'a' => 'Hasta 3 fotos por anuncio (JPG, PNG o WEBP). En la ficha se ven como galería: miniaturas abajo y clic para ver la imagen grande.',
                ],
            ],
        ],
        [
            'id' => 'tienda',
            'titulo' => 'Tienda, pedidos y monedero',
            'icon' => 'fa-cart-shopping',
            'items' => [
                [
                    'q' => '¿Cómo compro en la tienda del portal?',
                    'a' => 'Cuando la tienda en línea esté activa, agrega productos al carrito, completa el pedido y elige el medio de pago disponible (por ejemplo Culqi o flujos Yape/Plin según configuración).',
                ],
                [
                    'q' => '¿Qué es el monedero?',
                    'a' => 'Es el saldo asociado a tu cuenta para operaciones del portal (compras, abonos o devoluciones cuando apliquen). Las recargas voluntarias no se cambian a efectivo. Los movimientos quedan en tu panel.',
                ],
                [
                    'q' => '¿Si devuelvo un producto me reembolsan al mismo medio de pago?',
                    'a' => 'Por defecto, una devolución aprobada de la tienda del portal se abona al monedero. Si pides expresamente el reembolso al medio original (u otro habilitado), el equipo lo evalúa y, de proceder, lo gestiona. Eso no limita tus derechos como consumidor (Ley 29571). El detalle está en Términos, sección Devoluciones.',
                ],
                [
                    'q' => '¿Dónde veo mis pedidos y facturación?',
                    'a' => 'En tu cuenta: Mis pedidos y Mis Facturaciones (comprobantes), cuando estén habilitadas para tu usuario.',
                ],
            ],
        ],
        [
            'id' => 'sorteos',
            'titulo' => 'Sorteos',
            'icon' => 'fa-gift',
            'items' => [
                [
                    'q' => '¿Cómo participo en los sorteos?',
                    'a' => 'Consulta Sorteos en el portal. Los miembros de la Comunidad suelen recibir un ticket automático en sorteos vigentes; revisa las bases de cada sorteo en la ficha correspondiente.',
                ],
                [
                    'q' => '¿Un afiliado puede proponer un sorteo?',
                    'a' => 'Sí, afiliados con negocio activo pueden proponer sorteos gratuitos desde su cuenta. Quedan en revisión y solo se publican tras la aprobación del administrador.',
                ],
            ],
        ],
        [
            'id' => 'contenido',
            'titulo' => 'Noticias, publicaciones y Conoce Chincha',
            'icon' => 'fa-newspaper',
            'items' => [
                [
                    'q' => '¿Cómo leo las noticias?',
                    'a' => 'En Noticias encontrarás el listado y el detalle de cada nota. Puedes filtrar por categoría cuando esté disponible.',
                ],
                [
                    'q' => '¿Quién puede crear publicaciones?',
                    'a' => 'Publicar a nombre de tu usuario requiere membresía activa de la Comunidad. Publicar en nombre de un negocio o de un punto de la guía requiere ser titular o gestor autorizado de ese perfil.',
                ],
                [
                    'q' => '¿Dónde veo el feed de publicaciones?',
                    'a' => 'En Red Social (/red_social) verás el feed de publicaciones de la comunidad, con accesos laterales a recomendados, empleos, eventos y más. Desde ahí, si tienes sesión y membresía (o un negocio activo), también puedes crear publicaciones.',
                ],
                [
                    'q' => '¿Qué es Conoce Chincha?',
                    'a' => 'Es el módulo editorial sobre la provincia (historia y cultura). Puedes recorrerlo en /conoce_chincha o desde enlaces del portal; se actualiza según lo publicado por el equipo.',
                ],
                [
                    'q' => '¿Quién está detrás de Chincha.pe?',
                    'a' => 'En Nosotros (/nosotros) conoces el propósito del portal. El perfil del CEO (Walter Almeyda) está en /ceo. La foto, textos del bloque principal y la galería se gestionan desde el panel de administración. Desde esa página también puedes unirte a la Comunidad.',
                ],
                [
                    'q' => '¿Cómo denuncio contenido que usa mi foto o marca sin permiso?',
                    'a' => 'Escribe a Contacto indicando que es una denuncia de propiedad intelectual. Incluye tu contacto, la URL del contenido, qué derecho alegas y una declaración de buena fe. El equipo puede ocultar o retirar el contenido mientras revisa. El detalle está en Términos (propiedad intelectual y denuncias).',
                ],
            ],
        ],
        [
            'id' => 'encuestas',
            'titulo' => 'Encuestas',
            'icon' => 'fa-poll',
            'items' => [
                [
                    'q' => '¿Qué tipo de encuestas hay?',
                    'a' => 'Hay sondeos de temas públicos (opinión local, no oficiales) y encuestas sobre el portal para mejorar Chincha.pe. Se listan en /encuestas.',
                ],
                [
                    'q' => '¿Necesito cuenta para responder?',
                    'a' => 'Sí. Debes iniciar sesión. Cada cuenta puede enviar una sola respuesta por encuesta.',
                ],
                [
                    'q' => '¿Se ven los resultados?',
                    'a' => 'Solo si la encuesta lo permite. En ese caso puedes ver totales agregados después de responder. El detalle individual lo administra el equipo del portal.',
                ],
            ],
        ],
        [
            'id' => 'privacidad',
            'titulo' => 'Privacidad, términos y contacto',
            'icon' => 'fa-shield-halved',
            'items' => [
                [
                    'q' => '¿Dónde leo las reglas del sitio?',
                    'a' => 'En Términos de servicio y Política de privacidad (enlaces habituales en el pie o páginas legales). Allí se detallan usos del directorio, comunidad, marketplace, pagos, encuestas y tratamiento de datos.',
                ],
                [
                    'q' => '¿Qué cookies usan y cómo activo los mapas?',
                    'a' => 'Hay cookies necesarias (sesión, carrito, seguridad). Los mapas (Google Maps u OpenStreetMap) se cargan para mostrar ubicaciones; verás un aviso la primera vez. Si eliges «Solo necesarias», los mapas quedan desactivados hasta que pulses «Activar mapa» o «Entendido». Puedes cambiar la opción en el pie («Cookies y mapas») o en la Política de privacidad.',
                ],
                [
                    'q' => '¿Cómo ejerzo mis derechos ARCO (acceso, rectificación, cancelación u oposición)?',
                    'a' => 'En la Política de privacidad verás el correo o teléfono ARCO configurados por el responsable, el plazo orientativo de atención (días hábiles) y los datos de identidad (razón social, RUC, domicilio). También puedes usar Contacto indicando que es una solicitud ARCO. La publicidad puedes cambiarla en Mi cuenta.',
                ],
                [
                    'q' => '¿Cómo contacto al equipo del portal?',
                    'a' => 'Usa Contacto para enviar un mensaje con tus datos y el asunto. También puedes escribir por los canales de redes o WhatsApp indicados en el pie cuando estén configurados. Para privacidad/ARCO prioriza el correo indicado en la Política de privacidad.',
                ],
                [
                    'q' => 'Si hay una falla, ¿pueden recuperar el portal?',
                    'a' => 'El equipo técnico puede restaurar copias internas de la base de datos y de los archivos subidos para continuidad del servicio. Esas copias las administra solo el personal autorizado y no se publican. No sustituyen que tú conserves tus propios respaldos de lo que te importe.',
                ],
                [
                    'q' => '¿Cómo envío una sugerencia o idea de mejora?',
                    'a' => 'En Sugerencias (/sugerencias) eliges el tipo (sugerencia, recomendación o mejora), dejas tu nombre, correo y mensaje; puedes adjuntar una imagen opcional. No hace falta cuenta. No sustituye Contacto ni el Libro de reclamaciones.',
                ],
                [
                    'q' => '¿Cómo me suscribo al newsletter de promociones?',
                    'a' => 'En el pie de cualquier página indica tu correo, marca el consentimiento y pulsa Suscribirme. Te enviaremos un enlace para confirmar (válido unas 48 horas). Si no te llega, puedes solicitar otro correo de confirmación cada 5 minutos. Al confirmar quedarás activo y podrás recibir un correo de bienvenida y ofertas. No hace falta tener cuenta. Hay límites de frecuencia por seguridad ante abusos.',
                ],
                [
                    'q' => '¿Cómo me doy de baja del newsletter?',
                    'a' => 'Usa el enlace «Cancelar suscripción» de cualquier correo del newsletter. Confirma la baja en la página que se abre. También puedes ejercer oposición ARCO por los canales de la Política de privacidad.',
                ],
                [
                    'q' => '¿Qué es el Libro de reclamaciones?',
                    'a' => 'Es el canal formal (Ley 29571) para registrar un reclamo o una queja frente al proveedor del portal. En /libro_reclamaciones completas tus datos, describes el bien o servicio y recibes un número de hoja con constancia imprimible. El plazo orientativo es 15 días hábiles (reclamo) o 30 (queja).',
                ],
                [
                    'q' => '¿Este manual reemplaza los términos legales?',
                    'a' => 'No. Las preguntas frecuentes orientan el uso del portal. Ante cualquier diferencia, prevalecen los Términos y la Política de privacidad vigentes.',
                ],
            ],
        ],
    ];
}
