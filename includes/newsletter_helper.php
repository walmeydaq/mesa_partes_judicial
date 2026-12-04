<?php
declare(strict_types=1);

/**
 * Newsletter: suscripción (doble opt-in), baja y campañas.
 */

require_once __DIR__ . '/client_ip.php';
require_once __DIR__ . '/mail_helper.php';
require_once __DIR__ . '/usuario_email_verificacion_helper.php';

function newsletter_msg_generico(): string
{
    return 'Si el correo es válido, te enviaremos un enlace para confirmar tu suscripción. '
        . 'Si ya pediste uno hace poco, espera 5 minutos para solicitar otro.';
}

/** Segundos entre correos de confirmación por la misma dirección. */
function newsletter_cooldown_segundos(): int
{
    return 300;
}

function newsletter_en_cooldown(?string $fechaAlta, int $segundos = 0): bool
{
    $fechaAlta = trim((string) $fechaAlta);
    if ($fechaAlta === '') {
        return false;
    }
    $segundos = $segundos > 0 ? $segundos : newsletter_cooldown_segundos();
    try {
        $dt = new DateTime($fechaAlta, new DateTimeZone('America/Lima'));
        $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
        return ($ahora->getTimestamp() - $dt->getTimestamp()) < max(1, $segundos);
    } catch (Exception $e) {
        return false;
    }
}

function newsletter_cooldown_restante(?string $fechaAlta, int $segundos = 0): int
{
    $fechaAlta = trim((string) $fechaAlta);
    if ($fechaAlta === '') {
        return 0;
    }
    $segundos = $segundos > 0 ? $segundos : newsletter_cooldown_segundos();
    try {
        $dt = new DateTime($fechaAlta, new DateTimeZone('America/Lima'));
        $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
        $restante = ($dt->getTimestamp() + max(1, $segundos)) - $ahora->getTimestamp();
        return max(0, $restante);
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Rate limit por correo (archivo), independiente de IP/sesión.
 * @return bool true si está permitido
 */
function newsletter_rate_limit_email(string $email, int $maxRequests = 3, int $windowSeconds = 900): bool
{
    $email = strtolower(trim($email));
    if ($email === '') {
        return false;
    }
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'rl';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . DIRECTORY_SEPARATOR . 'newsletter_email_' . hash('sha256', $email) . '.json';
    $now = time();
    $entry = ['count' => 0, 'start' => $now];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) && isset($decoded['count'], $decoded['start'])) {
            $entry = [
                'count' => (int) $decoded['count'],
                'start' => (int) $decoded['start'],
            ];
        }
    }
    if ($now - (int) $entry['start'] > $windowSeconds) {
        $entry = ['count' => 0, 'start' => $now];
    }
    $entry['count'] = (int) $entry['count'] + 1;
    @file_put_contents($file, json_encode($entry), LOCK_EX);
    return $entry['count'] <= $maxRequests;
}

function newsletter_hash_token(string $token): string
{
    return hash('sha256', $token);
}

function newsletter_token_nuevo(): string
{
    return bin2hex(random_bytes(32));
}

/**
 * @return array{ok:bool,msg:string,retry_after?:int}
 */
function newsletter_suscribir(PDO $pdo, string $email, bool $consentimiento, ?array $webConfig = null): array
{
    $email = strtolower(trim($email));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        return ['ok' => false, 'msg' => 'Indica un correo electrónico válido.'];
    }
    if (!$consentimiento) {
        return ['ok' => false, 'msg' => 'Debes aceptar recibir promociones y ofertas.'];
    }

    $ip = client_ip();
    if ($ip === '') {
        $ip = '0.0.0.0';
    }

    $tokenConfirm = '';

    try {
        $st = $pdo->prepare(
            'SELECT id_suscriptor, estado, fecha_alta FROM newsletter_suscriptor WHERE email = ? LIMIT 1'
        );
        $st->execute([$email]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        // Ya confirmado: no reenviar (anti-enumeración + anti-spam).
        if ($row && (string) $row['estado'] === 'activo') {
            return ['ok' => true, 'msg' => newsletter_msg_generico()];
        }

        // Cooldown 5 min entre correos de confirmación (pendiente o reintento tras baja).
        if ($row && newsletter_en_cooldown($row['fecha_alta'] ?? null)) {
            $restante = newsletter_cooldown_restante($row['fecha_alta'] ?? null);
            return [
                'ok' => true,
                'msg' => newsletter_msg_generico(),
                'retry_after' => $restante,
            ];
        }

        if (!newsletter_rate_limit_email($email, 3, 900)) {
            return [
                'ok' => false,
                'msg' => 'Demasiados intentos con este correo. Espera unos minutos e inténtalo de nuevo.',
                'retry_after' => 300,
            ];
        }

        $tokenConfirm = newsletter_token_nuevo();
        $tokenBaja = newsletter_token_nuevo();
        $hashConfirm = newsletter_hash_token($tokenConfirm);
        $hashBaja = newsletter_hash_token($tokenBaja);

        if ($row) {
            $pdo->prepare(
                'UPDATE newsletter_suscriptor SET
                    estado = ?,
                    token_confirm_hash = ?,
                    token_confirm_expira = DATE_ADD(NOW(), INTERVAL 48 HOUR),
                    token_baja_hash = ?,
                    ip = ?,
                    fecha_alta = NOW(),
                    fecha_confirmacion = NULL,
                    fecha_baja = NULL
                 WHERE id_suscriptor = ?'
            )->execute(['pendiente', $hashConfirm, $hashBaja, mb_substr($ip, 0, 45), (int) $row['id_suscriptor']]);
        } else {
            $pdo->prepare(
                'INSERT INTO newsletter_suscriptor
                    (email, estado, token_confirm_hash, token_confirm_expira, token_baja_hash, ip)
                 VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 48 HOUR), ?, ?)'
            )->execute([$email, 'pendiente', $hashConfirm, $hashBaja, mb_substr($ip, 0, 45)]);
        }
    } catch (Throwable $e) {
        error_log('newsletter_suscribir: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'No se pudo registrar la suscripción. Inténtalo de nuevo.'];
    }

    if ($tokenConfirm === '') {
        return ['ok' => false, 'msg' => 'No se pudo registrar la suscripción. Inténtalo de nuevo.'];
    }

    $envio = newsletter_enviar_confirmacion($email, $tokenConfirm, $webConfig);
    if (!$envio['ok']) {
        error_log('newsletter_suscribir mail: ' . ($envio['msg'] ?? ''));
        // Respuesta genérica: no filtrar existencia por fallos SMTP visibles.
    }

    return ['ok' => true, 'msg' => newsletter_msg_generico(), 'retry_after' => newsletter_cooldown_segundos()];
}

/**
 * @return array{ok:bool,msg:string}
 */
function newsletter_enviar_confirmacion(string $email, string $tokenPlain, ?array $webConfig = null): array
{
    $cfg = is_array($webConfig) ? $webConfig : [];
    $base = rtrim(usuario_email_base_absoluta($cfg), '/');
    $enlace = $base . '/newsletter_confirmar?t=' . rawurlencode($tokenPlain);
    $titulo = (string) ($cfg['titulo_web'] ?? 'Chincha.pe');
    $html = newsletter_plantilla_confirmacion($enlace, $titulo);

    return mail_enviar(
        $email,
        'Confirma tu suscripción al newsletter — ' . $titulo,
        $html,
        null,
        $cfg,
        true
    );
}

function newsletter_plantilla_confirmacion(string $enlace, string $tituloSitio): string
{
    $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tituloEsc = $e($tituloSitio);
    $enlaceEsc = $e($enlace);

    return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Confirmar suscripción</title></head>'
        . '<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">'
        . '<div style="max-width:560px;margin:24px auto;background:#fff;border-radius:12px;padding:28px 24px;'
        . 'border:1px solid #e2e8f0;">'
        . '<p style="margin:0 0 12px;font-size:1.15rem;color:#0f172a;"><strong>Confirma tu suscripción</strong></p>'
        . '<p style="margin:0 0 16px;color:#334155;line-height:1.5;">Para recibir promociones y ofertas de '
        . $tituloEsc . ', confirma tu correo con el botón siguiente. El enlace caduca en 48 horas.</p>'
        . '<p style="margin:0 0 20px;text-align:center;">'
        . '<a href="' . $enlaceEsc . '" style="display:inline-block;background:#B9984B;color:#fff;'
        . 'text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:700;">Confirmar suscripción</a></p>'
        . '<p style="margin:0;font-size:0.85rem;color:#64748b;line-height:1.4;">Si no solicitaste esto, ignora este mensaje.</p>'
        . mail_firma_html()
        . '</div></body></html>';
}

/**
 * @return array{ok:bool,msg:string}
 */
function newsletter_confirmar(PDO $pdo, string $token, ?array $webConfig = null): array
{
    $token = trim($token);
    if ($token === '' || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
        return ['ok' => false, 'msg' => 'El enlace de confirmación no es válido.'];
    }

    $hash = newsletter_hash_token($token);
    try {
        $st = $pdo->prepare(
            'SELECT id_suscriptor, email, estado, token_confirm_expira, token_baja_hash
             FROM newsletter_suscriptor
             WHERE token_confirm_hash = ? LIMIT 1'
        );
        $st->execute([$hash]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'msg' => 'El enlace de confirmación no es válido o ya fue usado.'];
        }

        if ((string) $row['estado'] === 'activo') {
            return ['ok' => true, 'msg' => 'Tu suscripción ya estaba confirmada. ¡Gracias!'];
        }

        $expira = (string) ($row['token_confirm_expira'] ?? '');
        if ($expira !== '' && strtotime($expira) < time()) {
            return ['ok' => false, 'msg' => 'El enlace de confirmación ha caducado. Suscríbete de nuevo desde el pie del sitio.'];
        }

        $idS = (int) $row['id_suscriptor'];
        $tokenBajaPlain = newsletter_token_nuevo();
        $pdo->prepare(
            'UPDATE newsletter_suscriptor SET
                estado = ?,
                token_confirm_hash = NULL,
                token_confirm_expira = NULL,
                token_baja_hash = ?,
                fecha_confirmacion = NOW()
             WHERE id_suscriptor = ?'
        )->execute(['activo', newsletter_hash_token($tokenBajaPlain), $idS]);

        newsletter_enviar_bienvenida((string) $row['email'], $idS, $webConfig);

        return ['ok' => true, 'msg' => '¡Suscripción confirmada! Ya puedes recibir promociones y ofertas.'];
    } catch (Throwable $e) {
        error_log('newsletter_confirmar: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'No se pudo confirmar la suscripción.'];
    }
}

/**
 * @return array{ok:bool,msg:string}
 */
function newsletter_enviar_bienvenida(string $email, int $idSuscriptor, ?array $webConfig = null): array
{
    $cfg = is_array($webConfig) ? $webConfig : [];
    $bajaUrl = newsletter_asegurar_url_baja(null, $idSuscriptor, $cfg);
    $titulo = (string) ($cfg['titulo_web'] ?? 'Chincha.pe');
    $html = newsletter_plantilla_bienvenida($titulo, $bajaUrl);

    return mail_enviar(
        $email,
        'Bienvenido/a al newsletter de ' . $titulo,
        $html,
        null,
        $cfg,
        true,
        ['list_unsubscribe_url' => $bajaUrl]
    );
}

function newsletter_plantilla_bienvenida(string $tituloSitio, string $bajaUrl): string
{
    $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $tituloEsc = $e($tituloSitio);
    $bajaEsc = $e($bajaUrl);

    return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Bienvenida newsletter</title></head>'
        . '<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">'
        . '<div style="max-width:560px;margin:24px auto;background:#fff;border-radius:12px;padding:28px 24px;'
        . 'border:1px solid #e2e8f0;">'
        . '<p style="margin:0 0 12px;font-size:1.15rem;color:#0f172a;"><strong>¡Ya estás suscrito/a!</strong></p>'
        . '<p style="margin:0 0 16px;color:#334155;line-height:1.5;">Recibirás promociones y ofertas de '
        . $tituloEsc . ' en este correo. Puedes darte de baja cuando quieras.</p>'
        . '<p style="margin:0;font-size:0.85rem;color:#64748b;"><a href="' . $bajaEsc . '" style="color:#B9984B;">'
        . 'Cancelar suscripción</a></p>'
        . mail_firma_html()
        . '</div></body></html>';
}

function newsletter_secreto(): string
{
    $env = getenv('NEWSLETTER_SECRET');
    if (is_string($env) && $env !== '') {
        return $env;
    }
    // Secreto estable: no usar SMTP ni valores que cambien (rompería enlaces de baja ya enviados).
    return hash('sha256', __DIR__ . '|newsletter|chincha');
}

function newsletter_firma_baja(int $idSuscriptor): string
{
    return hash_hmac('sha256', 'baja:' . $idSuscriptor, newsletter_secreto());
}

/**
 * @return array<string,mixed>|null
 */
function newsletter_por_token_baja(PDO $pdo, string $token): ?array
{
    $token = trim($token);
    if ($token === '' || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
        return null;
    }
    $st = $pdo->prepare(
        'SELECT * FROM newsletter_suscriptor WHERE token_baja_hash = ? LIMIT 1'
    );
    $st->execute([newsletter_hash_token($token)]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * @return array<string,mixed>|null
 */
function newsletter_por_firma_baja(PDO $pdo, int $id, string $firma): ?array
{
    if ($id <= 0 || $firma === '' || !hash_equals(newsletter_firma_baja($id), $firma)) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM newsletter_suscriptor WHERE id_suscriptor = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Resuelve suscriptor desde t=token o id+s firma.
 *
 * @return array<string,mixed>|null
 */
function newsletter_resolver_baja(PDO $pdo): ?array
{
    $token = trim((string) ($_GET['t'] ?? $_POST['t'] ?? ''));
    if ($token !== '') {
        return newsletter_por_token_baja($pdo, $token);
    }
    $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
    $sig = trim((string) ($_GET['s'] ?? $_POST['s'] ?? ''));
    return newsletter_por_firma_baja($pdo, $id, $sig);
}

/**
 * @return array{ok:bool,msg:string}
 */
function newsletter_dar_baja_fila(PDO $pdo, array $row): array
{
    if ((string) $row['estado'] === 'baja') {
        return ['ok' => true, 'msg' => 'Tu correo ya estaba dado de baja del newsletter.'];
    }

    try {
        $pdo->prepare(
            'UPDATE newsletter_suscriptor SET
                estado = ?,
                fecha_baja = NOW(),
                token_confirm_hash = NULL,
                token_confirm_expira = NULL
             WHERE id_suscriptor = ?'
        )->execute(['baja', (int) $row['id_suscriptor']]);
    } catch (Throwable $e) {
        error_log('newsletter_dar_baja: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'No se pudo procesar la baja.'];
    }

    return ['ok' => true, 'msg' => 'Te has dado de baja del newsletter. No recibirás más promociones.'];
}

/**
 * @return array{ok:bool,msg:string}
 */
function newsletter_dar_baja(PDO $pdo, string $token): array
{
    $row = newsletter_por_token_baja($pdo, $token);
    if (!$row) {
        return ['ok' => false, 'msg' => 'El enlace de baja no es válido.'];
    }
    return newsletter_dar_baja_fila($pdo, $row);
}

/**
 * URL absoluta de baja estable (firma HMAC; no rota al enviar campañas).
 */
function newsletter_asegurar_url_baja(?PDO $pdo, int $idSuscriptor, ?array $webConfig = null): string
{
    unset($pdo);
    $cfg = is_array($webConfig) ? $webConfig : [];
    $base = rtrim(usuario_email_base_absoluta($cfg), '/');
    $sig = newsletter_firma_baja($idSuscriptor);
    return $base . '/newsletter_baja?id=' . $idSuscriptor . '&s=' . rawurlencode($sig);
}

function newsletter_envolver_campana_html(string $cuerpoHtml, string $bajaUrl, string $tituloSitio): string
{
    $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $bajaEsc = $e($bajaUrl);
    $tituloEsc = $e($tituloSitio);

    return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>' . $tituloEsc . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">'
        . '<div style="max-width:560px;margin:24px auto;background:#fff;border-radius:12px;padding:28px 24px;'
        . 'border:1px solid #e2e8f0;">'
        . $cuerpoHtml
        . '<p style="margin:24px 0 0;padding-top:16px;border-top:1px solid #e2e8f0;font-size:0.8rem;color:#64748b;">'
        . 'Recibes este correo porque te suscribiste al newsletter de ' . $tituloEsc . '. '
        . '<a href="' . $bajaEsc . '" style="color:#B9984B;">Cancelar suscripción</a>.</p>'
        . mail_firma_html()
        . '</div></body></html>';
}

/**
 * @return array{ok:bool,msg:string,procesados?:int,enviados?:int,fallidos?:int,done?:bool,campana?:array}
 */
function newsletter_enviar_lote(PDO $pdo, int $idCampana, int $lote = 25, ?array $webConfig = null): array
{
    $lote = max(1, min(50, $lote));
    $cfg = is_array($webConfig) ? $webConfig : [];
    if ($cfg === [] || trim((string) ($cfg['smtp_host'] ?? '')) === '') {
        if (!is_array($webConfig) || $webConfig === []) {
            global $webConfig;
            if (is_array($webConfig) && $webConfig !== []) {
                $cfg = $webConfig;
            }
        }
        if ($cfg === [] || trim((string) ($cfg['smtp_host'] ?? '')) === '') {
            $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
            $rowCfg = $stCfg ? $stCfg->fetch(PDO::FETCH_ASSOC) : false;
            if (is_array($rowCfg) && $rowCfg !== []) {
                $cfg = $rowCfg;
            }
        }
    }
    $titulo = (string) ($cfg['titulo_web'] ?? 'Chincha.pe');

    $st = $pdo->prepare('SELECT * FROM newsletter_campana WHERE id_campana = ? LIMIT 1');
    $st->execute([$idCampana]);
    $campana = $st->fetch(PDO::FETCH_ASSOC);
    if (!$campana) {
        return ['ok' => false, 'msg' => 'Campaña no encontrada.'];
    }

    $estado = (string) $campana['estado'];
    if ($estado === 'enviada' || $estado === 'cancelada') {
        return [
            'ok' => true,
            'msg' => 'La campaña ya finalizó.',
            'procesados' => 0,
            'enviados' => 0,
            'fallidos' => 0,
            'done' => true,
            'campana' => $campana,
        ];
    }

    if ($estado === 'borrador') {
        $tot = (int) $pdo->query(
            "SELECT COUNT(*) FROM newsletter_suscriptor WHERE estado = 'activo'"
        )->fetchColumn();
        if ($tot <= 0) {
            return [
                'ok' => false,
                'msg' => 'No hay suscriptores activos para enviar la campaña.',
                'procesados' => 0,
                'enviados' => 0,
                'fallidos' => 0,
                'done' => true,
                'campana' => $campana,
            ];
        }
        $pdo->prepare(
            'UPDATE newsletter_campana SET estado = ?, total_destinatarios = ?, fecha_envio = NOW(),
                enviados = 0, fallidos = 0, ultimo_id_suscriptor = 0
             WHERE id_campana = ?'
        )->execute(['enviando', $tot, $idCampana]);
        $campana['estado'] = 'enviando';
        $campana['total_destinatarios'] = $tot;
        $campana['enviados'] = 0;
        $campana['fallidos'] = 0;
        $campana['ultimo_id_suscriptor'] = 0;
    }

    $ultimoId = (int) ($campana['ultimo_id_suscriptor'] ?? 0);
    $stList = $pdo->prepare(
        "SELECT id_suscriptor, email, nombre FROM newsletter_suscriptor
         WHERE estado = 'activo' AND id_suscriptor > ?
         ORDER BY id_suscriptor ASC LIMIT " . (int) $lote
    );
    $stList->execute([$ultimoId]);
    $destinatarios = $stList->fetchAll(PDO::FETCH_ASSOC);

    if ($destinatarios === []) {
        $enviadosPrev = (int) ($campana['enviados'] ?? 0);
        $fallidosPrev = (int) ($campana['fallidos'] ?? 0);
        // Si no se envió ningún correo, dejar en borrador para poder reintentar.
        $estadoFinal = ($enviadosPrev <= 0 && $fallidosPrev > 0) ? 'borrador' : 'enviada';
        $pdo->prepare(
            'UPDATE newsletter_campana SET estado = ? WHERE id_campana = ?'
        )->execute([$estadoFinal, $idCampana]);
        $st->execute([$idCampana]);
        $campana = $st->fetch(PDO::FETCH_ASSOC) ?: $campana;
        return [
            'ok' => $enviadosPrev > 0 || $fallidosPrev === 0,
            'msg' => $estadoFinal === 'borrador'
                ? 'No se pudo enviar ningún correo. Revisa SMTP en Configuración → Correo e inténtalo de nuevo.'
                : 'Envío completado.',
            'procesados' => 0,
            'enviados' => 0,
            'fallidos' => 0,
            'done' => true,
            'campana' => $campana,
        ];
    }

    $asunto = (string) $campana['asunto'];
    $cuerpo = (string) $campana['cuerpo_html'];
    $okN = 0;
    $failN = 0;
    $maxId = $ultimoId;
    $ultimoErrorMail = '';

    foreach ($destinatarios as $d) {
        $idS = (int) $d['id_suscriptor'];
        $maxId = max($maxId, $idS);
        $bajaUrl = newsletter_asegurar_url_baja($pdo, $idS, $cfg);
        $html = newsletter_envolver_campana_html($cuerpo, $bajaUrl, $titulo);
        $nombre = trim((string) ($d['nombre'] ?? ''));
        $res = mail_enviar(
            (string) $d['email'],
            $asunto,
            $html,
            $nombre !== '' ? $nombre : null,
            $cfg,
            true,
            ['list_unsubscribe_url' => $bajaUrl]
        );
        if (!empty($res['ok'])) {
            $okN++;
        } else {
            $failN++;
            if ($ultimoErrorMail === '' && !empty($res['msg'])) {
                $ultimoErrorMail = (string) $res['msg'];
            }
        }
        usleep(120000);
    }

    $pdo->prepare(
        'UPDATE newsletter_campana SET
            enviados = enviados + ?,
            fallidos = fallidos + ?,
            ultimo_id_suscriptor = ?
         WHERE id_campana = ?'
    )->execute([$okN, $failN, $maxId, $idCampana]);

    $stList2 = $pdo->prepare(
        "SELECT COUNT(*) FROM newsletter_suscriptor
         WHERE estado = 'activo' AND id_suscriptor > ?"
    );
    $stList2->execute([$maxId]);
    $restantes = (int) $stList2->fetchColumn();
    $done = $restantes === 0;

    $st->execute([$idCampana]);
    $campana = $st->fetch(PDO::FETCH_ASSOC) ?: $campana;
    $enviadosTotal = (int) ($campana['enviados'] ?? 0);
    $fallidosTotal = (int) ($campana['fallidos'] ?? 0);

    if ($done) {
        $estadoFinal = ($enviadosTotal <= 0 && $fallidosTotal > 0) ? 'borrador' : 'enviada';
        $pdo->prepare(
            'UPDATE newsletter_campana SET estado = ? WHERE id_campana = ?'
        )->execute([$estadoFinal, $idCampana]);
        if ($estadoFinal === 'borrador') {
            // Reiniciar contadores para un reintento limpio.
            $pdo->prepare(
                'UPDATE newsletter_campana SET
                    enviados = 0, fallidos = 0, ultimo_id_suscriptor = 0, fecha_envio = NULL
                 WHERE id_campana = ?'
            )->execute([$idCampana]);
        }
        $st->execute([$idCampana]);
        $campana = $st->fetch(PDO::FETCH_ASSOC) ?: $campana;
    }

    $okLote = !($done && $enviadosTotal <= 0 && $fallidosTotal > 0);
    $msg = 'Lote enviado.';
    if ($done) {
        if ($okLote) {
            $msg = 'Envío completado.';
        } else {
            $msg = $ultimoErrorMail !== ''
                ? ('No se pudo enviar la campaña: ' . $ultimoErrorMail)
                : 'No se pudo enviar ningún correo. Revisa SMTP en Configuración → Correo.';
        }
    }

    return [
        'ok' => $okLote,
        'msg' => $msg,
        'procesados' => count($destinatarios),
        'enviados' => $okN,
        'fallidos' => $failN,
        'done' => $done,
        'campana' => $campana,
    ];
}
