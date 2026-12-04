<?php
declare(strict_types=1);

/**
 * Verificación de correo de cuenta de usuario.
 */

require_once __DIR__ . '/mail_helper.php';

if (!function_exists('usuario_email_esta_verificado')) {
    function usuario_email_esta_verificado(array $userRow): bool
    {
        return (int) ($userRow['email_verificado'] ?? 0) === 1;
    }
}

if (!function_exists('usuario_email_generar_token')) {
    function usuario_email_generar_token(): string
    {
        return bin2hex(random_bytes(32));
    }
}

if (!function_exists('usuario_email_hash_token')) {
    function usuario_email_hash_token(string $token): string
    {
        return hash('sha256', $token);
    }
}

if (!function_exists('usuario_email_normalizar_base_url')) {
    function usuario_email_normalizar_base_url(string $url): string
    {
        require_once __DIR__ . '/seo_helper.php';
        return seo_normalizar_base_url($url);
    }
}

if (!function_exists('usuario_email_base_absoluta')) {
    /**
     * Origen absoluto para enlaces en correos. Delega en seo_base_url (url_web / local).
     *
     * @param array<string, mixed>|null $webConfig
     */
    function usuario_email_base_absoluta(?array $webConfig = null): string
    {
        require_once __DIR__ . '/seo_helper.php';
        return seo_base_url($webConfig);
    }
}

if (!function_exists('usuario_email_guardar_token')) {
    function usuario_email_guardar_token(PDO $pdo, int $idUsuario, string $token, int $horas = 24): void
    {
        if ($idUsuario <= 0 || $token === '') {
            throw new InvalidArgumentException('Usuario o token inválido.');
        }
        $horas = max(1, min(72, $horas));
        $hash = usuario_email_hash_token($token);
        $stmt = $pdo->prepare(
            'UPDATE usuario SET
                email_verif_token_hash = ?,
                email_verif_token_expira = DATE_ADD(NOW(), INTERVAL ? HOUR),
                email_verif_enviado_at = NOW()
             WHERE id_usuario = ?'
        );
        $stmt->execute([$hash, $horas, $idUsuario]);
    }
}

if (!function_exists('usuario_email_plantilla_verificacion')) {
    function usuario_email_plantilla_verificacion(
        string $nombre,
        string $enlace,
        string $tituloSitio
    ): string {
        $nombreEsc = htmlspecialchars($nombre !== '' ? $nombre : 'Usuario', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $enlaceEsc = htmlspecialchars($enlace, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $tituloEsc = htmlspecialchars($tituloSitio !== '' ? $tituloSitio : 'Portal', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<!DOCTYPE html><html lang="es"><body style="font-family:Arial,sans-serif;line-height:1.5;color:#1e293b;background:#f8fafc;padding:24px;">'
            . '<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">'
            . '<h1 style="margin:0 0 12px;font-size:1.25rem;color:#0f172a;">Verifica tu correo</h1>'
            . '<p style="margin:0 0 16px;">Hola ' . $nombreEsc . ',</p>'
            . '<p style="margin:0 0 16px;">Para confirmar tu cuenta en <strong>' . $tituloEsc . '</strong>, haz clic en el siguiente botón:</p>'
            . '<p style="margin:0 0 20px;text-align:center;">'
            . '<a href="' . $enlaceEsc . '" style="display:inline-block;background:#B9984B;color:#fff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;">Verificar mi correo</a>'
            . '</p>'
            . '<p style="margin:0 0 8px;font-size:0.9rem;color:#64748b;">O copia y pega este enlace en tu navegador:</p>'
            . '<p style="margin:0 0 16px;font-size:0.85rem;word-break:break-all;"><a href="' . $enlaceEsc . '" style="color:#2563eb;">' . $enlaceEsc . '</a></p>'
            . '<p style="margin:0;font-size:0.85rem;color:#64748b;">El enlace caduca en 24 horas. Si no creaste esta cuenta, ignora este mensaje.</p>'
            . mail_firma_html()
            . '</div></body></html>';
    }
}

if (!function_exists('usuario_email_enviar_verificacion')) {
    /**
     * @return array{ok: bool, msg: string}
     */
    function usuario_email_enviar_verificacion(
        PDO $pdo,
        int $idUsuario,
        ?array $webConfig = null,
        bool $respetarRateLimit = true
    ): array {
        if ($idUsuario <= 0) {
            return ['ok' => false, 'msg' => 'Usuario inválido.'];
        }

        if ($webConfig === null) {
            global $webConfig;
        }
        $cfg = is_array($webConfig) ? $webConfig : [];

        $stmt = $pdo->prepare(
            'SELECT id_usuario, nombres, email, email_verificado, email_verif_enviado_at
             FROM usuario WHERE id_usuario = ? LIMIT 1'
        );
        $stmt->execute([$idUsuario]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'msg' => 'Usuario no encontrado.'];
        }

        if (usuario_email_esta_verificado($row)) {
            return ['ok' => false, 'msg' => 'Tu correo ya está verificado.'];
        }

        $email = strtolower(trim((string) ($row['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'msg' => 'No hay un correo válido en tu cuenta.'];
        }

        if ($respetarRateLimit) {
            $enviadoAt = trim((string) ($row['email_verif_enviado_at'] ?? ''));
            if ($enviadoAt !== '') {
                try {
                    $dt = new DateTime($enviadoAt, new DateTimeZone('America/Lima'));
                    $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
                    if (($ahora->getTimestamp() - $dt->getTimestamp()) < 60) {
                        return ['ok' => false, 'msg' => 'Espera unos segundos antes de reenviar el correo.'];
                    }
                } catch (Exception $e) {
                    // Continuar si la fecha es inválida
                }
            }
        }

        $base = usuario_email_base_absoluta($cfg);
        if ($base === '') {
            error_log('usuario_email_enviar_verificacion: URL del sitio no configurada (url_web)');
            return [
                'ok' => false,
                'msg' => 'No se pudo generar el enlace de verificación. Contacta al administrador del sitio.',
            ];
        }

        $token = usuario_email_generar_token();
        usuario_email_guardar_token($pdo, $idUsuario, $token, 24);

        $enlace = $base . '/verificar_correo/?token=' . rawurlencode($token);
        $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
        $nombre = trim((string) ($row['nombres'] ?? ''));
        $html = usuario_email_plantilla_verificacion($nombre, $enlace, $titulo);

        $resultado = mail_enviar(
            $email,
            'Verifica tu correo - ' . ($titulo !== '' ? $titulo : 'Portal'),
            $html,
            $nombre !== '' ? $nombre : null,
            $cfg,
            true
        );

        if (!$resultado['ok']) {
            return [
                'ok' => false,
                'msg' => 'No se pudo enviar el correo de verificación. ' . ($resultado['msg'] ?? 'Revisa la configuración SMTP.'),
            ];
        }

        return ['ok' => true, 'msg' => 'Te enviamos un correo de verificación a ' . $email . '.'];
    }
}

if (!function_exists('usuario_email_confirmar_token')) {
    /**
     * @return array{ok: bool, msg: string, id_usuario?: int}
     */
    function usuario_email_confirmar_token(PDO $pdo, string $token): array
    {
        $token = trim($token);
        if ($token === '' || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return ['ok' => false, 'msg' => 'El enlace de verificación no es válido.'];
        }

        $hash = usuario_email_hash_token($token);
        $stmt = $pdo->prepare(
            'SELECT id_usuario, email_verificado, email_verif_token_expira
             FROM usuario
             WHERE email_verif_token_hash = ?
             LIMIT 1'
        );
        $stmt->execute([$hash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'msg' => 'El enlace no es válido o ya fue utilizado.'];
        }

        $id = (int) ($row['id_usuario'] ?? 0);
        if (usuario_email_esta_verificado($row)) {
            return ['ok' => true, 'msg' => 'Tu correo ya estaba verificado.', 'id_usuario' => $id];
        }

        $expira = trim((string) ($row['email_verif_token_expira'] ?? ''));
        if ($expira === '') {
            return ['ok' => false, 'msg' => 'El enlace ha caducado. Solicita uno nuevo desde tu cuenta.'];
        }
        try {
            $dtExp = new DateTime($expira, new DateTimeZone('America/Lima'));
            $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
            if ($ahora > $dtExp) {
                return ['ok' => false, 'msg' => 'El enlace ha caducado. Solicita uno nuevo desde tu cuenta.'];
            }
        } catch (Exception $e) {
            return ['ok' => false, 'msg' => 'El enlace no es válido.'];
        }

        $upd = $pdo->prepare(
            'UPDATE usuario SET
                email_verificado = 1,
                email_verif_token_hash = NULL,
                email_verif_token_expira = NULL
             WHERE id_usuario = ?'
        );
        $upd->execute([$id]);

        $bienvenida = usuario_email_enviar_bienvenida($pdo, $id, null);
        if (!$bienvenida['ok']) {
            error_log('usuario_email_confirmar_token bienvenida id=' . $id . ': ' . ($bienvenida['msg'] ?? ''));
        }

        return ['ok' => true, 'msg' => 'Tu correo fue verificado correctamente.', 'id_usuario' => $id];
    }
}

if (!function_exists('usuario_email_marcar_verificado')) {
    function usuario_email_marcar_verificado(PDO $pdo, int $idUsuario): void
    {
        if ($idUsuario <= 0) {
            return;
        }
        $pdo->prepare(
            'UPDATE usuario SET
                email_verificado = 1,
                email_verif_token_hash = NULL,
                email_verif_token_expira = NULL
             WHERE id_usuario = ?'
        )->execute([$idUsuario]);
    }
}

if (!function_exists('usuario_email_plantilla_bienvenida')) {
    /**
     * @param array{cuenta?:string,comunidad?:string,terminos?:string,privacidad?:string} $enlaces
     */
    function usuario_email_plantilla_bienvenida(
        string $nombre,
        string $tituloSitio,
        array $enlaces
    ): string {
        $nombreEsc = htmlspecialchars($nombre !== '' ? $nombre : 'Usuario', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $tituloEsc = htmlspecialchars($tituloSitio !== '' ? $tituloSitio : 'Portal', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $urlCuenta = htmlspecialchars((string) ($enlaces['cuenta'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $urlComunidad = htmlspecialchars((string) ($enlaces['comunidad'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $urlTerminos = htmlspecialchars((string) ($enlaces['terminos'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $urlPrivacidad = htmlspecialchars((string) ($enlaces['privacidad'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"></head><body style="font-family:Arial,sans-serif;line-height:1.55;color:#1e293b;background:#f8fafc;padding:24px;">'
            . '<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">'
            . '<h1 style="margin:0 0 12px;font-size:1.3rem;color:#0f172a;">¡Bienvenido/a a ' . $tituloEsc . '!</h1>'
            . '<p style="margin:0 0 14px;">Hola <strong>' . $nombreEsc . '</strong>,</p>'
            . '<p style="margin:0 0 14px;">Tu correo ya está verificado. Gracias por unirte a Chincha.pe, el directorio digital de Chincha.</p>'
            . '<p style="margin:0 0 8px;font-weight:700;color:#0f172a;">Con tu cuenta puedes:</p>'
            . '<ul style="margin:0 0 16px;padding-left:20px;color:#334155;">'
            . '<li style="margin-bottom:6px;">Gestionar tu perfil, pedidos y favoritos desde <a href="' . $urlCuenta . '" style="color:#2563eb;">Mi cuenta</a>.</li>'
            . '<li style="margin-bottom:6px;">Explorar el directorio, eventos, alertas, empleos y el marketplace del portal.</li>'
            . '<li style="margin-bottom:6px;">Guardar tus datos de contacto y facturación para comprar o contactar negocios con más facilidad.</li>'
            . '</ul>'
            . '<p style="margin:0 0 8px;font-weight:700;color:#0f172a;">Únete a la Comunidad</p>'
            . '<p style="margin:0 0 14px;">Con la membresía de la Comunidad puedes publicar como usuario, anunciar en el Marketplace, enviar eventos y vacantes, y participar en sorteos cuando estén habilitados.</p>'
            . '<p style="margin:0 0 20px;text-align:center;">'
            . '<a href="' . $urlComunidad . '" style="display:inline-block;background:#B9984B;color:#fff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;">Conocer la Comunidad</a>'
            . '</p>'
            . '<p style="margin:0 0 8px;font-size:0.9rem;color:#64748b;">Consulta siempre nuestras condiciones de uso:</p>'
            . '<p style="margin:0;font-size:0.9rem;">'
            . '<a href="' . $urlTerminos . '" style="color:#2563eb;">Términos de servicio</a>'
            . ' &nbsp;&middot;&nbsp; '
            . '<a href="' . $urlPrivacidad . '" style="color:#2563eb;">Política de privacidad</a>'
            . '</p>'
            . '<p style="margin:18px 0 0;font-size:0.82rem;color:#94a3b8;">Este mensaje se envió porque te uniste a ' . $tituloEsc . '.</p>'
            . mail_firma_html()
            . '</div></body></html>';
    }
}

if (!function_exists('usuario_email_enviar_bienvenida')) {
    /**
     * @return array{ok: bool, msg: string}
     */
    function usuario_email_enviar_bienvenida(
        PDO $pdo,
        int $idUsuario,
        ?array $webConfig = null
    ): array {
        if ($idUsuario <= 0) {
            return ['ok' => false, 'msg' => 'Usuario inválido.'];
        }

        if ($webConfig === null) {
            global $webConfig;
            if (!is_array($webConfig) || $webConfig === []) {
                $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
                $webConfig = $stCfg ? ($stCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
            }
        }
        $cfg = is_array($webConfig) ? $webConfig : [];

        $stmt = $pdo->prepare(
            'SELECT id_usuario, nombres, email, email_verificado
             FROM usuario WHERE id_usuario = ? LIMIT 1'
        );
        $stmt->execute([$idUsuario]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'msg' => 'Usuario no encontrado.'];
        }
        if (!usuario_email_esta_verificado($row)) {
            return ['ok' => false, 'msg' => 'El correo aún no está verificado.'];
        }

        $email = strtolower(trim((string) ($row['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'msg' => 'No hay un correo válido en tu cuenta.'];
        }

        $base = usuario_email_base_absoluta($cfg);
        if ($base === '') {
            error_log('usuario_email_enviar_bienvenida: URL del sitio no configurada (url_web)');
            return [
                'ok' => false,
                'msg' => 'No se pudo generar el correo de bienvenida (URL del sitio no configurada).',
            ];
        }
        $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
        $nombre = trim((string) ($row['nombres'] ?? ''));
        $enlaces = [
            'cuenta' => $base . '/cuenta/mi_panel',
            'comunidad' => $base . '/comunidad/',
            'terminos' => $base . '/terminos/',
            'privacidad' => $base . '/privacidad/',
        ];
        $html = usuario_email_plantilla_bienvenida($nombre, $titulo, $enlaces);

        return mail_enviar(
            $email,
            '¡Bienvenido/a a ' . ($titulo !== '' ? $titulo : 'nuestro portal') . '!',
            $html,
            $nombre !== '' ? $nombre : null,
            $cfg,
            true
        );
    }
}
