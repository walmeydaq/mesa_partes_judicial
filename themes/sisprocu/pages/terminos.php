<?php
/**
 * Página "Términos de Servicio" del tema.
 * Incluida desde /terminos.php (no acceder directamente).
 * Mantener iconos FA e índice al actualizar (skill actualizar-terminos-privacidad).
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWeb = htmlspecialchars($webConfig['titulo_web'] ?? 'ELON', ENT_QUOTES, 'UTF-8');
$diasDev = defined('CREDITO_DEVOLUCION_DIAS') ? (int) CREDITO_DEVOLUCION_DIAS : 7;

$terminosSecs = [
    ['id' => 'sec-1', 'icon' => 'fa-landmark', 'title' => 'Sobre el Portal y ' . ($webConfig['titulo_web'] ?? 'el sitio')],
    ['id' => 'sec-2', 'icon' => 'fa-handshake', 'title' => 'Aceptación y capacidad'],
    ['id' => 'sec-3', 'icon' => 'fa-user', 'title' => 'Cuentas, registro y completar datos'],
    ['id' => 'sec-4', 'icon' => 'fa-right-to-bracket', 'title' => 'Acceso con Google u otras redes'],
    ['id' => 'sec-5', 'icon' => 'fa-store', 'title' => 'Directorio de negocios y afiliación'],
    ['id' => 'sec-6', 'icon' => 'fa-map-location-dot', 'title' => 'Guía turística'],
    ['id' => 'sec-7', 'icon' => 'fa-calendar-days', 'title' => 'Eventos locales'],
    ['id' => 'sec-8', 'icon' => 'fa-triangle-exclamation', 'title' => 'Alertas ciudadanas'],
    ['id' => 'sec-se-busca', 'icon' => 'fa-magnifying-glass', 'title' => 'Se busca'],
    ['id' => 'sec-9', 'icon' => 'fa-briefcase', 'title' => 'Empleos'],
    ['id' => 'sec-10', 'icon' => 'fa-newspaper', 'title' => 'Publicaciones, comentarios y reacciones'],
    ['id' => 'sec-11', 'icon' => 'fa-users', 'title' => 'Noticias, comunidad y contenidos editoriales'],
    ['id' => 'sec-12', 'icon' => 'fa-basket-shopping', 'title' => 'Marketplace'],
    ['id' => 'sec-13', 'icon' => 'fa-book-open', 'title' => 'Catálogo de negocios del directorio'],
    ['id' => 'sec-14', 'icon' => 'fa-tags', 'title' => 'Catálogo de la tienda, precios y disponibilidad'],
    ['id' => 'sec-15', 'icon' => 'fa-cart-shopping', 'title' => 'Carrito y Pedido Previo'],
    ['id' => 'sec-16', 'icon' => 'fa-credit-card', 'title' => 'Pagos y entrega'],
    ['id' => 'sec-17', 'icon' => 'fa-file-invoice', 'title' => 'Facturación y comprobantes'],
    ['id' => 'sec-18', 'icon' => 'fa-wallet', 'title' => 'Monedero de tienda'],
    ['id' => 'sec-19', 'icon' => 'fa-rotate-left', 'title' => 'Devoluciones'],
    ['id' => 'sec-20', 'icon' => 'fa-gift', 'title' => 'Sorteos, promociones y cupones'],
    ['id' => 'sec-21', 'icon' => 'fa-shield-halved', 'title' => 'Uso permitido, seguridad y sanciones'],
    ['id' => 'sec-22', 'icon' => 'fa-copyright', 'title' => 'Propiedad intelectual, UGC y denuncias'],
    ['id' => 'sec-23', 'icon' => 'fa-scale-balanced', 'title' => 'Limitación de responsabilidad'],
    ['id' => 'sec-24', 'icon' => 'fa-user-slash', 'title' => 'Suspensión y desactivación de cuenta'],
    ['id' => 'sec-25', 'icon' => 'fa-file-circle-plus', 'title' => 'Cambios en los términos'],
    ['id' => 'sec-26', 'icon' => 'fa-envelope', 'title' => 'Ley aplicable y contacto'],
    ['id' => 'sec-27', 'icon' => 'fa-poll', 'title' => 'Encuestas'],
    ['id' => 'sec-legajos', 'icon' => 'fa-folder-open', 'title' => 'Legajos y documentos'],
];
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Términos de servicio</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Términos de servicio</h1>
      </div>

      <p class="legal-page-panel__intro">
        Condiciones de uso de <?= $tituloWeb ?>: portal de Chincha (directorio, guía, eventos, Festividades, alertas, empleos, comunidad y marketplace) y servicios de tienda en línea. Al usar el sitio aceptas estos términos.
      </p>

      <nav class="legal-toc" aria-label="Índice de términos">
        <p class="legal-toc__title"><i class="fas fa-list" aria-hidden="true"></i> Contenido</p>
        <ol class="legal-toc__list">
          <?php foreach ($terminosSecs as $i => $sec): ?>
            <li><a href="#<?= htmlspecialchars($sec['id'], ENT_QUOTES, 'UTF-8') ?>"><?= ($i + 1) ?>. <?= htmlspecialchars($sec['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
          <?php endforeach; ?>
        </ol>
      </nav>

      <div class="nosotros-texto legal-page-panel__body">

        <section class="legal-sec">
          <h2 id="sec-1" class="legal-sec__title"><i class="fas fa-landmark" aria-hidden="true"></i> 1. Sobre el Portal y <?= $tituloWeb ?></h2>
          <p>
            <?= $tituloWeb ?> es una plataforma digital orientada a la provincia de Chincha. Ofrece un directorio de negocios y afiliados, guía turística, eventos locales, Festividades, alertas ciudadanas, avisos «Se busca», bolsa de empleos, Red Social (feed de publicaciones), noticias y contenidos editoriales, un Marketplace de anuncios (miembros de la Comunidad y afiliados), así como catálogo y compra de productos (incluyendo sorteos y monedero cuando estén habilitados).
          </p>
          <p>
            Algunas funciones requieren cuenta de usuario. Otras son de consulta pública. El alcance exacto de cada servicio depende de la configuración vigente en el sitio.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-2" class="legal-sec__title"><i class="fas fa-handshake" aria-hidden="true"></i> 2. Aceptación y capacidad</h2>
          <p>
            Al acceder, registrarte, publicar contenido o realizar un pedido aceptas estos Términos de Servicio y la Política de Privacidad. Si no estás de acuerdo, no utilices la plataforma.
          </p>
          <p>
            Solo pueden registrarse y usar la cuenta personas de <strong>18 años o más</strong>. Al crear una cuenta declaras que cumples esa edad y que la información que proporciones es veraz y actualizada. No aceptamos registros de menores de edad, aunque cuenten con autorización de un adulto.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-3" class="legal-sec__title"><i class="fas fa-user" aria-hidden="true"></i> 3. Cuentas, registro y completar datos</h2>
          <p>
            El registro puede solicitar DNI (con consulta a servicios de identificación cuando esté disponible), nombres y apellidos, correo electrónico, contraseña y número de WhatsApp (celular peruano válido). Tras el registro te enviamos un <strong>correo de verificación</strong> con un enlace temporal (caduca en 24 horas) para confirmar que el correo te pertenece. Puedes omitir ese paso y continuar; mientras no verifiques, verás un aviso en tu cuenta y podrás solicitar el reenvío del correo. Al confirmar el correo te enviamos un <strong>mensaje de bienvenida</strong> con los beneficios de la cuenta, una invitación a unirte a la Comunidad y enlaces a los Términos y a la Política de privacidad. Tras el registro o al iniciar sesión (incluido el acceso con Google u otra red), es obligatorio completar el perfil: DNI (consultado en el servicio de identificación cuando esté disponible), sexo, fecha de nacimiento (debe acreditar 18 años o más), celular o WhatsApp si aún no lo registraste, si naciste o vives en Chincha y el distrito de residencia, y declarar si autorizas o no el envío de comunicaciones comerciales o promocionales. Esa autorización de publicidad es <strong>opcional</strong> (opt-in libre): puedes elegir «No autorizo» y usar la cuenta con normalidad. Puedes cambiar esta preferencia después en Mi cuenta. Si la fecha indica menos de 18 años, no podrás completar el registro. El <strong>DNI, nombres y apellidos</strong> quedan asociados a tu cuenta según el servicio de identificación y <strong>no pueden modificarse</strong> desde Mi cuenta; para una rectificación excepcional usa los canales ARCO descritos en la Política de privacidad.
          </p>
          <p>
            Eres responsable de la confidencialidad de tu contraseña y de la actividad realizada desde tu cuenta. Ante un acceso no autorizado, comunícalo de inmediato.
          </p>
          <p>
            Si olvidas tu contraseña, usa <strong>Recuperar contraseña</strong> desde Ingresar: (1) indicas el correo con el que te registraste y el código de seguridad (captcha); (2) si ese correo está asociado a una cuenta, te enviamos un mensaje con un <strong>enlace temporal</strong> para crear una nueva clave (el enlace caduca en <strong>1 hora</strong> y es de <strong>un solo uso</strong>; no pedimos DNI en este flujo); (3) al abrir el enlace eliges y confirmas la nueva contraseña. Por seguridad, la pantalla de solicitud muestra el mismo mensaje aunque el correo no exista, y limitamos intentos repetidos. También aplicamos tokens CSRF en formularios sensibles y captcha tras varios intentos fallidos de inicio de sesión.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-4" class="legal-sec__title"><i class="fas fa-right-to-bracket" aria-hidden="true"></i> 4. Acceso con Google u otras redes</h2>
          <p>
            Cuando esté habilitado, puedes iniciar sesión o crear cuenta mediante proveedores externos (por ejemplo Google o Facebook). En ese caso solo recibimos los datos básicos que autorices en el flujo del proveedor (nombre, correo y, si lo permites, foto). El correo asociado a ese acceso se considera verificado. Al crear la cuenta por primera vez con ese proveedor te enviamos un <strong>correo de bienvenida</strong> (si el envío SMTP está activo). Después debes completar tu perfil en el portal, incluido el DNI, un número de celular o WhatsApp válido y los demás datos obligatorios. Aplica también las condiciones de ese proveedor.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-5" class="legal-sec__title"><i class="fas fa-store" aria-hidden="true"></i> 5. Directorio de negocios y afiliación</h2>
          <p>
            El directorio muestra perfiles de negocios y afiliados (datos de contacto, ubicación, horarios, galería, catálogo u otras funciones según el plan contratado). Quien publique o gestione un perfil declara tener legitimidad para hacerlo y es responsable de la veracidad de la información. La visualización de mapas puede requerir tu consentimiento para cargar servicios de terceros, según la Política de privacidad.
          </p>
          <p>
            La afiliación y los planes se rigen por las condiciones y precios mostrados al suscribirse o renovar. Puedes contratar un periodo <strong>mensual</strong>, <strong>trimestral</strong> o <strong>anual</strong> según los precios configurados para cada plan. Podemos moderar, suspender o retirar perfiles que incumplan la ley o estos términos.
          </p>
          <p>
            El directorio también puede mostrar fichas marcadas como <strong>«Buscado en Internet con IA»</strong>: datos de negocios recopilados de fuentes públicas (con un enlace a la fuente cuando esté registrado). Esas fichas <strong>no están verificadas</strong>, <strong>no pertenecen a un afiliado</strong> y no equivalen a un plan Gratuito, Pro o Plus. La información es orientativa; confírmala con el establecimiento. Podemos corregir u omitir esas fichas cuando corresponda.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-6" class="legal-sec__title"><i class="fas fa-map-location-dot" aria-hidden="true"></i> 6. Guía turística</h2>
          <p>
            La guía turística ofrece información sobre lugares de interés. Parte del contenido puede ser aportada o gestionada por usuarios autorizados vinculados al perfil del punto. Con cuenta iniciada, desde la ficha pública («Solicitar gestionar perfil») puedes asociar el punto con un código entregado por la administración (también puede enviarse por correo como invitación con el código, el enlace/QR de la ficha y la opción de registrarte en el portal), o solicitar ese código indicando tu correo: la solicitud llega al correo de notificaciones configurado en el sitio e incluye los datos de tu cuenta. Algunas fichas pueden incluir videos (p. ej. YouTube) o una vista 360° / Street View de Google Maps cuando el administrador o el gestor del punto registre el enlace. La información de la guía es orientativa; verifica horarios, precios y condiciones antes de visitar un lugar.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-7" class="legal-sec__title"><i class="fas fa-calendar-days" aria-hidden="true"></i> 7. Eventos locales</h2>
          <p>
            Puedes consultar eventos locales publicados en el portal. Cualquier visitante puede verlos; para <strong>enviar un evento</strong> debes tener una <strong>cuenta iniciada</strong> y cumplir los requisitos de publicación indicados abajo.
          </p>
          <p>
            <strong>Publicar un evento</strong> requiere una <strong>membresía activa de la Comunidad</strong> (ver la sección de comunidad) o ser titular de al menos un <strong>negocio activo</strong> en el directorio. El envío queda sujeto a <strong>revisión del equipo</strong> antes de publicarse. Debes indicar la <strong>fecha del evento</strong> y el periodo en que estará <strong>disponible</strong> en /eventos (desde–hasta), e incluir una imagen de banner de cabecera; el banner de publicidad (que se muestra encima del mapa en la ficha) y la ubicación en mapa son opcionales. En el formulario puedes marcar si se muestra el mapa y si se permiten comentarios en la ficha. Si publicas con una cuenta de administrador, puedes marcar si se muestra tu nombre como publicador. Las imágenes que no se hayan cargado no se muestran.
          </p>
          <p>
            El organizador o publicador es responsable de la veracidad de fechas, lugares y condiciones. No garantizamos la realización de eventos de terceros. Podemos moderar, editar o retirar eventos que incumplan la ley o estos términos.
          </p>
          <p>
            El portal también muestra <strong>Festividades</strong>: fechas fijas de Chincha (por ejemplo Fiestas Patrias, Navidad o patronales) que se publican en el calendario de /festividades todos los años el mismo día y mes. Ese calendario lo carga el equipo; no es un envío de la comunidad. Cuando toca la fecha del año en curso, esas Festividades pueden aparecer también en la agenda de eventos. El detalle se abre en la ficha del evento.
          </p>
          <p>
            En cada ficha de evento o Festividad, el <strong>mapa</strong> se muestra si hay ubicación registrada y está habilitado (al publicar un evento puedes marcar esa opción; el equipo también puede activarla o desactivarla al revisar o editar). Los <strong>comentarios</strong> se habilitan de la misma forma: si están activos, cualquier visitante puede leerlos y, para escribir, debes tener <strong>cuenta iniciada</strong> (aplican las reglas de comentarios de estos términos). Podemos ocultar o retirar comentarios.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-8" class="legal-sec__title"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i> 8. Alertas ciudadanas</h2>
          <p>
            Las alertas ciudadanas permiten reportar situaciones de interés público (por ejemplo puntos críticos o incidencias), con ubicación en mapa y, cuando el formulario lo pida, fotografías. Para <strong>enviar una alerta</strong> debes tener una <strong>cuenta iniciada</strong>. El reporte queda sujeto a <strong>revisión del equipo</strong> antes de publicarse.
          </p>
          <p>
            Quien publica una alerta es responsable de su contenido: no uses este canal para denuncias falsas, difamación, datos sensibles ajenos o fines ilícitos. Las alertas no sustituyen a la Policía ni a emergencias (bomberos, SAMU, etc.). En situaciones de peligro llama a los números oficiales. Podemos moderar, editar o retirar alertas que incumplan estas reglas.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-se-busca" class="legal-sec__title"><i class="fas fa-magnifying-glass" aria-hidden="true"></i> 9. Se busca</h2>
          <p>
            El módulo <strong>Se busca</strong> permite publicar avisos de <strong>personas</strong> o <strong>animales</strong> extraviados, con fotos, ubicación aproximada en mapa, datos descriptivos, recompensa opcional y un número de WhatsApp de contacto (que puede ser distinto al de tu cuenta). Cualquier visitante puede consultar los avisos publicados. Para <strong>publicar</strong> debes tener una <strong>cuenta iniciada</strong> y una <strong>membresía activa de la Comunidad</strong> (ver la sección de comunidad). El aviso queda en <strong>revisión</strong> hasta que el equipo lo apruebe.
          </p>
          <p>
            Si el aviso es de una <strong>persona</strong>, debes adjuntar el <strong>documento policial de pérdida o denuncia</strong> (PDF o imagen). Ese documento lo revisa la moderación y puedes consultarlo en «Mis avisos»; <strong>no se muestra en la ficha pública</strong>. Declaras que tienes legitimidad para publicar los datos, que la información es veraz y que no usas el canal para hostigar, suplantar o difundir datos sensibles ajenos sin base legal. «Se busca» no sustituye a la Policía ni a los canales oficiales de búsqueda de personas. Podemos rechazar, retirar o cerrar avisos que incumplan estas reglas.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-9" class="legal-sec__title"><i class="fas fa-briefcase" aria-hidden="true"></i> 10. Empleos</h2>
          <p>
            La bolsa de empleos permite consultar vacantes publicadas en el portal. Cualquier visitante puede verlas; para <strong>publicar una vacante</strong> debes tener una <strong>cuenta iniciada</strong> y una <strong>membresía activa de la Comunidad</strong> (ver la sección de comunidad) o ser titular de al menos un <strong>negocio registrado</strong> en el directorio. Si el alta o el pago de tu negocio está <strong>en revisión</strong>, también puedes publicar vacantes mientras se verifica.
          </p>
          <p>
            El anunciante es responsable de la legalidad y veracidad de la oferta. <?= $tituloWeb ?> no es empleador de las vacantes publicadas por terceros ni intermedia el contrato laboral, salvo que se indique expresamente lo contrario. Podemos moderar, pausar o retirar ofertas que incumplan estos términos.
          </p>
          <p>
            La sección «Trabaja con nosotros» es un canal de postulación a puestos del propio portal. Al enviar el formulario declaras que tus datos y el CV en PDF son veraces. El envío no garantiza contratación. Las evaluaciones internas (notas u observaciones) son solo para Personal y Administración y no forman parte de tu perfil público. Conservamos la postulación y el CV durante 90 días; luego se eliminan totalmente del sistema.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-10" class="legal-sec__title"><i class="fas fa-newspaper" aria-hidden="true"></i> 11. Publicaciones, comentarios y reacciones</h2>
          <p>
            Cuando el servicio esté disponible, los usuarios con <strong>cuenta iniciada</strong> pueden crear publicaciones, dejar comentarios o reacciones (“me encantan”). El feed público de publicaciones se muestra en el módulo <strong>Red Social</strong> (<code>/red_social</code>). Te comprometes a no publicar contenido ilegal, ofensivo, engañoso o que viole derechos de terceros. Podemos aplicar filtros, moderación o retiro de contenido.
          </p>
          <p>
            <strong>Crear una publicación a nombre de tu usuario</strong> requiere una <strong>membresía activa de la Comunidad</strong> (ver la sección de comunidad). Sin esa membresía no puedes publicar como usuario.
          </p>
          <p>
            <strong>Publicar en nombre de un negocio</strong> del directorio o de un <strong>punto de la guía turística</strong> requiere ser titular o gestor autorizado de ese perfil. En esos casos no basta con tener solo una cuenta: debes estar vinculado al negocio o punto correspondiente.
          </p>
          <p>
            Comentar o reaccionar (“me encantan”) requiere iniciar sesión; no exige membresía de la Comunidad, salvo que indiquemos lo contrario en el sitio. Lo mismo aplica a los comentarios en la ficha de un <strong>evento</strong> o <strong>Festividad</strong> cuando esa ficha los tenga habilitados.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-11" class="legal-sec__title"><i class="fas fa-users" aria-hidden="true"></i> 12. Noticias, comunidad y contenidos editoriales</h2>
          <p>
            Las secciones de noticias, comunidad e historia u otros contenidos editoriales se ofrecen con fines informativos. Podemos actualizar o retirar piezas. Las opiniones de terceros no necesariamente reflejan la posición de <?= $tituloWeb ?>.
          </p>
          <p>
            <strong>Membresía de la Comunidad.</strong> Las cuentas de usuario pueden <strong>unirse a la Comunidad</strong> y suscribir una membresía <strong>mensual o anual</strong>. Unirse no requiere pago inmediato: al hacerlo, tu registro queda en estado «pendiente de pago» y dispones de <strong>siete (7) días</strong> para subir tu comprobante o aplicar un cupón, eligiendo el periodo (mensual o anual) y el precio vigente. Si no completas el pago dentro de ese plazo, la membresía se <strong>anula</strong> y vuelves al estado inicial (podrás unirte de nuevo). Los beneficios (crear publicaciones como usuario, publicar eventos locales y vacantes de empleo, y participar automáticamente en los sorteos, con un ticket por cada sorteo nuevo mientras la membresía esté vigente) se habilitan cuando registras tu pago. La vigencia es de un (1) mes o un (1) año según el plan elegido, contados desde su activación, y no se renueva automáticamente. El precio y los beneficios vigentes se muestran en el panel de la cuenta.
          </p>
          <p>
            Para verificar tu membresía debes <strong>subir tu comprobante de pago</strong> (por ejemplo Yape o Plin). Al enviarlo, tu membresía se activa y el pago queda <strong>«en revisión»</strong> hasta que el equipo administrativo lo verifique; luego pasa a <strong>«verificado»</strong>. Cuando el pago queda verificado te enviamos un <strong>correo de bienvenida a la Comunidad</strong> con los beneficios habilitados y enlaces a tu cuenta. Si usas un cupón que cubre el 100% del monto, la membresía queda verificada al validarlo y también recibes ese correo. Si la verificación resulta negativa (comprobante inválido, monto incorrecto o no identificable), el pago se marca como <strong>«rechazado»</strong> y la membresía vuelve a «pendiente de pago» con un nuevo plazo de siete (7) días para volver a subir el comprobante. Mientras tu pago esté pendiente, podemos recordártelo por correo electrónico (incluyendo los días restantes del plazo) y por los canales de contacto que registraste (por ejemplo WhatsApp o teléfono). La membresía es personal e intransferible y no otorga derecho a reembolso en efectivo.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-12" class="legal-sec__title"><i class="fas fa-basket-shopping" aria-hidden="true"></i> 13. Marketplace</h2>
          <p>
            El Marketplace es una vitrina de anuncios de productos o artículos publicados por miembros activos de la Comunidad o por titulares de negocios afiliados activos en el directorio. Cualquier visitante puede consultar los anuncios (título, fotos, precio, descripción, fecha en que el vendedor se unió, visitas y valoración). El <strong>nombre del vendedor</strong> y los datos para <strong>contactarlo</strong> (WhatsApp o teléfono) solo se muestran si tienes una <strong>cuenta iniciada</strong>.
          </p>
          <p>
            Pueden publicar anuncios los miembros activos de la Comunidad y los usuarios con al menos un negocio activo en el directorio (afiliados). Todo anuncio debe indicar un <strong>precio publicado</strong> en soles y puede incluir <strong>hasta tres fotos</strong>, que se muestran en galería. <?= $tituloWeb ?> <strong>no intermedia</strong> la compraventa ni procesa pagos del Marketplace: el trato y el pago se acuerdan directamente entre comprador y vendedor. El vendedor es responsable de la veracidad del anuncio, del precio, del estado del producto y del cumplimiento frente al comprador. Desde tu cuenta (Marketplace) puedes <strong>editar</strong> tus anuncios o <strong>suspenderlos</strong> para ocultarlos del listado público. Si estás logueado como autor, también puedes editar desde la ficha pública o el menú de la tarjeta en el listado. Un anuncio suspendido por la administración no se puede editar ni reactivar por tu cuenta.
          </p>
          <p>
            Los usuarios con cuenta pueden <strong>valorar al vendedor</strong> (puntuación y comentario) y <strong>reportar</strong> conductas indebidas desde el perfil del anuncio. No puedes valorarte ni reportarte a ti mismo. Las valoraciones visibles y los reportes pueden ser moderados por la administración.
          </p>
          <p>
            Está prohibido publicar contenido ilegal, engañoso, de terceros sin derecho, o que incumpla estos términos. Podemos moderar, pausar, suspender o eliminar anuncios. La publicación en el Marketplace se rige también por las reglas de contenido de usuarios y, cuando aplique, por las de la membresía de la Comunidad o de la afiliación en el directorio.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-13" class="legal-sec__title"><i class="fas fa-book-open" aria-hidden="true"></i> 14. Catálogo de negocios del directorio</h2>
          <p>
            Los titulares de un negocio afiliado cuyo plan incluya la función de catálogo pueden activar y administrar, desde su cuenta («Mis catálogos»), un <strong>catálogo de productos o servicios</strong> asociado al perfil del negocio en el directorio. Ese catálogo es distinto de la tienda en línea del portal y del Marketplace.
          </p>
          <p>
            El afiliado decide el contenido (categorías, ítems, precios, imágenes y apariencia) y es responsable de su veracidad y legalidad. Cuando el catálogo esté activo y el plan lo permita, los visitantes pueden consultarlo en la URL pública del negocio. Si el negocio habilita pedidos por WhatsApp u otro canal directo, <?= $tituloWeb ?> <strong>no intermedia</strong> la compraventa ni procesa esos pagos: el trato queda entre el visitante y el negocio.
          </p>
          <p>
            Podemos moderar, suspender o retirar el catálogo o ítems que incumplan la ley o estos términos, o cuando el plan o el perfil del negocio dejen de estar activos.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-14" class="legal-sec__title"><i class="fas fa-tags" aria-hidden="true"></i> 15. Catálogo de la tienda, precios y disponibilidad</h2>
          <p>
            Cuando esté activa la <strong>tienda en línea</strong> del portal, su catálogo muestra descripciones, imágenes, precios y stock de forma orientativa. Este apartado no se refiere al catálogo de negocios del directorio (sección anterior). Podemos corregir errores tipográficos, precios o inventario. Si un producto no está disponible tras tu pedido o presenta un error evidente de precio, te contactaremos para una alternativa o el procedimiento de devolución/reembolso vigente (por defecto abono a monedero; o reembolso al medio original si lo solicitas, según la sección de devoluciones).
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-15" class="legal-sec__title"><i class="fas fa-cart-shopping" aria-hidden="true"></i> 16. Carrito y Pedido Previo</h2>
          <p>
            El carrito es provisional: agregar productos no reserva stock hasta confirmar el pedido. Al usar “Pedido Previo” o el flujo de compra habilitado, solicitas formalmente los productos y aceptas estos términos junto con la información de entrega y pago mostrada en ese paso.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-16" class="legal-sec__title"><i class="fas fa-credit-card" aria-hidden="true"></i> 17. Pagos y entrega</h2>
          <p>
            Los medios de pago disponibles (por ejemplo tarjeta a través de pasarela, Yape, Plin o monedero de tienda) se indican al finalizar la compra. Las entregas o recogidas siguen las zonas y plazos referenciales mostrados; pueden variar por causas ajenas (clima, transporte, alta demanda).
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-17" class="legal-sec__title"><i class="fas fa-file-invoice" aria-hidden="true"></i> 18. Facturación y comprobantes</h2>
          <p>
            Para compras en la <strong>tienda en línea</strong> del portal, los comprobantes (boleta, factura o nota de venta) se emiten según la configuración vigente del facturador. Los datos que ya figuren en tu cuenta para ese fin pueden usarse al emitir el documento.
          </p>
          <p>
            Desde «Mis Facturaciones» puedes consultar las <strong>boletas, facturas y notas de venta</strong> emitidas a tu nombre y, cuando esté disponible, descargar el PDF. El estado frente a SUNAT u otros sistemas de facturación electrónica (pendiente, enviado, aceptado, rechazado, anulado, etc.) se muestra de forma informativa según el proceso habilitado.
          </p>
          <p>
            La emisión de comprobantes se rige por la normativa tributaria peruana aplicable y por la configuración vigente del facturador del portal. Un comprobante anulado o rechazado no acredita la operación como válida para efectos fiscales. Ante dudas sobre un documento, usa los canales de contacto del sitio. Este apartado no aplica a tratos del Marketplace ni a pedidos del catálogo de negocios del directorio, donde <?= $tituloWeb ?> no intermedia el pago.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-18" class="legal-sec__title"><i class="fas fa-wallet" aria-hidden="true"></i> 19. Monedero de tienda</h2>
          <p>
            El monedero facilita pagos en la plataforma. Puedes recargarlo por los medios habilitados. El saldo se usa para pedidos y servicios asociados. El saldo proveniente de <strong>recargas voluntarias</strong> <strong>no es convertible a efectivo</strong> ni transferible a terceros, salvo que una norma aplicable o un procedimiento de devolución/reembolso de compra lo permita según la sección de devoluciones. Las recargas con voucher pueden quedar en revisión hasta validación administrativa.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-19" class="legal-sec__title"><i class="fas fa-rotate-left" aria-hidden="true"></i> 20. Devoluciones</h2>
          <p>
            Si recibes un producto en mal estado, equivocado o con defectos, puedes solicitar devolución desde tu cuenta dentro de los <?= $diasDev ?> días posteriores a la entrega (u otro plazo indicado en el sitio), adjuntando evidencia cuando se solicite.
          </p>
          <p>
            <strong>Vía habitual:</strong> las devoluciones aprobadas se abonan al <strong>monedero de tienda</strong> para que puedas usar el saldo en nuevas compras del portal, según las reglas públicas del servicio.
          </p>
          <p>
            <strong>A pedido del cliente:</strong> si en tu solicitud de devolución (o por Contacto / Libro de reclamaciones) pides expresamente el reembolso al medio de pago original u otro medio habilitado (por ejemplo la misma tarjeta vía pasarela, o un abono Yape/Plin/transferencia cuando el pago fue por esos canales), evaluaremos tu pedido y, de procederte, gestionaremos ese reembolso en los plazos y condiciones razonables del medio correspondiente. Puede requerirse validación adicional de identidad o de la operación.
          </p>
          <p>
            Lo anterior se aplica <strong>sin perjuicio de los derechos que te asisten como consumidor</strong> conforme al Código de Protección y Defensa del Consumidor (Ley N.° 29571) y normas aplicables. Estos términos no desplazan ni sustituyen los remedios legales que correspondan en cada caso.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-20" class="legal-sec__title"><i class="fas fa-gift" aria-hidden="true"></i> 21. Sorteos, promociones y cupones</h2>
          <p>
            Los sorteos y promociones tienen bases propias (vigencia, requisitos, premios). Participar implica aceptar dichas bases y estos términos. Los cupones aplican solo en las condiciones publicadas al canjearlos.
          </p>
          <p>
            Los afiliados con negocio activo en el directorio pueden proponer <strong>sorteos gratuitos</strong> desde su cuenta (con anticipación mínima respecto a la fecha del sorteo). Esas propuestas quedan en revisión y solo se publican tras la aprobación del administrador. El afiliado es responsable de la veracidad del premio ofrecido y del cumplimiento frente a los ganadores.
          </p>
          <p>
            La administración de <?= $tituloWeb ?> puede <strong>requerir el premio en reserva</strong> (custodia o garantía del bien o equivalente) antes de aprobar o durante la vigencia del sorteo, a fin de asegurar su entrega al ganador. Si el afiliado no cumple ese requerimiento en el plazo indicado, el sorteo puede rechazarse, suspenderse o cancelarse.
          </p>
          <p>
            Los miembros activos de la Comunidad reciben de forma automática un ticket por cada sorteo vigente y por cada nuevo sorteo que se active (incluido uno propuesto por un afiliado y aprobado) mientras su membresía esté activa. Estos tickets se rigen por las bases de cada sorteo.
          </p>
          <p>
            El <strong>newsletter</strong> del pie del sitio permite suscribirse (con o sin cuenta) para recibir promociones y ofertas por correo. El proceso usa doble confirmación: tras indicar tu correo y aceptar el consentimiento, debes confirmar el enlace enviado a tu buzón (válido unas 48 horas); si no te llega, puedes solicitar un nuevo correo de confirmación cada cinco (5) minutos. Luego puedes recibir un correo de bienvenida y campañas posteriores. Aplicamos límites de frecuencia por IP, sesión y correo para prevenir abusos. Puedes darte de baja en cualquier momento con el enlace incluido en esos mensajes. El newsletter es independiente de la preferencia de publicidad de tu cuenta de usuario.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-21" class="legal-sec__title"><i class="fas fa-shield-halved" aria-hidden="true"></i> 22. Uso permitido, seguridad y sanciones</h2>
          <p>
            No uses el sitio para fines ilícitos, no intentes vulnerar la seguridad, no realices pedidos fraudulentos, no extraigas datos de forma automatizada no autorizada ni suplantes a otras personas. Podemos suspender o cerrar cuentas, retirar contenido y bloquear temporal o indefinidamente el acceso desde una dirección IP ante ataques, abusos o usos indebidos reiterados (incluido el exceso de intentos de acceso o de solicitudes). Si tu IP está bloqueada verás una pantalla de acceso restringido; puedes contactarnos por los canales del portal si crees que se trata de un error.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-22" class="legal-sec__title"><i class="fas fa-copyright" aria-hidden="true"></i> 23. Propiedad intelectual, contenido de usuarios y denuncias</h2>
          <p>
            Marcas, diseños, textos y código del sitio pertenecen a <?= $tituloWeb ?> o a sus titulares. Al publicar contenido (alertas, eventos, empleos, publicaciones, catálogos de negocios, sorteos propuestos, fotos, textos, anuncios del Marketplace, etc.) declaras disponer de los derechos necesarios y nos otorgas una licencia no exclusiva para mostrarlo en la plataforma y canales asociados al funcionamiento del servicio.
          </p>
          <p>
            <strong>Denuncia por infracción de derechos (notice-and-takedown).</strong>
            Si consideras que un contenido publicado por un usuario en <?= $tituloWeb ?> vulnera tus derechos de autor, marca u otros derechos de propiedad intelectual, puedes enviarnos una denuncia por la sección de
            <a href="/contacto/">Contacto</a>
            del sitio, indicando en el asunto o mensaje que se trata de una «denuncia de propiedad intelectual».
          </p>
          <p>
            Para atenderla con seriedad, incluye al menos:
            (1) tus nombres o razón social y un medio de contacto;
            (2) la URL o ubicación clara del contenido impugnado;
            (3) una descripción del derecho que alegas y, de ser posible, prueba o indicio de tu titularidad o representación;
            (4) una declaración de buena fe de que el uso no está autorizado;
            (5) tu firma (nombre completo) y fecha.
            Las denuncias incompletas o manifiestamente abusivas pueden no tramitarse.
          </p>
          <p>
            Al recibir una denuncia válida, el equipo administrativo la revisará a la brevedad.
            Cuando corresponda, podremos ocultar, retirar o restringir el contenido de forma provisional mientras evaluamos el caso.
            El plazo orientativo para una primera respuesta es de hasta quince (15) días hábiles, sin perjuicio de actuar antes si el riesgo es evidente.
            Conservamos registros de la denuncia y de la moderación cuando sea necesario para seguridad o cumplimiento.
          </p>
          <p>
            <strong>Contraaviso.</strong>
            Si tu contenido fue retirado o restringido por una denuncia de terceros y consideras que tienes derecho a publicarlo, puedes responder por
            <a href="/contacto/">Contacto</a>
            con una explicación y, de ser posible, prueba de tu autorización o titularidad.
            Evaluaremos el contraaviso y podremos mantener, modificar o restablecer la publicación según el caso y las reglas del sitio.
          </p>
          <p>
            <strong>Reincidencia e impersonación.</strong>
            Quien publique reiteradamente contenido sin derechos, suplante a terceros o abuse del canal de denuncias puede ser sancionado conforme a la sección de uso permitido (suspensión de cuenta, retiro de contenidos u otras medidas).
            Este procedimiento no sustituye acciones legales ante autoridades competentes ni el
            <a href="/libro_reclamaciones/">Libro de reclamaciones</a>
            cuando corresponda a la relación de consumo con el portal como proveedor.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-23" class="legal-sec__title"><i class="fas fa-scale-balanced" aria-hidden="true"></i> 24. Limitación de responsabilidad</h2>
          <p>
            Hacemos esfuerzos razonables por mantener el servicio operativo, pero no garantizamos disponibilidad ininterrumpida ni ausencia total de errores. No somos responsables por daños indirectos derivados de fallos técnicos, de información publicada por terceros ni del uso que des a contenidos de alertas, empleos o eventos de otros usuarios. Tampoco garantizamos la exactitud de las fichas del directorio marcadas como recopiladas de internet (información sin confirmar).
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-24" class="legal-sec__title"><i class="fas fa-user-slash" aria-hidden="true"></i> 25. Suspensión y desactivación de cuenta</h2>
          <p>
            Puedes solicitar la desactivación de tu cuenta desde el panel de usuario cuando esa opción esté disponible. Nos reservamos el derecho de suspender o desactivar cuentas por incumplimiento de estos términos, fraude o riesgos de seguridad, sin perjuicio de obligaciones legales de conservación de datos.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-25" class="legal-sec__title"><i class="fas fa-file-circle-plus" aria-hidden="true"></i> 26. Cambios en los términos</h2>
          <p>
            Podemos actualizar estos términos al agregar funciones o ajustar procesos. La versión vigente se publica en esta página. Si los cambios son sustanciales, lo comunicaremos por canales habituales del sitio o correo cuando corresponda.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-26" class="legal-sec__title"><i class="fas fa-envelope" aria-hidden="true"></i> 27. Ley aplicable y contacto</h2>
          <p>
            Estos términos se rigen por las leyes de la República del Perú. Para consultas usa la sección de contacto del sitio. El tratamiento de datos personales, la identidad del responsable, los canales ARCO y los encargados se detallan en la <a href="<?= htmlspecialchars(site_url('privacidad'), ENT_QUOTES, 'UTF-8') ?>">Política de privacidad</a>. Para ideas de mejora del portal puedes usar el canal de <strong>Sugerencias</strong>. Para reclamos o quejas vinculados a los servicios del portal como proveedor, puedes usar el <strong>Libro de reclamaciones</strong> virtual disponible en el sitio.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-27" class="legal-sec__title"><i class="fas fa-poll" aria-hidden="true"></i> 28. Encuestas</h2>
          <p>
            El portal puede publicar <strong>encuestas</strong> de dos tipos: sondeos sobre <strong>temas de interés público</strong> (opinión ciudadana informativa, no consulta oficial ni vinculante) y encuestas <strong>sobre el propio portal</strong> para mejorar el servicio. La participación requiere <strong>cuenta iniciada</strong>; en general se admite una sola respuesta por usuario y encuesta. Las respuestas pueden mostrarse de forma agregada si la encuesta lo indica. El uso abusivo o fraudulento puede dar lugar a moderación según las reglas generales del sitio.
          </p>
        </section>

        <section class="legal-sec">
          <h2 id="sec-legajos" class="legal-sec__title"><i class="fas fa-folder-open" aria-hidden="true"></i> 29. Legajos y documentos</h2>
          <p>
            Con la sesión iniciada puedes registrar <strong>legajos</strong> de juzgado o fiscalía desde tu cuenta. El número visible se asigna al guardar, con la forma LG/00000001-2026 o LF/00000001-2026, y avanza por año según el tipo (juzgado o fiscalía). No es el identificador interno. El primer registro sigue el tipo elegido al final de los datos del personal: expediente (número, año, cuaderno, DJ, dependencia, especialidad y juzgado) o caso (número, año y correlativo). La materia se elige según la especialidad, y el área y el cargo según el personal. Cada persona ve y edita solo los legajos que creó. Desde un legajo en trámite puedes agregar más expedientes o casos: en un legajo de juzgado eliges expediente o caso; en uno de fiscalía solo caso. Uno solo queda como predeterminado y su área es el área actual del legajo. Al agregar una parte indicas si es demandante o demandado. Puedes marcar, de forma opcional, cuáles partes del legajo corresponden a cada expediente o caso, o crear ahí una parte que también queda en el legajo. Anular un legajo o un expediente en trámite exige motivo y no borra el registro: queda anulado. No se anula el expediente predeterminado mientras no elijas otro.
          </p>
          <p>
            El cambio a otros estados del legajo (en trámite, anulado o en ejecución) lo hace la administración, salvo el archivo o la ejecución que produce el propio escrito cuando eliges ese tipo. Declaras que los datos del legajo, de los expedientes o casos y de las partes son veraces y que tienes base para registrarlos. Este módulo no reemplaza el expediente judicial oficial ni publica el legajo en el sitio abierto.
          </p>
          <p>
            Desde Documentos registras un ingreso o una salida. Indicas el tipo de documento (demanda, resolución u otro), su número y su año. El número visible se asigna al guardar. Puedes vincularlo a un legajo tuyo y a un expediente, indicar personal, área y cargo de destino, y el usuario que lo recibe en su bandeja, y adjuntar hasta ocho PDF. Un archivo de legajo pasa el legajo y sus expedientes en trámite a archivo; un archivo de expediente archiva solo ese expediente; una ejecución pasa el legajo a ejecución, en todos sus expedientes o solo en el elegido. En la bandeja ves lo que creaste o te enviaron: recepcionas lo enviado, calificas hasta tres veces y puedes emitir una parte de salida hacia otro usuario de la cuenta. La consulta muestra solo tus legajos y, al elegir un expediente, sus documentos. El PDF se abre si eres dueño del legajo o participas en un movimiento de ese documento. Anular un documento en trámite no borra el registro.
          </p>
          <p>
            Desde la cuenta también se mantienen los catálogos compartidos del legajo (distrito judicial, sede, órgano jurisdiccional con su distrito y su sede, especialidad, materia con su especialidad, vía procedimental, tipo expediente o caso, área de trabajo y cargo) y el personal que se asigna al proceso. El id de cada catálogo se asigna al guardar; no se escribe un código. El tipo expediente o caso conserva las siglas EX y CA. El personal guarda código, nombres, DNI, dirección, teléfono, correo, área y cargo. Esos catálogos no se publican en el sitio abierto. Quien los edita declara que tiene base para registrar esos datos.
          </p>
        </section>

      </div>
    </article>
  </div>
</main>
