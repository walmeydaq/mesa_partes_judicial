<?php
declare(strict_types=1);

require_once __DIR__ . '/mail_helper.php';

if (!function_exists('guia_solicitar_codigo_cooldown_segundos')) {
  /** Segundos de espera entre solicitudes de código por punto (sesión). */
  function guia_solicitar_codigo_cooldown_segundos(): int
  {
    return 300;
  }
}

if (!function_exists('guia_solicitar_codigo_cooldown_restante')) {
  function guia_solicitar_codigo_cooldown_restante(int $idPunto): int
  {
    if ($idPunto <= 0) {
      return 0;
    }
    if (session_status() === PHP_SESSION_NONE) {
      return 0;
    }
    $map = $_SESSION['guia_solicitar_codigo_at'] ?? null;
    if (!is_array($map)) {
      return 0;
    }
    $last = (int) ($map[(string) $idPunto] ?? 0);
    if ($last <= 0) {
      return 0;
    }
    $restante = ($last + guia_solicitar_codigo_cooldown_segundos()) - time();
    return $restante > 0 ? $restante : 0;
  }
}

if (!function_exists('guia_solicitar_codigo_cooldown_registrar')) {
  function guia_solicitar_codigo_cooldown_registrar(int $idPunto): void
  {
    if ($idPunto <= 0) {
      return;
    }
    if (!isset($_SESSION['guia_solicitar_codigo_at']) || !is_array($_SESSION['guia_solicitar_codigo_at'])) {
      $_SESSION['guia_solicitar_codigo_at'] = [];
    }
    $_SESSION['guia_solicitar_codigo_at'][(string) $idPunto] = time();
  }
}

if (!function_exists('guia_solicitar_codigo_cooldown_mensaje')) {
  function guia_solicitar_codigo_cooldown_mensaje(int $segundosRestantes): string
  {
    $seg = max(1, $segundosRestantes);
    if ($seg >= 60) {
      $min = (int) ceil($seg / 60);
      return 'Debes esperar ' . $min . ' minuto' . ($min === 1 ? '' : 's')
        . ' antes de enviar otra solicitud.';
    }
    return 'Debes esperar ' . $seg . ' segundo' . ($seg === 1 ? '' : 's')
      . ' antes de enviar otra solicitud.';
  }
}

if (!function_exists('guia_email_plantilla_asociacion_usuario')) {  /**
   * @param array{mi_guia?: string, punto?: string, inicio?: string} $enlaces
   */
  function guia_email_plantilla_asociacion_usuario(
    string $nombre,
    string $nombrePunto,
    string $tituloSitio,
    array $enlaces
  ): string {
    $nombreEsc = htmlspecialchars($nombre !== '' ? $nombre : 'Usuario', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $puntoEsc = htmlspecialchars($nombrePunto !== '' ? $nombrePunto : 'Punto turístico', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tituloEsc = htmlspecialchars($tituloSitio !== '' ? $tituloSitio : 'Chincha.pe', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlMiGuia = htmlspecialchars((string) ($enlaces['mi_guia'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlPunto = htmlspecialchars((string) ($enlaces['punto'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Asociación guía turística</title></head>'
      . '<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;">'
      . '<div style="max-width:560px;margin:24px auto;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">'
      . '<div style="background:#B9984B;color:#fff;padding:20px 24px;">'
      . '<h1 style="margin:0;font-size:1.25rem;">¡Bienvenido/a como gestor!</h1>'
      . '</div>'
      . '<div style="padding:24px;color:#1f2937;font-size:0.95rem;line-height:1.6;">'
      . '<p>Hola <strong>' . $nombreEsc . '</strong>,</p>'
      . '<p>Tu cuenta quedó asociada al punto turístico <strong>' . $puntoEsc . '</strong> en ' . $tituloEsc . '.</p>'
      . '<p>Desde ahora puedes actualizar la descripción, ubicación, galería de fotos, videos y publicaciones del lugar.</p>'
      . ($urlMiGuia !== ''
        ? '<p style="margin:24px 0;"><a href="' . $urlMiGuia . '" style="display:inline-block;background:#B9984B;color:#fff;text-decoration:none;padding:12px 20px;border-radius:6px;font-weight:bold;">Ir a Mi guía turística</a></p>'
        : '')
      . ($urlPunto !== ''
        ? '<p style="margin:0;font-size:0.9rem;">Ver ficha pública: <a href="' . $urlPunto . '" style="color:#2563eb;">' . $urlPunto . '</a></p>'
        : '')
      . '<p style="margin:18px 0 0;font-size:0.82rem;color:#94a3b8;">Si no solicitaste esta asociación, contacta al equipo de ' . $tituloEsc . '.</p>'
      . mail_firma_html()
      . '</div></body></html>';
  }
}

if (!function_exists('guia_email_plantilla_asociacion_admin')) {
  function guia_email_plantilla_asociacion_admin(
    string $nombreUsuario,
    string $emailUsuario,
    string $nombrePunto,
    string $tituloSitio,
    string $fechaTexto,
    string $urlAdmin
  ): string {
    $usuarioEsc = htmlspecialchars($nombreUsuario !== '' ? $nombreUsuario : 'Usuario', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $emailEsc = htmlspecialchars($emailUsuario, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $puntoEsc = htmlspecialchars($nombrePunto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tituloEsc = htmlspecialchars($tituloSitio !== '' ? $tituloSitio : 'Chincha.pe', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $fechaEsc = htmlspecialchars($fechaTexto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlAdminEsc = htmlspecialchars($urlAdmin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Asociación guía activada</title></head>'
      . '<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;">'
      . '<div style="max-width:560px;margin:24px auto;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">'
      . '<div style="background:#1f2937;color:#fff;padding:20px 24px;">'
      . '<h1 style="margin:0;font-size:1.15rem;">Asociación de guía turística activada</h1>'
      . '</div>'
      . '<div style="padding:24px;color:#1f2937;font-size:0.95rem;line-height:1.6;">'
      . '<p>Se activó la asociación de un punto de la guía turística en ' . $tituloEsc . '.</p>'
      . '<table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:0.9rem;">'
      . '<tr><td style="padding:8px 0;color:#6b7280;width:130px;">Punto</td><td style="padding:8px 0;"><strong>' . $puntoEsc . '</strong></td></tr>'
      . '<tr><td style="padding:8px 0;color:#6b7280;">Usuario</td><td style="padding:8px 0;">' . $usuarioEsc . '</td></tr>'
      . '<tr><td style="padding:8px 0;color:#6b7280;">Correo</td><td style="padding:8px 0;">' . $emailEsc . '</td></tr>'
      . '<tr><td style="padding:8px 0;color:#6b7280;">Fecha</td><td style="padding:8px 0;">' . $fechaEsc . '</td></tr>'
      . '</table>'
      . ($urlAdminEsc !== ''
        ? '<p><a href="' . $urlAdminEsc . '" style="color:#2563eb;">Abrir módulo Guía turística en el panel</a></p>'
        : '')
      . mail_firma_html()
      . '</div></body></html>';
  }
}

if (!function_exists('guia_email_plantilla_solicitud_codigo')) {
  /**
   * @param array{
   *   nombre_usuario?: string,
   *   email_solicitud?: string,
   *   email_cuenta?: string,
   *   telefono?: string,
   *   id_usuario?: int|string,
   *   nombre_punto?: string,
   *   id_punto?: int|string,
   *   slug?: string,
   *   fecha?: string,
   *   titulo_sitio?: string,
   *   url_punto?: string,
   *   url_admin?: string
   * } $datos
   */
  function guia_email_plantilla_solicitud_codigo(array $datos): string
  {
    $tituloEsc = htmlspecialchars((string) ($datos['titulo_sitio'] ?? 'Chincha.pe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $usuarioEsc = htmlspecialchars((string) ($datos['nombre_usuario'] ?? 'Usuario'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $emailSolEsc = htmlspecialchars((string) ($datos['email_solicitud'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $emailCtaEsc = htmlspecialchars((string) ($datos['email_cuenta'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $telEsc = htmlspecialchars((string) ($datos['telefono'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $idUserEsc = htmlspecialchars((string) ($datos['id_usuario'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $puntoEsc = htmlspecialchars((string) ($datos['nombre_punto'] ?? 'Punto turístico'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $idPuntoEsc = htmlspecialchars((string) ($datos['id_punto'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $slugEsc = htmlspecialchars((string) ($datos['slug'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $fechaEsc = htmlspecialchars((string) ($datos['fecha'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlPuntoEsc = htmlspecialchars((string) ($datos['url_punto'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlAdminEsc = htmlspecialchars((string) ($datos['url_admin'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Solicitud de código de asociación</title></head>'
      . '<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;">'
      . '<div style="max-width:560px;margin:24px auto;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">'
      . '<div style="background:#1f2937;color:#fff;padding:20px 24px;">'
      . '<h1 style="margin:0;font-size:1.15rem;">Solicitud de código de asociación</h1>'
      . '</div>'
      . '<div style="padding:24px;color:#1f2937;font-size:0.95rem;line-height:1.6;">'
      . '<p>Un usuario solicitó el código para gestionar un punto de la guía turística en ' . $tituloEsc . '.</p>'
      . '<table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:0.9rem;">'
      . '<tr><td style="padding:8px 0;color:#6b7280;width:140px;">Punto</td><td style="padding:8px 0;"><strong>' . $puntoEsc . '</strong></td></tr>'
      . ($idPuntoEsc !== '' ? '<tr><td style="padding:8px 0;color:#6b7280;">ID punto</td><td style="padding:8px 0;">' . $idPuntoEsc . '</td></tr>' : '')
      . ($slugEsc !== '' ? '<tr><td style="padding:8px 0;color:#6b7280;">Slug</td><td style="padding:8px 0;">' . $slugEsc . '</td></tr>' : '')
      . '<tr><td style="padding:8px 0;color:#6b7280;">Usuario</td><td style="padding:8px 0;">' . $usuarioEsc . '</td></tr>'
      . ($idUserEsc !== '' ? '<tr><td style="padding:8px 0;color:#6b7280;">ID usuario</td><td style="padding:8px 0;">' . $idUserEsc . '</td></tr>' : '')
      . '<tr><td style="padding:8px 0;color:#6b7280;">Correo solicitud</td><td style="padding:8px 0;">' . $emailSolEsc . '</td></tr>'
      . ($emailCtaEsc !== '' && $emailCtaEsc !== $emailSolEsc
        ? '<tr><td style="padding:8px 0;color:#6b7280;">Correo cuenta</td><td style="padding:8px 0;">' . $emailCtaEsc . '</td></tr>'
        : '')
      . ($telEsc !== '' ? '<tr><td style="padding:8px 0;color:#6b7280;">Teléfono</td><td style="padding:8px 0;">' . $telEsc . '</td></tr>' : '')
      . '<tr><td style="padding:8px 0;color:#6b7280;">Fecha</td><td style="padding:8px 0;">' . $fechaEsc . '</td></tr>'
      . '</table>'
      . ($urlPuntoEsc !== ''
        ? '<p style="margin:0 0 8px;font-size:0.9rem;">Ficha pública: <a href="' . $urlPuntoEsc . '" style="color:#2563eb;">' . $urlPuntoEsc . '</a></p>'
        : '')
      . ($urlAdminEsc !== ''
        ? '<p><a href="' . $urlAdminEsc . '" style="color:#2563eb;">Abrir módulo Guía turística en el panel</a></p>'
        : '')
      . mail_firma_html()
      . '</div></body></html>';
  }
}

if (!function_exists('guia_email_enviar_solicitud_codigo')) {
  /**
   * @param array<string, mixed> $usuarioRow
   * @param array<string, mixed> $puntoRow
   * @return array{ok: bool, msg: string}
   */
  function guia_email_enviar_solicitud_codigo(
    PDO $pdo,
    array $usuarioRow,
    array $puntoRow,
    string $emailSolicitud,
    ?array $webConfig = null
  ): array {
    if ($webConfig === null) {
      global $webConfig;
      if (!is_array($webConfig) || $webConfig === []) {
        $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
        $webConfig = $stCfg ? ($stCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
      }
    }
    $cfg = is_array($webConfig) ? $webConfig : [];

    require_once __DIR__ . '/usuario_email_verificacion_helper.php';

    $adminEmail = strtolower(trim((string) ($cfg['correo_admin_notificaciones'] ?? '')));
    if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
      return [
        'ok' => false,
        'msg' => 'No hay un correo de administración configurado para recibir solicitudes. Inténtalo más tarde.',
      ];
    }

    $base = usuario_email_base_absoluta($cfg);
    $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
    $nombre = trim((string) (($usuarioRow['nombres'] ?? '') . ' ' . ($usuarioRow['apellidos'] ?? '')));
    if ($nombre === '') {
      $nombre = trim((string) ($usuarioRow['nombres'] ?? 'Usuario'));
    }
    $emailCuenta = strtolower(trim((string) ($usuarioRow['email'] ?? '')));
    $telefono = trim((string) ($usuarioRow['telefono'] ?? ($usuarioRow['whatsapp'] ?? '')));
    $nombrePunto = trim((string) ($puntoRow['nombre'] ?? ''));
    $slug = trim((string) ($puntoRow['slug'] ?? ''));
    $idPunto = (int) ($puntoRow['id_punto'] ?? 0);
    $idUsuario = (int) ($usuarioRow['id_usuario'] ?? 0);

    $html = guia_email_plantilla_solicitud_codigo([
      'titulo_sitio' => $titulo,
      'nombre_usuario' => $nombre,
      'email_solicitud' => $emailSolicitud,
      'email_cuenta' => $emailCuenta,
      'telefono' => $telefono,
      'id_usuario' => $idUsuario > 0 ? $idUsuario : '',
      'nombre_punto' => $nombrePunto,
      'id_punto' => $idPunto > 0 ? $idPunto : '',
      'slug' => $slug,
      'fecha' => date('d/m/Y H:i'),
      'url_punto' => ($base !== '' && $slug !== '') ? ($base . guia_punto_public_url($slug)) : '',
      'url_admin' => $base !== '' ? ($base . '/admin/guia_turistica') : '',
    ]);

    $envio = mail_enviar(
      $adminEmail,
      'Solicitud código guía: ' . ($nombrePunto !== '' ? $nombrePunto : 'punto turístico'),
      $html,
      'Administración',
      $cfg,
      false
    );

    if (empty($envio['ok'])) {
      return [
        'ok' => false,
        'msg' => 'No se pudo enviar la solicitud. Inténtalo de nuevo en unos minutos.',
      ];
    }

    return [
      'ok' => true,
      'msg' => 'Solicitud enviada. La administración te contactará con el código de asociación.',
    ];
  }
}

if (!function_exists('guia_email_enviar_asociacion')) {
  /**
   * @param array<string, mixed> $usuarioRow
   * @param array<string, mixed> $puntoRow
   * @return array{ok_usuario: bool, ok_admin: bool}
   */
  function guia_email_enviar_asociacion(
    PDO $pdo,
    array $usuarioRow,
    array $puntoRow,
    ?array $webConfig = null
  ): array {
    if ($webConfig === null) {
      global $webConfig;
      if (!is_array($webConfig) || $webConfig === []) {
        $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
        $webConfig = $stCfg ? ($stCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
      }
    }
    $cfg = is_array($webConfig) ? $webConfig : [];

    require_once __DIR__ . '/usuario_email_verificacion_helper.php';

    $result = ['ok_usuario' => false, 'ok_admin' => false];
    $base = usuario_email_base_absoluta($cfg);
    $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
    $nombre = trim((string) (($usuarioRow['nombres'] ?? '') . ' ' . ($usuarioRow['apellidos'] ?? '')));
    if ($nombre === '') {
      $nombre = trim((string) ($usuarioRow['nombres'] ?? ''));
    }
    $email = strtolower(trim((string) ($usuarioRow['email'] ?? '')));
    $nombrePunto = trim((string) ($puntoRow['nombre'] ?? ''));
    $slug = trim((string) ($puntoRow['slug'] ?? ''));

  if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $base !== '') {
      $enlaces = [
        'mi_guia' => $base . '/cuenta/mi_guia',
        'punto' => $slug !== '' ? $base . guia_punto_public_url($slug) : '',
      ];
      $html = guia_email_plantilla_asociacion_usuario($nombre, $nombrePunto, $titulo, $enlaces);
      $envio = mail_enviar(
        $email,
        'Asociación confirmada: ' . ($nombrePunto !== '' ? $nombrePunto : 'guía turística'),
        $html,
        $nombre !== '' ? $nombre : null,
        $cfg,
        true
      );
      $result['ok_usuario'] = !empty($envio['ok']);
    }

    $adminEmail = strtolower(trim((string) ($cfg['correo_admin_notificaciones'] ?? '')));
    if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) && $base !== '') {
      $fechaTexto = date('d/m/Y H:i');
      $urlAdmin = $base . '/admin/guia_turistica';
      $htmlAdmin = guia_email_plantilla_asociacion_admin(
        $nombre,
        $email,
        $nombrePunto,
        $titulo,
        $fechaTexto,
        $urlAdmin
      );
      $envioAdmin = mail_enviar(
        $adminEmail,
        'Asociación guía turística: ' . ($nombrePunto !== '' ? $nombrePunto : 'punto'),
        $htmlAdmin,
        'Administración',
        $cfg,
        false
      );
      $result['ok_admin'] = !empty($envioAdmin['ok']);
    }

    return $result;
  }
}

if (!function_exists('guia_email_qr_image_url')) {
  /** URL de imagen QR (servicio público) para incrustar en correos. */
  function guia_email_qr_image_url(string $data, int $size = 220): string
  {
    $size = max(120, min(400, $size));
    $data = trim($data);
    if ($data === '') {
      return '';
    }
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
      . '&margin=8&ecc=M&data=' . rawurlencode($data);
  }
}

if (!function_exists('guia_email_plantilla_invitacion_asociacion')) {
  /**
   * @param array{
   *   titulo_sitio?: string,
   *   nombre_punto?: string,
   *   tipo_label?: string,
   *   descripcion?: string,
   *   codigo?: string,
   *   url_punto?: string,
   *   url_asociar?: string,
   *   url_registro?: string,
   *   url_login?: string,
   *   url_qr?: string
   * } $datos
   */
  function guia_email_plantilla_invitacion_asociacion(array $datos): string
  {
    $tituloEsc = htmlspecialchars((string) ($datos['titulo_sitio'] ?? 'Chincha.pe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $puntoEsc = htmlspecialchars((string) ($datos['nombre_punto'] ?? 'Punto turístico'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tipoEsc = htmlspecialchars((string) ($datos['tipo_label'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $descEsc = htmlspecialchars((string) ($datos['descripcion'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $codigoEsc = htmlspecialchars((string) ($datos['codigo'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlPuntoEsc = htmlspecialchars((string) ($datos['url_punto'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlAsociarEsc = htmlspecialchars((string) ($datos['url_asociar'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlRegistroEsc = htmlspecialchars((string) ($datos['url_registro'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlLoginEsc = htmlspecialchars((string) ($datos['url_login'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlQrEsc = htmlspecialchars((string) ($datos['url_qr'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $html = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Invitación a gestionar punto turístico</title></head>'
      . '<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;">'
      . '<div style="max-width:560px;margin:24px auto;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">'
      . '<div style="background:#B9984B;color:#fff;padding:22px 24px;">'
      . '<h1 style="margin:0;font-size:1.25rem;">Invitación a asociarte</h1>'
      . '<p style="margin:8px 0 0;opacity:0.95;font-size:0.95rem;">Guía turística · ' . $tituloEsc . '</p>'
      . '</div>'
      . '<div style="padding:24px;color:#1f2937;font-size:0.95rem;line-height:1.65;">'
      . '<p>Hola,</p>'
      . '<p>Te invitamos a <strong>gestionar el perfil</strong> del punto turístico <strong>' . $puntoEsc . '</strong> en ' . $tituloEsc . '.</p>'
      . '<table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:0.9rem;background:#f9fafb;border-radius:8px;">'
      . '<tr><td style="padding:10px 14px;color:#6b7280;width:120px;">Punto</td><td style="padding:10px 14px;"><strong>' . $puntoEsc . '</strong></td></tr>'
      . ($tipoEsc !== '' ? '<tr><td style="padding:10px 14px;color:#6b7280;">Tipo</td><td style="padding:10px 14px;">' . $tipoEsc . '</td></tr>' : '')
      . ($descEsc !== '' ? '<tr><td style="padding:10px 14px;color:#6b7280;vertical-align:top;">Resumen</td><td style="padding:10px 14px;">' . $descEsc . '</td></tr>' : '')
      . ($urlPuntoEsc !== '' ? '<tr><td style="padding:10px 14px;color:#6b7280;">Ficha</td><td style="padding:10px 14px;"><a href="' . $urlPuntoEsc . '" style="color:#2563eb;">' . $urlPuntoEsc . '</a></td></tr>' : '')
      . '</table>';

    if ($codigoEsc !== '') {
      $html .= '<p style="margin:18px 0 8px;font-weight:bold;">Tu código de asociación</p>'
        . '<p style="margin:0 0 16px;font-size:1.55rem;letter-spacing:0.18em;font-family:ui-monospace,Consolas,monospace;background:#111827;color:#fff;text-align:center;padding:14px 12px;border-radius:8px;">'
        . $codigoEsc
        . '</p>';
    }

    if ($urlQrEsc !== '') {
      $html .= '<p style="margin:8px 0 10px;text-align:center;color:#4b5563;font-size:0.9rem;">Escanea el código QR para abrir la ficha e iniciar la asociación:</p>'
        . '<p style="margin:0 0 18px;text-align:center;">'
        . '<img src="' . $urlQrEsc . '" width="220" height="220" alt="Código QR del punto turístico" style="display:inline-block;border:1px solid #e5e7eb;border-radius:8px;padding:8px;background:#fff;">'
        . '</p>';
    }

    $html .= '<p style="margin:0 0 8px;font-weight:bold;">Cómo asociarte</p>'
      . '<ol style="margin:0 0 18px;padding-left:20px;color:#374151;">'
      . '<li style="margin-bottom:8px;">Si aún no tienes cuenta, <strong>regístrate</strong> en el portal'
      . ($urlRegistroEsc !== '' ? ' (<a href="' . $urlRegistroEsc . '" style="color:#2563eb;">crear cuenta</a>)' : '')
      . '.</li>'
      . '<li style="margin-bottom:8px;">Inicia sesión'
      . ($urlLoginEsc !== '' ? ' (<a href="' . $urlLoginEsc . '" style="color:#2563eb;">entrar</a>)' : '')
      . '.</li>'
      . '<li style="margin-bottom:8px;">Abre la ficha del punto'
      . ($urlAsociarEsc !== '' ? ' o usa este enlace: <a href="' . $urlAsociarEsc . '" style="color:#2563eb;">asociar perfil</a>' : '')
      . '.</li>'
      . '<li>Pulsa «Solicitar gestionar perfil» e ingresa el código de asociación.</li>'
      . '</ol>';

    if ($urlAsociarEsc !== '') {
      $html .= '<p style="margin:24px 0;text-align:center;"><a href="' . $urlAsociarEsc . '" style="display:inline-block;background:#B9984B;color:#fff;text-decoration:none;padding:12px 22px;border-radius:6px;font-weight:bold;">Ir a asociar el perfil</a></p>';
    }
    if ($urlRegistroEsc !== '') {
      $html .= '<p style="margin:0 0 8px;text-align:center;font-size:0.9rem;"><a href="' . $urlRegistroEsc . '" style="color:#2563eb;">Crear cuenta en ' . $tituloEsc . '</a></p>';
    }

    $html .= '<p style="margin:18px 0 0;font-size:0.82rem;color:#94a3b8;">Si no esperabas esta invitación, puedes ignorar este mensaje.</p>'
      . mail_firma_html()
      . '</div></body></html>';

    return $html;
  }
}

if (!function_exists('guia_email_enviar_invitacion_asociacion')) {
  /**
   * @param array<string, mixed> $puntoRow
   * @return array{ok: bool, msg: string}
   */
  function guia_email_enviar_invitacion_asociacion(
    PDO $pdo,
    array $puntoRow,
    string $emailDestino,
    ?array $webConfig = null
  ): array {
    if ($webConfig === null) {
      global $webConfig;
      if (!is_array($webConfig) || $webConfig === []) {
        $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
        $webConfig = $stCfg ? ($stCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
      }
    }
    $cfg = is_array($webConfig) ? $webConfig : [];

    require_once __DIR__ . '/usuario_email_verificacion_helper.php';
    require_once __DIR__ . '/guia_turistica_helper.php';
    require_once __DIR__ . '/url_helper.php';

    $email = strtolower(trim($emailDestino));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return ['ok' => false, 'msg' => 'Ingresa un correo electrónico válido.'];
    }

    $idPunto = (int) ($puntoRow['id_punto'] ?? 0);
    if ($idPunto <= 0) {
      return ['ok' => false, 'msg' => 'Punto turístico no válido.'];
    }
    if ((int) ($puntoRow['id_usuario'] ?? 0) > 0) {
      return ['ok' => false, 'msg' => 'Este punto ya tiene un gestor asociado.'];
    }

    $codigo = guia_punto_asegurar_codigo_asociacion($pdo, $idPunto);
    if ($codigo === '') {
      return ['ok' => false, 'msg' => 'No se pudo obtener el código de asociación.'];
    }

    $base = usuario_email_base_absoluta($cfg);
    if ($base === '') {
      return ['ok' => false, 'msg' => 'No se pudo determinar la URL del portal para el correo.'];
    }

    $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
    $nombrePunto = trim((string) ($puntoRow['nombre'] ?? ''));
    $slug = trim((string) ($puntoRow['slug'] ?? ''));
    $tipoLabel = guia_tipo_label((string) ($puntoRow['tipo'] ?? 'turismo'));
    $desc = trim(strip_tags((string) ($puntoRow['descripcion'] ?? '')));
    if (mb_strlen($desc, 'UTF-8') > 220) {
      $desc = rtrim(mb_substr($desc, 0, 217, 'UTF-8')) . '…';
    }

    $pathPunto = $slug !== '' ? guia_punto_public_url($slug) : site_url('guia_turistica');
    $urlPunto = $base . $pathPunto;
    $urlAsociar = $urlPunto . (str_contains($urlPunto, '?') ? '&' : '?') . 'asociar=1';
    $urlRegistro = $base . site_url('registro');
    $urlLogin = $base . site_url('login') . '?redirect=' . rawurlencode($pathPunto . '?asociar=1');
    $urlQr = guia_email_qr_image_url($urlAsociar, 220);

    $html = guia_email_plantilla_invitacion_asociacion([
      'titulo_sitio' => $titulo,
      'nombre_punto' => $nombrePunto,
      'tipo_label' => $tipoLabel,
      'descripcion' => $desc,
      'codigo' => $codigo,
      'url_punto' => $urlPunto,
      'url_asociar' => $urlAsociar,
      'url_registro' => $urlRegistro,
      'url_login' => $urlLogin,
      'url_qr' => $urlQr,
    ]);

    $envio = mail_enviar(
      $email,
      'Invitación a gestionar: ' . ($nombrePunto !== '' ? $nombrePunto : 'punto turístico'),
      $html,
      null,
      $cfg,
      true
    );

    if (empty($envio['ok'])) {
      return [
        'ok' => false,
        'msg' => (string) ($envio['msg'] ?? 'No se pudo enviar la invitación.'),
      ];
    }

    return [
      'ok' => true,
      'msg' => 'Invitación enviada a ' . $email . '.',
    ];
  }
}
