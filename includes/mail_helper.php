<?php
declare(strict_types=1);

/**
 * Envío de correo vía SMTP (PHPMailer).
 * Host/puerto/From: tabla configuracion. Usuario y clave: sisprocu.env.
 */

require_once __DIR__ . '/../core/env_load.php';

if (!function_exists('mail_config_desde_web')) {
    /**
     * @return array<string, mixed>
     */
    function mail_config_desde_web(?array $webConfig = null): array
    {
        if ($webConfig === null) {
            global $webConfig;
        }
        $cfg = is_array($webConfig) ? $webConfig : [];

        $enc = strtolower(trim((string) ($cfg['smtp_encriptacion'] ?? 'tls')));
        if (!in_array($enc, ['tls', 'ssl', 'none'], true)) {
            $enc = 'tls';
        }

        $puerto = (int) ($cfg['smtp_puerto'] ?? 587);
        if ($puerto <= 0 || $puerto > 65535) {
            $puerto = 587;
        }

        chincha_env_load();
        $usuario = trim((string) (chincha_env('SMTP_USUARIO') ?? ''));
        $clave = (string) (chincha_env('SMTP_CLAVE') ?? '');

        return [
            'activo' => (int) ($cfg['smtp_activo'] ?? 0) === 1,
            'host' => trim((string) ($cfg['smtp_host'] ?? '')),
            'puerto' => $puerto,
            'encriptacion' => $enc,
            'usuario' => $usuario,
            'clave' => $clave,
            'from_email' => trim((string) ($cfg['smtp_from_email'] ?? '')),
            'from_nombre' => trim((string) ($cfg['smtp_from_nombre'] ?? '')),
            'reply_to' => trim((string) ($cfg['smtp_reply_to'] ?? '')),
        ];
    }
}

if (!function_exists('mail_normalizar_encriptacion')) {
    function mail_normalizar_encriptacion(string $valor): string
    {
        $valor = strtolower(trim($valor));
        return in_array($valor, ['tls', 'ssl', 'none'], true) ? $valor : 'tls';
    }
}

/**
 * Firma HTML al pie de correos transaccionales del portal.
 * Usar al final del cuerpo (dentro del contenedor), antes de cerrar el div principal.
 */
if (!function_exists('mail_firma_html')) {
    function mail_firma_html(): string
    {
        return '<p style="margin:28px 0 0;padding-top:16px;border-top:1px solid #e2e8f0;font-size:0.95rem;color:#0f172a;">'
            . '<strong>Equipo Sisprocu</strong></p>';
    }
}

if (!function_exists('mail_dominio_email')) {
    function mail_dominio_email(string $email): string
    {
        $email = strtolower(trim($email));
        if ($email === '' || !str_contains($email, '@')) {
            return '';
        }
        $parts = explode('@', $email, 2);
        return isset($parts[1]) ? strtolower(trim($parts[1])) : '';
    }
}

/**
 * Texto plano a partir del HTML (AltBody anti-spam).
 */
if (!function_exists('mail_html_a_texto')) {
    function mail_html_a_texto(string $bodyHtml): string
    {
        $texto = preg_replace('/<\s*br\s*\/?>/i', "\n", $bodyHtml) ?? $bodyHtml;
        $texto = preg_replace('/<\/\s*(p|div|tr|h[1-6]|li)\s*>/i', "</$1>\n", $texto) ?? $texto;
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = preg_replace("/[ \t]+/", ' ', $texto) ?? $texto;
        $texto = preg_replace("/\n{3,}/", "\n\n", $texto) ?? $texto;
        return trim($texto);
    }
}

/**
 * Aviso si From y usuario SMTP no comparten dominio (no bloquea el envío).
 *
 * @param array<string, mixed> $smtp
 */
if (!function_exists('mail_aviso_alineacion_dominio')) {
    function mail_aviso_alineacion_dominio(array $smtp): string
    {
        $fromDom = mail_dominio_email((string) ($smtp['from_email'] ?? ''));
        $userDom = mail_dominio_email((string) ($smtp['usuario'] ?? ''));
        if ($fromDom === '' || $userDom === '') {
            return '';
        }
        if ($fromDom === $userDom) {
            return '';
        }
        // Gmail/Google: usuario a veces es el mismo correo; si difieren, avisar.
        return 'Aviso: el dominio del From (' . $fromDom . ') no coincide con el del usuario SMTP ('
            . $userDom . '). Conviene que sean el mismo buzón o un «enviar como» autorizado.';
    }
}

/**
 * Cabeceras y remitente alineados para mejor entregabilidad.
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $mail
 * @param array<string, mixed> $smtp
 * @param array<string, mixed>|null $webConfig
 */
if (!function_exists('mail_headers_anti_spam')) {
    /**
     * @param array{list_unsubscribe_url?: string}|null $opciones
     */
    function mail_headers_anti_spam($mail, array $smtp, ?array $webConfig = null, ?array $opciones = null): void
    {
        $fromEmail = trim((string) ($smtp['from_email'] ?? ''));
        $replyTo = trim((string) ($smtp['reply_to'] ?? ''));
        if ($replyTo === '' || !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $replyTo = $fromEmail;
        }

        $mail->Sender = $fromEmail;
        $mail->addReplyTo($replyTo);

        $dominio = mail_dominio_email($fromEmail);
        if ($dominio !== '') {
            try {
                $mail->MessageID = '<' . bin2hex(random_bytes(16)) . '@' . $dominio . '>';
            } catch (Throwable $e) {
                $mail->MessageID = '<' . uniqid('chincha', true) . '@' . $dominio . '>';
            }
        }

        $mail->XMailer = 'Chincha.pe';

        $unsubMailto = 'mailto:' . $replyTo . '?subject=' . rawurlencode('Baja de correos');
        $listUnsub = '<' . $unsubMailto . '>';

        $unsubUrl = trim((string) ($opciones['list_unsubscribe_url'] ?? ''));
        if ($unsubUrl !== '' && preg_match('#^https?://#i', $unsubUrl)) {
            $listUnsub = '<' . $unsubUrl . '>, ' . $listUnsub;
        } else {
            $base = '';
            if (is_array($webConfig)) {
                $fromCfg = trim((string) ($webConfig['url_web'] ?? $webConfig['url_sitio'] ?? ''));
                if ($fromCfg !== '' && preg_match('#^https?://#i', $fromCfg)) {
                    $base = rtrim($fromCfg, '/');
                }
            }
            if ($base !== '') {
                $listUnsub = '<' . $base . '/contacto/>, ' . $listUnsub;
            }
        }

        $mail->addCustomHeader('List-Unsubscribe', $listUnsub);
        $mail->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        $mail->addCustomHeader('X-Auto-Response-Suppress', 'OOF, AutoReply');
    }
}

if (!function_exists('mail_log_ruta')) {
    function mail_log_ruta(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'mail.log';
    }
}

if (!function_exists('mail_log_escribir')) {
    function mail_log_escribir(string $nivel, string $mensaje, array $contexto = []): void
    {
        $ruta = mail_log_ruta();
        $dir = dirname($ruta);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $nivel = strtoupper(trim($nivel));
        if ($nivel === '') {
            $nivel = 'INFO';
        }

        $lineaCtx = '';
        if ($contexto !== []) {
            // Nunca registrar claves/contraseñas
            unset($contexto['clave'], $contexto['password'], $contexto['smtp_clave'], $contexto['pass']);
            $json = json_encode($contexto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($json) && $json !== '') {
                $lineaCtx = ' ' . $json;
            }
        }

        $linea = '[' . (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d H:i:s') . '] [' . $nivel . '] ' . str_replace(["\r", "\n"], ' ', $mensaje) . $lineaCtx . PHP_EOL;
        @file_put_contents($ruta, $linea, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('mail_log_leer')) {
    /**
     * @return array{ok: bool, msg: string, contenido?: string, bytes?: int, ruta?: string}
     */
    function mail_log_leer(int $maxBytes = 200000): array
    {
        $ruta = mail_log_ruta();
        if (!is_file($ruta)) {
            return [
                'ok' => true,
                'msg' => 'El log de correo está vacío (aún no hay registros).',
                'contenido' => '',
                'bytes' => 0,
                'ruta' => 'core/logs/mail.log',
            ];
        }

        $size = (int) filesize($ruta);
        $maxBytes = max(1024, $maxBytes);
        $contenido = '';

        if ($size <= $maxBytes) {
            $raw = @file_get_contents($ruta);
            $contenido = is_string($raw) ? $raw : '';
        } else {
            $fh = @fopen($ruta, 'rb');
            if ($fh === false) {
                return ['ok' => false, 'msg' => 'No se pudo leer el log de correo.'];
            }
            fseek($fh, -$maxBytes, SEEK_END);
            $raw = stream_get_contents($fh);
            fclose($fh);
            $contenido = is_string($raw) ? $raw : '';
            $contenido = "... (mostrando los últimos " . number_format($maxBytes / 1024, 0) . " KB)\n" . $contenido;
        }

        return [
            'ok' => true,
            'msg' => 'Log cargado.',
            'contenido' => $contenido,
            'bytes' => $size,
            'ruta' => 'core/logs/mail.log',
        ];
    }
}

if (!function_exists('mail_log_borrar')) {
    /**
     * @return array{ok: bool, msg: string}
     */
    function mail_log_borrar(): array
    {
        $ruta = mail_log_ruta();
        if (!is_file($ruta)) {
            return ['ok' => true, 'msg' => 'No había log de correo que borrar.'];
        }
        if (@unlink($ruta)) {
            return ['ok' => true, 'msg' => 'Log de correo borrado correctamente.'];
        }
        // Fallback: vaciar archivo
        if (@file_put_contents($ruta, '', LOCK_EX) !== false) {
            return ['ok' => true, 'msg' => 'Log de correo vaciado correctamente.'];
        }
        return ['ok' => false, 'msg' => 'No se pudo borrar el log de correo.'];
    }
}

if (!function_exists('mail_enviar')) {
    /**
     * @return array{ok: bool, msg: string}
     */
    /**
     * @param array{list_unsubscribe_url?: string}|null $opciones
     */
    function mail_enviar(
        string $to,
        string $subject,
        string $bodyHtml,
        ?string $toName = null,
        ?array $webConfig = null,
        bool $requerirActivo = true,
        ?array $opciones = null
    ): array {
        $to = trim($to);
        $subject = trim($subject);
        $bodyHtml = trim($bodyHtml);
        $toName = $toName !== null ? trim($toName) : '';

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Indique un correo destinatario válido.';
            mail_log_escribir('WARN', $msg, ['to' => $to]);
            return ['ok' => false, 'msg' => $msg];
        }
        if ($subject === '') {
            $msg = 'El asunto del correo es obligatorio.';
            mail_log_escribir('WARN', $msg, ['to' => $to]);
            return ['ok' => false, 'msg' => $msg];
        }
        if ($bodyHtml === '') {
            $msg = 'El mensaje del correo no puede estar vacío.';
            mail_log_escribir('WARN', $msg, ['to' => $to, 'subject' => $subject]);
            return ['ok' => false, 'msg' => $msg];
        }

        $smtp = mail_config_desde_web($webConfig);
        if ($webConfig === null) {
            global $webConfig;
        }
        $cfgWeb = is_array($webConfig) ? $webConfig : [];
        $ctxBase = [
            'to' => $to,
            'subject' => mb_substr($subject, 0, 120),
            'host' => $smtp['host'],
            'from' => $smtp['from_email'],
        ];

        if ($requerirActivo && !$smtp['activo']) {
            $msg = 'El envío SMTP está desactivado. Actívelo en Configuración → Correo.';
            mail_log_escribir('WARN', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }

        if ($smtp['host'] === '') {
            $msg = 'Configure el servidor SMTP (host).';
            mail_log_escribir('ERROR', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }
        if ($smtp['usuario'] === '') {
            $msg = 'Configure el usuario SMTP.';
            mail_log_escribir('ERROR', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }
        if ($smtp['clave'] === '') {
            $msg = 'Configure la clave SMTP.';
            mail_log_escribir('ERROR', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }
        if ($smtp['from_email'] === '' || !filter_var($smtp['from_email'], FILTER_VALIDATE_EMAIL)) {
            $msg = 'Configure un correo remitente (From) válido.';
            mail_log_escribir('ERROR', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }
        if ($smtp['reply_to'] !== '' && !filter_var($smtp['reply_to'], FILTER_VALIDATE_EMAIL)) {
            $msg = 'El correo Reply-To no es válido.';
            mail_log_escribir('ERROR', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }

        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            $msg = 'Falta el autoload de Composer (PHPMailer).';
            mail_log_escribir('ERROR', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }
        require_once $autoload;

        if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            $msg = 'PHPMailer no está instalado. Ejecute composer require phpmailer/phpmailer en includes/.';
            mail_log_escribir('ERROR', $msg, $ctxBase);
            return ['ok' => false, 'msg' => $msg];
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        try {
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host = $smtp['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtp['usuario'];
            $mail->Password = $smtp['clave'];
            $mail->Port = $smtp['puerto'];

            if ($smtp['encriptacion'] === 'ssl') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($smtp['encriptacion'] === 'tls') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = false;
                $mail->SMTPAutoTLS = false;
            }

            $fromNombre = $smtp['from_nombre'] !== '' ? $smtp['from_nombre'] : $smtp['from_email'];
            $mail->setFrom($smtp['from_email'], $fromNombre);

            $avisoAlineacion = mail_aviso_alineacion_dominio($smtp);
            if ($avisoAlineacion !== '') {
                mail_log_escribir('WARN', $avisoAlineacion, $ctxBase);
            }

            mail_headers_anti_spam($mail, $smtp, $cfgWeb, $opciones);

            if ($toName !== '') {
                $mail->addAddress($to, $toName);
            } else {
                $mail->addAddress($to);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $bodyHtml;
            $mail->AltBody = mail_html_a_texto($bodyHtml);

            $mail->send();

            $okMsg = 'Correo enviado correctamente a ' . $to . '.';
            if ($avisoAlineacion !== '') {
                $okMsg .= ' ' . $avisoAlineacion;
            }
            mail_log_escribir('OK', $okMsg, $ctxBase);
            return ['ok' => true, 'msg' => $okMsg];
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            $detalle = trim((string) $mail->ErrorInfo);
            if ($detalle === '') {
                $detalle = $e->getMessage();
            }
            error_log('mail_enviar: ' . $detalle);
            mail_log_escribir('ERROR', $detalle, $ctxBase);

            return ['ok' => false, 'msg' => 'No se pudo enviar el correo: ' . $detalle];
        } catch (Throwable $e) {
            error_log('mail_enviar: ' . $e->getMessage());
            mail_log_escribir('ERROR', $e->getMessage(), $ctxBase);

            return ['ok' => false, 'msg' => 'Error al enviar el correo: ' . $e->getMessage()];
        }
    }
}
