<?php
/**
 * Página "Política de Privacidad" del tema.
 * Incluida desde /privacidad.php (no acceder directamente).
 * Mantener iconos FA e índice al actualizar (skill actualizar-terminos-privacidad).
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/../../../includes/privacidad_responsable_helper.php';

$tituloWeb = htmlspecialchars($webConfig['titulo_web'] ?? 'ELON', ENT_QUOTES, 'UTF-8');
$resp = privacidad_responsable_desde_config(is_array($webConfig ?? null) ? $webConfig : []);
$respRazon = htmlspecialchars($resp['razon_social'] !== '' ? $resp['razon_social'] : ($webConfig['titulo_web'] ?? 'el operador del portal'), ENT_QUOTES, 'UTF-8');
$respRuc = htmlspecialchars($resp['ruc'], ENT_QUOTES, 'UTF-8');
$respDom = htmlspecialchars($resp['domicilio_completo'], ENT_QUOTES, 'UTF-8');
$respCorreo = htmlspecialchars($resp['correo_arco'], ENT_QUOTES, 'UTF-8');
$respTel = htmlspecialchars($resp['telefono_arco'], ENT_QUOTES, 'UTF-8');
$respPlazo = (int) $resp['plazo_arco_dias'];
$respEncargados = nl2br(htmlspecialchars($resp['encargados'], ENT_QUOTES, 'UTF-8'));
$respTransfer = nl2br(htmlspecialchars($resp['transferencias'], ENT_QUOTES, 'UTF-8'));
$contactoUrl = htmlspecialchars(site_url('contacto'), ENT_QUOTES, 'UTF-8');

$privacidadSecs = [
    ['id' => 'sec-1', 'icon' => 'fa-building', 'title' => 'Responsable del tratamiento'],
    ['id' => 'sec-2', 'icon' => 'fa-database', 'title' => 'Datos que recopilamos'],
    ['id' => 'sec-3', 'icon' => 'fa-bullseye', 'title' => 'Finalidades por servicio'],
    ['id' => 'sec-4', 'icon' => 'fa-cookie-bite', 'title' => 'Cookies, sesión y visitas'],
    ['id' => 'sec-5', 'icon' => 'fa-map-location-dot', 'title' => 'Mapas y geolocalización'],
    ['id' => 'sec-6', 'icon' => 'fa-right-to-bracket', 'title' => 'Acceso con Google u otras redes'],
    ['id' => 'sec-7', 'icon' => 'fa-credit-card', 'title' => 'Pagos y monedero'],
    ['id' => 'sec-8', 'icon' => 'fa-comments', 'title' => 'Contenido de usuarios y moderación'],
    ['id' => 'sec-9', 'icon' => 'fa-share-nodes', 'title' => 'Encargados, compartición y transferencias'],
    ['id' => 'sec-10', 'icon' => 'fa-clock', 'title' => 'Plazos de conservación'],
    ['id' => 'sec-11', 'icon' => 'fa-user-check', 'title' => 'Derechos ARCO y desactivación'],
    ['id' => 'sec-12', 'icon' => 'fa-child', 'title' => 'Menores de edad'],
    ['id' => 'sec-13', 'icon' => 'fa-shield-halved', 'title' => 'Seguridad'],
    ['id' => 'sec-14', 'icon' => 'fa-file-circle-plus', 'title' => 'Cambios en esta política'],
    ['id' => 'sec-15', 'icon' => 'fa-envelope', 'title' => 'Contacto'],
];
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Política de privacidad</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Política de privacidad</h1>
      </div>

      <p class="legal-page-panel__intro">
        En <?= $tituloWeb ?> protegemos tus datos personales conforme a la Ley N.° 29733, Ley de Protección de Datos Personales del Perú, y su reglamento. Esta política explica qué información usamos y para qué.
      </p>

      <nav class="legal-toc" aria-label="Índice de privacidad">
        <p class="legal-toc__title"><i class="fas fa-list" aria-hidden="true"></i> Contenido</p>
        <ol class="legal-toc__list">
          <?php foreach ($privacidadSecs as $i => $sec): ?>
            <li><a href="#<?= htmlspecialchars($sec['id'], ENT_QUOTES, 'UTF-8') ?>"><?= ($i + 1) ?>. <?= htmlspecialchars($sec['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
          <?php endforeach; ?>
        </ol>
      </nav>

      <div class="nosotros-texto legal-page-panel__body">

        <section class="legal-sec">
          <h2 id="sec-1" class="legal-sec__title"><i class="fas fa-building" aria-hidden="true"></i> 1. Responsable del tratamiento</h2>
          <p>
            El responsable del tratamiento de los datos personales tratados a través de este portal es
            <strong><?= $respRazon ?></strong><?php if ($respRuc !== ''): ?>, con RUC <strong><?= $respRuc ?></strong><?php endif; ?>,
            operador de <?= $tituloWeb ?> y de los servicios asociados a este sitio web.
          </p>
          <?php if ($respDom !== ''): ?>
          <p>
            Domicilio para notificaciones: <strong><?= $respDom ?></strong>.
          </p>
          <?php else: ?>
          <p>
            El domicilio fiscal o de notificación del responsable se publicará en esta sección cuando esté configurado en el panel de administración.
          </p>
          <?php endif; ?>
          <p>
            Para ejercer derechos ARCO o consultas sobre privacidad, usa los canales indicados en las secciones «Derechos ARCO» y «Contacto» de esta política.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-2" class="legal-sec__title"><i class="fas fa-database" aria-hidden="true"></i> 2. Datos que recopilamos</h2>
          <p>Según los servicios que uses, podemos tratar:</p>
          <p>
            <strong>Cuenta y registro:</strong> nombres, apellidos, DNI (y datos de consulta a servicios de identificación cuando aplique), correo, estado de verificación del correo, token temporal de verificación (hash y caducidad), token temporal de recuperación de contraseña (hash y caducidad; enlace de un solo uso enviado al correo registrado, con caducidad de 1 hora), contraseña cifrada (hash), WhatsApp/teléfono, sexo, fecha de nacimiento, si naciste o vives en Chincha, distrito de residencia, foto de perfil, y tu preferencia sobre comunicaciones comerciales o promocionales (opt-in libre: Sí o No; no condiciona el acceso a la cuenta). El DNI, nombres y apellidos no se editan desde Mi cuenta (quedan según el registro o la consulta de identificación); otras actualizaciones de datos personales desde tu panel no incluyen esos campos. En la recuperación de contraseña no pedimos DNI: la prueba de posesión es el acceso al buzón de correo mediante el enlace.
          </p>
          <p>
            <strong>Trabaja con nosotros:</strong> si postulas a un puesto del portal, tratamos nombres, apellidos, DNI, correo, teléfono/WhatsApp, mensaje, puestos elegidos y el archivo PDF de tu currículum, con fines de selección de personal. Esos datos los revisan el área de Personal y Administración. Conservamos la postulación y el CV durante noventa (90) días desde el envío; vencido ese plazo se eliminan totalmente de la base de datos y del panel administrativo (incluido el archivo PDF).
          </p>
          <p>
            <strong>Libro de reclamaciones:</strong> si registras una hoja virtual, tratamos nombres, tipo y número de documento, domicilio, distrito, teléfono, correo, descripción del bien o servicio, monto y referencia de pedido (si los indicas), el detalle del reclamo o queja, tu pedido al proveedor, la dirección IP y la fecha de registro, así como la respuesta administrativa cuando se emita, para atender la hoja conforme a la normativa de protección al consumidor.
          </p>
          <p>
            <strong>Sugerencias:</strong> si envías una sugerencia, recomendación o mejora, tratamos tu nombre, correo, teléfono (si lo indicas), el tipo y contenido del mensaje, la imagen adjunta cuando la subas, la dirección IP y la fecha de envío, y, si tienes sesión iniciada, el identificador de tu cuenta, para revisar ideas de mejora del portal.
          </p>
          <p>
            <strong>Encuestas:</strong> si respondes una encuesta (temas públicos o sobre el portal), asociamos tus respuestas a tu cuenta de usuario, la fecha de envío y, con fines de seguridad, la dirección IP. Las respuestas pueden usarse de forma agregada cuando la encuesta muestre resultados.
          </p>
          <p>
            <strong>Legajos:</strong> si registras un legajo desde tu cuenta, tratamos el tipo (juzgado o fiscalía), el número visible (por ejemplo LG/00000001-2026), los datos del proceso que completes (distrito, órgano, especialidad, materia, área y cargo del personal, y, si el primer registro es un expediente, su número y año, o si es un caso, su número, año y correlativo, montos y observaciones), el número asignado, los expedientes o casos que abras después (número judicial, cuaderno, caso, área, personal, cargo y si está registrado en el MEF) y el historial de cambios. El área actual del legajo es la del expediente o caso marcado como predeterminado. También tratamos los datos de las <strong>partes</strong> que agregues: nombre o razón social, documento, si es demandante o demandado, y datos de contacto, y cuáles de esas partes marcas en cada expediente o caso. En Catálogos de legajo y en Personal tratamos datos compartidos por las cuentas: el id que se asigna al guardar y los nombres de distrito, sede, órgano jurisdiccional, el distrito y la sede que tiene asignados, especialidad, materia y la especialidad que tiene asignada, vía procedimental, tipo de expediente o caso, área y cargo, y del personal el código, nombres, DNI, dirección, teléfono y correo. El legajo y esos catálogos no se muestran en el sitio público. La administración puede ver el listado y cambiar el estado. Si registras un documento, tratamos su tipo (ingreso o salida), el número asignado, el tipo de documento, el número, el año, la sumilla, procedencia, destinatario, fecha, observación, monto, las calificaciones, el plazo, el usuario que califica, el pronunciamiento y los PDF que adjuntes. También tratamos el historial de la bandeja: quién lo originó, quién lo recibe, el área, el personal y el cargo de destino, el estado del movimiento y la fecha de recepción. Esos documentos no se publican en el sitio abierto. El PDF se entrega a quien creó el documento, a quien es dueño del legajo o a quien participa en un movimiento de ese documento.
          </p>
          <p>
            <strong>Newsletter:</strong> si te suscribes desde el pie del sitio (sin necesidad de cuenta), tratamos tu correo electrónico, el consentimiento para recibir promociones y ofertas, la dirección IP, la fecha de alta, el estado de la suscripción (pendiente de confirmación, activa o baja) y tokens temporales en forma de hash para confirmar el correo (caducidad orientativa de 48 horas) y para darte de baja. Tras confirmar, puedes recibir un correo de bienvenida y campañas promocionales enviadas por el administrador.
          </p>
          <p>
            <strong>Facturación:</strong> tipo de comprobante (boleta o factura), DNI o RUC, razón social o nombres y dirección de facturación que figuren en tu cuenta o en el comprobante; y, cuando se emitan, los comprobantes asociados a tus compras (boleta, factura o nota de venta), su número, montos, estado (incluidos estados frente a SUNAT cuando aplique) y el enlace al PDF si está disponible.
          </p>
          <p>
            <strong>Directorio / afiliado:</strong> datos del negocio (nombre comercial, contacto, redes, ubicación, horarios, imágenes, catálogo de productos o servicios del perfil cuando el plan lo incluya, u otros campos del plan) asociados a su perfil público. También podemos mostrar fichas recopiladas de internet (nombre comercial, rubro, teléfonos, redes, descripción y, cuando se haya registrado, el enlace de la fuente), que no están verificadas ni vinculadas a una cuenta de afiliado.
          </p>
          <p>
            <strong>Contenido que publicas:</strong> alertas (texto, tipo, ubicación, fotos), avisos «Se busca» (solo miembros activos de la Comunidad: tipo persona/animal, datos descriptivos, fotos, ubicación, WhatsApp de contacto, recompensa opcional y, si es persona, documento policial de pérdida solo para moderación y el autor), eventos (datos del evento, fecha de la actividad, ventana de disponibilidad en el listado, banner de cabecera, banner de publicidad opcional, ubicación opcional, si eliges mostrar el mapa o permitir comentarios y, si publicas como administrador, si se muestra tu nombre), empleos/vacantes, publicaciones del feed de Red Social, comentarios (incluido en fichas de eventos o Festividades cuando estén habilitados), reacciones (“me encantan”), valoraciones en perfiles del directorio, aportes a guía, anuncios del Marketplace u otros UGC. Las <strong>Festividades</strong> del calendario anual las publica el equipo (no son un envío de la comunidad); si las visitas, aplican las mismas reglas de consulta pública y de visitas técnicas que en eventos. Si dejas un comentario en una ficha que lo permita, el texto se asocia a tu cuenta.
          </p>
          <p>
            <strong>Marketplace:</strong> título, descripción, precio, condición, categoría, hasta tres imágenes (galería pública), distrito/ubicación, WhatsApp y teléfono del anuncio, visitas y la fecha en que el vendedor se unió. También tratamos valoraciones (puntuación y comentario) y reportes que los usuarios autenticados envían sobre un vendedor. El contenido del anuncio activo, las visitas, la valoración y la fecha de alta del vendedor son visibles al público; el <strong>nombre del vendedor</strong> y los datos de contacto se muestran solo a usuarios autenticados. Si suspendes el anuncio desde tu cuenta, deja de mostrarse en el listado.
          </p>
          <p>
            <strong>Compras:</strong> pedidos, direcciones de entrega, comprobantes de facturación asociados a tu cuenta, movimientos de monedero, vouchers de pago y evidencias de devolución.
          </p>
          <p>
            <strong>Comunidad (membresía):</strong> el estado de tu membresía (pendiente de pago, en revisión, verificada, vencida o cancelada), el periodo elegido (mensual o anual) y su vigencia, la fecha límite del plazo de pago cuando estés pendiente, el historial de pagos de la membresía (monto, periodo, método Yape/Plin/cupón, referencia y comprobante/voucher subido) y su verificación. Al verificar el pago te enviamos un correo de bienvenida a la Comunidad. Si tu pago está pendiente, podemos enviarte un correo recordatorio con los días restantes del plazo de siete (7) días. La membresía habilita beneficios como publicar como usuario, enviar eventos y vacantes, y participar en sorteos. Para recordarte un pago pendiente también podemos usar los datos de contacto de tu cuenta (WhatsApp o teléfono).
          </p>
          <p>
            <strong>Uso técnico:</strong> IP, tipo de navegador, páginas visitadas, fecha/hora, favoritos e historial de visitas a productos o afiliados cuando el sitio lo registre. También podemos registrar la IP asociada a intentos fallidos de acceso, límites de frecuencia (rate limit) y, si corresponde, un bloqueo temporal o indefinido por seguridad, con eventos de seguimiento para prevenir abusos.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-3" class="legal-sec__title"><i class="fas fa-bullseye" aria-hidden="true"></i> 3. Finalidades por servicio</h2>
          <p>Usamos los datos para:</p>
          <p>
            crear y mantener tu cuenta; enviar y procesar el correo de verificación de cuenta (enlace temporal); enviar y procesar el correo de recuperación de contraseña (enlace temporal de un solo uso); completar tu perfil; operar el directorio y la afiliación (incluido el plan y periodo de facturación mensual, trimestral o anual, el catálogo de negocios del directorio cuando esté habilitado, y fichas recopiladas de internet con enlace a la fuente cuando exista); mostrar guía, eventos, Festividades, alertas, avisos «Se busca», empleos, publicaciones y los legajos, expedientes, casos, documentos y la bandeja de tu cuenta; vincular puntos de la guía turística a cuentas mediante código de asociación (confirmación al usuario y aviso operativo a la administración), recibir solicitudes de código con el correo indicado y datos de la cuenta del solicitante hacia el correo de notificaciones administrativas, y enviar invitaciones de asociación desde la administración (código, datos del punto, QR/enlace de la ficha y acceso a registro) al correo indicado por el administrador; evaluar postulaciones de «Trabaja con nosotros» (incluidas notas u observaciones internas del administrador); atender hojas del Libro de reclamaciones virtual y emitir la respuesta correspondiente; recibir y revisar sugerencias, recomendaciones o mejoras enviadas desde el portal; administrar el newsletter del pie del sitio (confirmación de correo, bienvenida y envío de promociones u ofertas a suscriptores activos); administrar encuestas de temas públicos y de mejora del portal (incluidos totales agregados cuando corresponda); registrar y conservar los legajos de tu cuenta, sus expedientes, partes e historial, y permitir que la administración cambie su estado; procesar pedidos, entregas y comprobantes de facturación asociados a tu cuenta (emisión, consulta y descarga cuando corresponda); administrar monedero y devoluciones; gestionar la membresía de la Comunidad, sus pagos y los recordatorios de pago pendiente; publicar y mostrar anuncios del Marketplace y permitir el contacto entre comprador y vendedor cuando el comprador tenga cuenta; gestionar valoraciones y reportes de vendedores del Marketplace; gestionar sorteos (incluida la moderación de sorteos propuestos por afiliados) o cupones cuando participes; moderar contenidos (incluidas alertas, avisos «Se busca» y eventos en revisión); mejorar el sitio; y cumplir obligaciones legales.
          </p>
          <p>
            Al completar el perfil te pedimos que declares si autorizas o no el envío de comunicaciones comerciales o promocionales (correo, WhatsApp u otros canales habilitados). Esa autorización es <strong>opcional</strong>: puedes elegir «No autorizo» e ingresar a tu cuenta igual. Solo enviaremos publicidad vinculada a la cuenta si autorizaste («Sí»). Puedes cambiar esta preferencia en Mi cuenta cuando quieras. De forma independiente, puedes suscribirte al <strong>newsletter</strong> desde el pie del sitio (doble confirmación por correo, con posibilidad de solicitar un nuevo enlace cada cinco minutos y límites de frecuencia ante abusos) para recibir promociones y ofertas; esa suscripción no exige cuenta y puedes darte de baja con el enlace de cada campaña o página de baja. Las notificaciones operativas del servicio (pedidos, seguridad, verificación de correo, recuperación de contraseña, correo de bienvenida tras confirmar tu cuenta, correo de bienvenida a la Comunidad cuando tu pago de membresía queda verificado, avisos de cuenta) pueden enviarse cuando corresponda, con independencia de la preferencia de publicidad de la cuenta. También puedes oponerte al tratamiento de marketing contactándonos (derechos ARCO), dándote de baja del newsletter o desactivando tu cuenta.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-4" class="legal-sec__title"><i class="fas fa-cookie-bite" aria-hidden="true"></i> 4. Cookies, sesión y visitas</h2>
          <p>
            Usamos cookies y almacenamiento necesarios para operar el sitio: sesión de usuario, carrito, la opción “Recordarme” (p. ej. cookie de correo recordado), seguridad (CSRF) y preferencias técnicas. Estas cookies son imprescindibles para el funcionamiento básico.
          </p>
          <p>
            Además puedes elegir si permites <strong>cookies o cargas de terceros</strong> asociadas a mapas (por ejemplo Google Maps u OpenStreetMap/Leaflet). La primera visita muestra un aviso: los mapas pueden cargarse para que el directorio y módulos similares funcionen; si eliges «Solo necesarias», no cargaremos esos servicios hasta que pulses «Activar mapa» o «Entendido». Esa preferencia se guarda en una cookie de primer partido y en el almacenamiento local del navegador (hasta unos 180 días) y puedes cambiarla cuando quieras desde el enlace «Cookies y mapas» del pie o en <a href="#preferencias-cookies" data-chincha-consent-open>#preferencias-cookies</a>. Puedes limitar cookies en el navegador; algunas funciones podrían dejar de operar correctamente.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-5" class="legal-sec__title"><i class="fas fa-map-location-dot" aria-hidden="true"></i> 5. Mapas y geolocalización</h2>
          <p>
            En directorio, guía, alertas, avisos «Se busca», eventos, contacto, checkout u otros módulos podemos mostrar mapas mediante proveedores externos, incluida la vista 360° / Street View de Google Maps cuando un punto de la guía tenga ese enlace registrado. Esos servicios solo se cargan si autorizas «mapas y terceros» (o al pulsar «Activar mapa»). Al activarlos, el proveedor puede recibir datos técnicos de tu navegador (p. ej. IP, dispositivo) según su propia política. Las coordenadas o referencias de ubicación que indiques en un reporte, aviso de búsqueda, evento, dirección o perfil se usan para ubicar el contenido en el mapa y no para comercializar tu posición en tiempo real.
          </p>
          <p>
            La geolocalización del dispositivo (GPS del navegador), cuando el formulario lo ofrece, solo se solicita tras una acción tuya explícita (por ejemplo un botón para usar tu ubicación) y con el permiso del navegador.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-6" class="legal-sec__title"><i class="fas fa-right-to-bracket" aria-hidden="true"></i> 6. Acceso con Google u otras redes</h2>
          <p>
            Si inicias sesión con un proveedor externo habilitado (p. ej. Google o Facebook), recibimos los datos básicos que autorices en ese flujo (nombre, correo y, si lo permites, foto). No accedemos a tu contraseña del proveedor. El correo recibido de ese proveedor se marca como verificado. Al crear la cuenta por primera vez podemos enviarte un correo de bienvenida con enlaces a tu panel, la Comunidad y los textos legales. Tras el primer acceso (o si tu cuenta aún no tiene DNI o celular/WhatsApp), debes completar el perfil en el portal, incluido el DNI con consulta a servicios de identificación cuando esté disponible y un número de celular o WhatsApp válido. Revisa también la política de privacidad de ese tercero.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-7" class="legal-sec__title"><i class="fas fa-credit-card" aria-hidden="true"></i> 7. Pagos y monedero</h2>
          <p>
            Los pagos con tarjeta suelen procesarse en pasarelas externas (p. ej. Culqi); nosotros no almacenamos el número completo de tu tarjeta. En pagos Yape/Plin (por ejemplo recargas de monedero o la membresía de la Comunidad) podemos guardar el comprobante (voucher) y su referencia para validación posterior por el equipo administrativo. En la membresía de la Comunidad puedes unirte antes de pagar; dispones de siete (7) días para subir tu comprobante o cupón eligiendo plan mensual o anual. Hasta que subas tu comprobante y sea verificado, tu membresía permanece «pendiente de pago» o «en revisión», y podemos contactarte por correo (recordatorio de plazo) o por los datos que registraste (por ejemplo WhatsApp o teléfono) para recordarte el pago. Si el plazo vence sin pago, la membresía se anula. El monedero registra saldo y movimientos necesarios para operar el servicio. Para la facturación de la tienda podemos enviar datos de tu comprobante a proveedores de facturación electrónica o a SUNAT según la configuración vigente.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-8" class="legal-sec__title"><i class="fas fa-comments" aria-hidden="true"></i> 8. Contenido de usuarios y moderación</h2>
          <p>
            El contenido que publicas es visible según las reglas de cada módulo (público, autenticado, en revisión, etc.), incluidos los anuncios del Marketplace, vacantes, eventos, alertas y avisos «Se busca». En «Se busca», el documento policial de pérdida no se publica en la ficha abierta: lo revisa la moderación y permanece accesible al autor del aviso. Podemos revisar, ocultar o eliminar contenidos ilícitos u ofensivos, y conservar registros de moderación cuando sea necesario para seguridad o cumplimiento. Si un tercero denuncia que un contenido vulnera derechos de propiedad intelectual, podemos tratar los datos de la denuncia y del contenido afectado para evaluar el caso, aplicar un retiro provisional o definitivo y responder al denunciante o al autor según el procedimiento descrito en los Términos de servicio. En el Marketplace, el nombre del vendedor y los datos de contacto solo se muestran a usuarios autenticados.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-9" class="legal-sec__title"><i class="fas fa-share-nodes" aria-hidden="true"></i> 9. Encargados, compartición y transferencias</h2>
          <p>
            No vendemos tus datos personales. Solo los compartimos cuando es necesario para operar el servicio o cumplir la ley: pasarelas de pago, servicios de transporte o entrega, proveedores de mapas o autenticación, facturación electrónica, correo transaccional, o autoridades cuando la ley lo exija. Reciben la información mínima para su función. Las postulaciones de «Trabaja con nosotros» las revisan internamente el área de Personal y Administración. En el Marketplace, el contenido del anuncio (título, fotos, precio, visitas, valoración y fecha en que el vendedor se unió) es visible al público; el nombre del vendedor y los datos de contacto (WhatsApp/teléfono) se muestran solo a usuarios autenticados para que puedan contactar al vendedor.
          </p>
          <?php if ($respEncargados !== ''): ?>
          <p><strong>Encargados y proveedores de tratamiento:</strong></p>
          <p><?= $respEncargados ?></p>
          <?php endif; ?>
          <?php if ($respTransfer !== ''): ?>
          <p><strong>Transferencias internacionales:</strong></p>
          <p><?= $respTransfer ?></p>
          <?php else: ?>
          <p>
            Si un proveedor trata datos fuera del Perú (por ejemplo mapas, OAuth, pagos o SMTP), ello ocurre solo en la medida necesaria para prestar el servicio, conforme a las condiciones de ese proveedor.
          </p>
          <?php endif; ?>
        </section>

        <section class="legal-sec">
          <h2 id="sec-10" class="legal-sec__title"><i class="fas fa-clock" aria-hidden="true"></i> 10. Plazos de conservación</h2>
          <p>
            Conservamos tus datos mientras tu cuenta esté activa y por los plazos adicionales que exijan normas contables, tributarias o comerciales. Las postulaciones de «Trabaja con nosotros» (datos del candidato y CV en PDF) se eliminan totalmente a los noventa (90) días desde el envío. Los tokens de verificación de correo y de recuperación de contraseña se guardan solo como hash y se invalidan al usarse o al caducar (verificación: hasta 24 horas; recuperación: 1 hora). Los tokens de confirmación del newsletter caducan en aproximadamente 48 horas; el registro de suscripción se conserva mientras esté activo y, tras la baja, el correo puede permanecer marcado como dado de baja para respetar tu oposición a nuevos envíos. Los registros de bloqueo de IP y eventos de seguridad asociados se conservan mientras sean necesarios para proteger el servicio y atender reclamos. El equipo técnico puede generar <strong>copias de seguridad internas</strong> (base de datos y archivos subidos) para continuidad del servicio; esas copias las administra solo el personal autorizado, se rotan en el servidor y no se publican.             Cuando ya no sean necesarios, los eliminamos o anonimizamos de forma segura, salvo obligaciones legales de retención.
          </p>
          <p>
            Los legajos, sus expedientes o casos, las partes, las marcas de partes por expediente, los documentos, sus PDF, el historial de la bandeja, el personal, los catálogos del proceso y el historial se conservan mientras se usen en la cuenta. Anular un legajo, un expediente o un documento, o inactivar un catálogo o a una persona, no borra esos datos.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-11" class="legal-sec__title"><i class="fas fa-user-check" aria-hidden="true"></i> 11. Derechos ARCO y desactivación</h2>
          <p>
            Puedes ejercer tus derechos de <strong>acceso, rectificación, cancelación y oposición</strong> (ARCO), así como revocar autorizaciones cuando corresponda, respecto de tus datos personales.
          </p>
          <p>
            <strong>Canal preferente:</strong>
            <?php if ($respCorreo !== ''): ?>
              correo <a href="mailto:<?= $respCorreo ?>"><?= $respCorreo ?></a><?php if ($respTel !== ''): ?>;
              también <?= $respTel ?><?php endif; ?>.
            <?php elseif ($respTel !== ''): ?>
              <?= $respTel ?>.
            <?php else: ?>
              el formulario de <a href="<?= $contactoUrl ?>">Contacto</a> del sitio (indica que tu solicitud es sobre derechos ARCO).
            <?php endif; ?>
            También puedes usar <a href="<?= $contactoUrl ?>">Contacto</a> y, para publicidad de la cuenta, cambiar la preferencia en Mi cuenta o desactivar tu cuenta cuando esa opción esté disponible. Si te suscribiste al newsletter del pie del sitio, puedes oponerte a nuevos envíos con el enlace de baja incluido en cada correo promocional o en la página de baja del portal.
          </p>
          <p>
            <strong>Plazo orientativo de atención:</strong> <?= $respPlazo ?> días hábiles contados desde que recibamos tu solicitud completa (y, si aplica, la acreditación de identidad). Si necesitamos información adicional, el plazo puede computarse desde que la completes. Revocar la publicidad no te impide seguir usando el servicio; los avisos operativos del portal pueden seguir enviándose cuando correspondan.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-12" class="legal-sec__title"><i class="fas fa-child" aria-hidden="true"></i> 12. Menores de edad</h2>
          <p>
            El sitio está dirigido solo a personas de 18 años o más. No recopilamos a sabiendas datos de menores para crear cuentas. Si detectamos una cuenta de un menor, podemos desactivarla y eliminar o anonimizar sus datos conforme a la ley.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-13" class="legal-sec__title"><i class="fas fa-shield-halved" aria-hidden="true"></i> 13. Seguridad</h2>
          <p>
            Aplicamos medidas razonables: contraseñas con hash, tokens CSRF, captcha en formularios sensibles e intentos fallidos, enlaces de recuperación de contraseña con token hasheado y caducidad corta, límites de frecuencia por IP y, cuando detectamos ataques o usos indebidos reiterados, el bloqueo de la dirección IP (manual o automático) mostrando una pantalla de acceso restringido. Conservamos registros técnicos de esos eventos para seguridad del servicio. Ningún sistema es 100&nbsp;% invulnerable; cuida tu contraseña y no la compartas.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-14" class="legal-sec__title"><i class="fas fa-file-circle-plus" aria-hidden="true"></i> 14. Cambios en esta política</h2>
          <p>
            Podemos actualizar esta política al agregar funciones o cambiar normas aplicables. Publicaremos la versión vigente en esta página y, si los cambios son importantes, lo informaremos por los canales habituales.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-15" class="legal-sec__title"><i class="fas fa-envelope" aria-hidden="true"></i> 15. Contacto</h2>
          <p>
            Para dudas sobre esta política o el tratamiento de tus datos:
            <?php if ($respCorreo !== ''): ?>
              escribe a <a href="mailto:<?= $respCorreo ?>"><?= $respCorreo ?></a><?php if ($respTel !== ''): ?>
              o comunícate al <?= $respTel ?><?php endif; ?>.
            <?php else: ?>
              usa la sección de <a href="<?= $contactoUrl ?>">Contacto</a> del sitio.
            <?php endif; ?>
            También puedes emplear Contacto para mensajes generales no ARCO. Atenderemos tus consultas con la mayor claridad posible.
          </p>
          <?php if ($respRazon !== '' || $respRuc !== '' || $respDom !== ''): ?>
          <p>
            Responsable:
            <strong><?= $respRazon ?></strong><?php if ($respRuc !== ''): ?> (RUC <?= $respRuc ?>)<?php endif; ?><?php if ($respDom !== ''): ?>;
            domicilio <?= $respDom ?><?php endif; ?>.
          </p>
          <?php endif; ?>
        </section>

      </div>
    </article>
  </div>
</main>
