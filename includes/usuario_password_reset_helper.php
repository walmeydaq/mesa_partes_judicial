<?php
declare(strict_types=1);

/**
 * Recuperación de contraseña por correo (token de un solo uso).
 */

require_once __DIR__ . '/mail_helper.php';
require_once __DIR__ . '/usuario_email_verificacion_helper.php';

if (!function_exists('usuario_password_reset_generar_token')) {
    function usuario_password_reset_generar_token(): string
    {
        return bin2hex(random_bytes(32));
    }
}

if (!function_exists('usuario_password_reset_hash_token')) {
    function usuario_password_reset_hash_token(string $token): string
    {
        return hash('sha256', $token);
    }
}

if (!function_exists('usuario_password_reset_smtp_disponible')) {
    function usuario_password_reset_smtp_disponible(?array $webConfig = null): bool
    {
        $smtp = mail_config_desde_web($webConfig);
        return !empty($smtp['activo'])
            && trim((string) ($smtp['host'] ?? '')) !== ''
            && trim((string) ($smtp['usuario'] ?? '')) !== ''
            && trim((string) ($smtp['clave'] ?? '')) !== ''
            && filter_var(trim((string) ($smtp['from_email'] ?? '')), FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('usuario_password_reset_guardar_token')) {
    /** Caducidad fija: 1 hora. */
    function usuario_password_reset_guardar_token(PDO $pdo, int $idUsuario, string $token): void
    {
        if ($idUsuario <= 0 || $token === '') {
            throw new InvalidArgumentException('Usuario o token inválido.');
        }
        $hash = usuario_password_reset_hash_token($token);
        $stmt = $pdo->prepare(
            'UPDATE usuario SET
                password_reset_token_hash = ?,
                password_reset_token_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR),
                password_reset_enviado_at = NOW()
             WHERE id_usuario = ?'
        );
        $stmt->execute([$hash, $idUsuario]);
    }
}

if (!function_exists('usuario_password_reset_invalidar')) {
    function usuario_password_reset_invalidar(PDO $pdo, int $idUsuario): void
    {
        if ($idUsuario <= 0) {
            return;
        }
        $pdo->prepare(
            'UPDATE usuario SET
                password_reset_token_hash = NULL,
                password_reset_token_expira = NULL
             WHERE id_usuario = ?'
        )->execute([$idUsuario]);
    }
}

if (!function_exists('usuario_password_reset_en_cooldown')) {
    function usuario_password_reset_en_cooldown(?string $enviadoAt, int $segundos = 60): bool
    {
        $enviadoAt = trim((string) $enviadoAt);
        if ($enviadoAt === '') {
            return false;
        }
        try {
            $dt = new DateTime($enviadoAt, new DateTimeZone('America/Lima'));
            $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
            return ($ahora->getTimestamp() - $dt->getTimestamp()) < max(1, $segundos);
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('usuario_password_reset_plantilla')) {
    function usuario_password_reset_plantilla(
        string $nombre,
        string $enlace,
        string $tituloSitio
    ): string {
        $nombreEsc = htmlspecialchars($nombre !== '' ? $nombre : 'Usuario', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $enlaceEsc = htmlspecialchars($enlace, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $tituloEsc = htmlspecialchars($tituloSitio !== '' ? $tituloSitio : 'Portal', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<!DOCTYPE html><html lang="es"><body style="font-family:Arial,sans-serif;line-height:1.5;color:#1e293b;background:#f8fafc;padding:24px;">'
            . '<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">'
            . '<h1 style="margin:0 0 12px;font-size:1.25rem;color:#0f172a;">Restablecer contraseña</h1>'
            . '<p style="margin:0 0 16px;">Hola ' . $nombreEsc . ',</p>'
            . '<p style="margin:0 0 16px;">Recibimos una solicitud para cambiar la contraseña de tu cuenta en <strong>' . $tituloEsc . '</strong>. '
            . 'Haz clic en el botón para elegir una nueva clave:</p>'
            . '<p style="margin:0 0 20px;text-align:center;">'
            . '<a href="' . $enlaceEsc . '" style="display:inline-block;background:#B9984B;color:#fff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;">Cambiar mi contraseña</a>'
            . '</p>'
            . '<p style="margin:0 0 8px;font-size:0.9rem;color:#64748b;">O copia y pega este enlace en tu navegador:</p>'
            . '<p style="margin:0 0 16px;font-size:0.85rem;word-break:break-all;"><a href="' . $enlaceEsc . '" style="color:#2563eb;">' . $enlaceEsc . '</a></p>'
            . '<p style="margin:0;font-size:0.85rem;color:#64748b;">El enlace caduca en 1 hora y solo puede usarse una vez. '
            . 'Si no solicitaste este cambio, ignora este mensaje; tu contraseña no se modificará.</p>'
            . mail_firma_html()
            . '</div></body></html>';
    }
}

if (!function_exists('usuario_password_reset_buscar_por_email')) {
    /**
     * @return array<string, mixed>|null
     */
    function usuario_password_reset_buscar_por_email(PDO $pdo, string $email): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $stmt = $pdo->prepare(
            'SELECT id_usuario, nombres, email, password_reset_enviado_at
             FROM usuario
             WHERE LOWER(TRIM(email)) = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('usuario_password_reset_enviar')) {
    /**
     * Envía enlace de recuperación. No revela si el correo existe (el caller decide el mensaje).
     *
     * @return array{ok: bool, msg: string, enviado?: bool}
     */
    function usuario_password_reset_enviar(
        PDO $pdo,
        string $email,
        ?array $webConfig = null,
        bool $respetarCooldown = true
    ): array {
        if ($webConfig === null) {
            global $webConfig;
        }
        $cfg = is_array($webConfig) ? $webConfig : [];

        if (!usuario_password_reset_smtp_disponible($cfg)) {
            return [
                'ok' => false,
                'msg' => 'El servicio de correo no está disponible temporalmente. Inténtalo más tarde.',
            ];
        }

        $row = usuario_password_reset_buscar_por_email($pdo, $email);
        if ($row === null) {
            return ['ok' => true, 'msg' => 'ok', 'enviado' => false];
        }

        $idUsuario = (int) ($row['id_usuario'] ?? 0);
        if ($idUsuario <= 0) {
            return ['ok' => true, 'msg' => 'ok', 'enviado' => false];
        }

        if ($respetarCooldown && usuario_password_reset_en_cooldown($row['password_reset_enviado_at'] ?? null, 60)) {
            return ['ok' => true, 'msg' => 'ok', 'enviado' => false];
        }

        $base = usuario_email_base_absoluta($cfg);
        if ($base === '') {
            error_log('usuario_password_reset_enviar: falta url_web/url_sitio válido');
            // Anti-enumeración: mismo resultado aparente ante el usuario.
            return ['ok' => true, 'msg' => 'ok', 'enviado' => false];
        }

        $token = usuario_password_reset_generar_token();
        usuario_password_reset_guardar_token($pdo, $idUsuario, $token);

        $enlace = $base . '/recuperar_clave/nueva/?token=' . rawurlencode($token);
        $titulo = trim((string) ($cfg['titulo_web'] ?? 'Chincha.pe'));
        $nombre = trim((string) ($row['nombres'] ?? ''));
        $dest = strtolower(trim((string) ($row['email'] ?? '')));
        $html = usuario_password_reset_plantilla($nombre, $enlace, $titulo);

        $resultado = mail_enviar(
            $dest,
            'Restablecer contraseña — ' . ($titulo !== '' ? $titulo : 'Portal'),
            $html,
            $nombre !== '' ? $nombre : null,
            $cfg,
            true
        );

        if (!$resultado['ok']) {
            error_log('usuario_password_reset_enviar id=' . $idUsuario . ': ' . ($resultado['msg'] ?? ''));
            // Anti-enumeración: no fallar de forma distinta ante el usuario.
            return ['ok' => true, 'msg' => 'ok', 'enviado' => false];
        }

        return ['ok' => true, 'msg' => 'ok', 'enviado' => true];
    }
}

if (!function_exists('usuario_password_reset_validar_token')) {
    /**
     * Valida token sin consumirlo.
     *
     * @return array{ok: bool, msg: string, id_usuario?: int}
     */
    function usuario_password_reset_validar_token(PDO $pdo, string $token): array
    {
        $token = trim($token);
        if ($token === '' || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return ['ok' => false, 'msg' => 'El enlace no es válido.'];
        }

        $hash = usuario_password_reset_hash_token($token);
        $stmt = $pdo->prepare(
            'SELECT id_usuario, password_reset_token_expira
             FROM usuario
             WHERE password_reset_token_hash = ?
             LIMIT 1'
        );
        $stmt->execute([$hash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'msg' => 'El enlace no es válido o ya fue utilizado.'];
        }

        $id = (int) ($row['id_usuario'] ?? 0);
        $expira = trim((string) ($row['password_reset_token_expira'] ?? ''));
        if ($expira === '') {
            return ['ok' => false, 'msg' => 'El enlace ha caducado. Solicita uno nuevo.'];
        }
        try {
            $dtExp = new DateTime($expira, new DateTimeZone('America/Lima'));
            $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
            if ($ahora > $dtExp) {
                return ['ok' => false, 'msg' => 'El enlace ha caducado. Solicita uno nuevo.'];
            }
        } catch (Exception $e) {
            return ['ok' => false, 'msg' => 'El enlace no es válido.'];
        }

        return ['ok' => true, 'msg' => 'ok', 'id_usuario' => $id];
    }
}

if (!function_exists('usuario_password_reset_aplicar')) {
    /**
     * Cambia hash_password e invalida el token. No altera estado de la cuenta.
     *
     * @return array{ok: bool, msg: string}
     */
    function usuario_password_reset_aplicar(PDO $pdo, string $token, string $nuevaClave): array
    {
        $valid = usuario_password_reset_validar_token($pdo, $token);
        if (!$valid['ok']) {
            return ['ok' => false, 'msg' => $valid['msg']];
        }

        $id = (int) ($valid['id_usuario'] ?? 0);
        if ($id <= 0) {
            return ['ok' => false, 'msg' => 'El enlace no es válido.'];
        }

        if (strlen($nuevaClave) < 8 || !preg_match('/[A-Za-z]/', $nuevaClave) || !preg_match('/\d/', $nuevaClave)) {
            return ['ok' => false, 'msg' => 'La nueva contraseña debe tener al menos 8 caracteres con letras y números.'];
        }

        $hashPass = password_hash($nuevaClave, PASSWORD_DEFAULT);
        $upd = $pdo->prepare(
            'UPDATE usuario SET
                hash_password = ?,
                password_reset_token_hash = NULL,
                password_reset_token_expira = NULL
             WHERE id_usuario = ?
               AND password_reset_token_hash = ?'
        );
        $upd->execute([$hashPass, $id, usuario_password_reset_hash_token($token)]);

        if ($upd->rowCount() < 1) {
            return ['ok' => false, 'msg' => 'El enlace no es válido o ya fue utilizado.'];
        }

        return ['ok' => true, 'msg' => 'Tu contraseña fue actualizada. Ya puedes iniciar sesión.'];
    }
}
