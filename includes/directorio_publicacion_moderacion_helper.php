<?php
declare(strict_types=1);

require_once __DIR__ . '/cache_helper.php';
require_once __DIR__ . '/directorio_publicacion_helper.php';
require_once __DIR__ . '/../core/env_load.php';

/**
 * @return array{
 *   pub_premoderacion: bool,
 *   pub_filtro_texto: string,
 *   pub_filtro_imagen: string,
 *   pub_reportes_activo: bool,
 *   pub_reportes_umbral_ocultar: int,
 *   pub_api_perspective_key: string,
 *   pub_api_sightengine_user: string,
 *   pub_api_sightengine_secret: string,
 *   pub_texto_umbral: float,
 *   pub_api_fallo_pendiente: bool
 * }
 */
function pub_moderacion_config(PDO $pdo): array
{
    return cache_remember('pub_moderacion_config:v2', 120, static function () use ($pdo): array {
        $defaults = [
            'pub_premoderacion' => false,
            'pub_filtro_texto' => 'local',
            'pub_filtro_imagen' => 'off',
            'pub_reportes_activo' => true,
            'pub_reportes_umbral_ocultar' => 3,
            'pub_api_perspective_key' => '',
            'pub_api_sightengine_user' => '',
            'pub_api_sightengine_secret' => '',
            'pub_texto_umbral' => 0.75,
            'pub_api_fallo_pendiente' => true,
            'pub_cooldown_seg' => 60,
            'pub_max_por_hora' => 10,
        ];

        chincha_env_load();
        $defaults['pub_api_perspective_key'] = trim((string) (chincha_env('PERSPECTIVE_API_KEY') ?? ''));
        $defaults['pub_api_sightengine_user'] = trim((string) (chincha_env('SIGHTENGINE_API_USER') ?? ''));
        $defaults['pub_api_sightengine_secret'] = trim((string) (chincha_env('SIGHTENGINE_API_SECRET') ?? ''));

        try {
            $st = $pdo->query(
                'SELECT pub_premoderacion, pub_filtro_texto, pub_filtro_imagen, pub_reportes_activo,
                        pub_reportes_umbral_ocultar, pub_texto_umbral, pub_api_fallo_pendiente,
                        pub_cooldown_seg, pub_max_por_hora
                 FROM configuracion LIMIT 1'
            );
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return $defaults;
            }
            $filtroTexto = (string) ($row['pub_filtro_texto'] ?? 'local');
            if (!in_array($filtroTexto, ['off', 'local', 'api', 'local_y_api'], true)) {
                $filtroTexto = 'local';
            }
            $filtroImagen = (string) ($row['pub_filtro_imagen'] ?? 'off');
            if (!in_array($filtroImagen, ['off', 'api'], true)) {
                $filtroImagen = 'off';
            }
            return [
                'pub_premoderacion' => (int) ($row['pub_premoderacion'] ?? 0) === 1,
                'pub_filtro_texto' => $filtroTexto,
                'pub_filtro_imagen' => $filtroImagen,
                'pub_reportes_activo' => (int) ($row['pub_reportes_activo'] ?? 1) === 1,
                'pub_reportes_umbral_ocultar' => max(1, (int) ($row['pub_reportes_umbral_ocultar'] ?? 3)),
                'pub_api_perspective_key' => $defaults['pub_api_perspective_key'],
                'pub_api_sightengine_user' => $defaults['pub_api_sightengine_user'],
                'pub_api_sightengine_secret' => $defaults['pub_api_sightengine_secret'],
                'pub_texto_umbral' => max(0.0, min(1.0, (float) ($row['pub_texto_umbral'] ?? 0.75))),
                'pub_api_fallo_pendiente' => (int) ($row['pub_api_fallo_pendiente'] ?? 1) === 1,
                'pub_cooldown_seg' => max(0, (int) ($row['pub_cooldown_seg'] ?? 60)),
                'pub_max_por_hora' => max(1, (int) ($row['pub_max_por_hora'] ?? 10)),
            ];
        } catch (Throwable $e) {
            error_log('pub_moderacion_config: ' . $e->getMessage());
            return $defaults;
        }
    });
}

function pub_moderacion_invalidate_config_cache(): void
{
    cache_delete('pub_moderacion_config:v1');
    cache_delete('pub_moderacion_config:v2');
}

function pub_moderacion_normalizar_texto(string $texto): string
{
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    if ($texto === '') {
        return '';
    }
    if (class_exists('Normalizer')) {
        $texto = Normalizer::normalize($texto, Normalizer::FORM_D);
        if (is_string($texto)) {
            $texto = preg_replace('/\p{M}/u', '', $texto) ?? $texto;
        }
    }
    return $texto;
}

/**
 * @return array{ok: bool, motivo: ?string, detalle: ?string, api_fallo: bool}
 */
function pub_moderacion_evaluar_texto(PDO $pdo, string $texto): array
{
    $cfg = pub_moderacion_config($pdo);
    $modo = $cfg['pub_filtro_texto'];
    if ($modo === 'off') {
        return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
    }

    $normalizado = pub_moderacion_normalizar_texto($texto);
    if ($normalizado === '') {
        return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
    }

    if (in_array($modo, ['local', 'local_y_api'], true)) {
        try {
            $st = $pdo->query(
                "SELECT termino FROM directorio_publicacion_palabra WHERE estado = 'activo' ORDER BY CHAR_LENGTH(termino) DESC"
            );
            $palabras = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
            foreach ($palabras as $termino) {
                $t = pub_moderacion_normalizar_texto((string) $termino);
                if ($t === '') {
                    continue;
                }
                if (str_contains($normalizado, $t)) {
                    return [
                        'ok' => false,
                        'motivo' => 'palabra_prohibida',
                        'detalle' => json_encode(['termino' => $termino], JSON_UNESCAPED_UNICODE),
                        'api_fallo' => false,
                    ];
                }
            }
        } catch (Throwable $e) {
            error_log('pub_moderacion_evaluar_texto local: ' . $e->getMessage());
        }
    }

    if (in_array($modo, ['api', 'local_y_api'], true)) {
        $api = pub_moderacion_evaluar_texto_api($texto, $cfg);
        if (!$api['ok']) {
            return $api;
        }
        if ($api['api_fallo']) {
            return $api;
        }
    }

    return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
}

/**
 * @param array<string, mixed> $cfg
 * @return array{ok: bool, motivo: ?string, detalle: ?string, api_fallo: bool}
 */
function pub_moderacion_evaluar_texto_api(string $texto, array $cfg): array
{
    $key = (string) ($cfg['pub_api_perspective_key'] ?? '');
    if ($key === '') {
        return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
    }

    $umbral = (float) ($cfg['pub_texto_umbral'] ?? 0.75);
    $payload = [
        'comment' => ['text' => $texto],
        'languages' => ['es'],
        'requestedAttributes' => [
            'TOXICITY' => new stdClass(),
            'SEVERE_TOXICITY' => new stdClass(),
            'INSULT' => new stdClass(),
            'PROFANITY' => new stdClass(),
        ],
    ];

    $url = 'https://commentanalyzer.googleapis.com/v1alpha1/comments:analyze?key=' . rawurlencode($key);
    $ch = curl_init($url);
    if ($ch === false) {
        return pub_moderacion_api_fallo_result($cfg, 'perspective_init');
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
        error_log('pub_moderacion_evaluar_texto_api: HTTP ' . $httpCode . ' ' . $curlErr);
        return pub_moderacion_api_fallo_result($cfg, 'perspective_http');
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return pub_moderacion_api_fallo_result($cfg, 'perspective_json');
    }

    $scores = [];
    foreach (['TOXICITY', 'SEVERE_TOXICITY', 'INSULT', 'PROFANITY'] as $attr) {
        $val = (float) ($data['attributeScores'][$attr]['summaryScore']['value'] ?? 0);
        $scores[$attr] = round($val, 4);
        if ($val >= $umbral) {
            return [
                'ok' => false,
                'motivo' => 'api_texto',
                'detalle' => json_encode(['scores' => $scores, 'atributo' => $attr], JSON_UNESCAPED_UNICODE),
                'api_fallo' => false,
            ];
        }
    }

    return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
}

/**
 * @return array{ok: bool, motivo: ?string, detalle: ?string, api_fallo: bool}
 */
function pub_moderacion_evaluar_imagen(PDO $pdo, ?string $rutaRel): array
{
    $cfg = pub_moderacion_config($pdo);
    if ($cfg['pub_filtro_imagen'] !== 'api') {
        return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
    }
    if ($rutaRel === null || trim($rutaRel) === '') {
        return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
    }

    $user = $cfg['pub_api_sightengine_user'];
    $secret = $cfg['pub_api_sightengine_secret'];
    if ($user === '' || $secret === '') {
        return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
    }

    $abs = pub_moderacion_imagen_abs($rutaRel);
    if ($abs === null || !is_readable($abs)) {
        return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
    }

    $mime = mime_content_type($abs) ?: 'application/octet-stream';
    $cfile = new CURLFile($abs, $mime, basename($abs));
    $post = [
        'media' => $cfile,
        'models' => 'nudity,wad,offensive',
        'api_user' => $user,
        'api_secret' => $secret,
    ];

    $ch = curl_init('https://api.sightengine.com/1.0/check.json');
    if ($ch === false) {
        return pub_moderacion_api_fallo_result($cfg, 'sightengine_init');
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => $post,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
        error_log('pub_moderacion_evaluar_imagen: HTTP ' . $httpCode . ' ' . $curlErr);
        return pub_moderacion_api_fallo_result($cfg, 'sightengine_http');
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || ($data['status'] ?? '') !== 'success') {
        return pub_moderacion_api_fallo_result($cfg, 'sightengine_json');
    }

    $unsafe = false;
    $detalle = [];
    $nudity = (float) ($data['nudity']['raw'] ?? 0);
    if ($nudity >= 0.5) {
        $unsafe = true;
        $detalle['nudity'] = $nudity;
    }
    $weapon = (float) ($data['weapon'] ?? 0);
    $alcohol = (float) ($data['alcohol'] ?? 0);
    $drugs = (float) ($data['drugs'] ?? 0);
    if ($weapon >= 0.5 || $alcohol >= 0.5 || $drugs >= 0.5) {
        $unsafe = true;
        $detalle['wad'] = compact('weapon', 'alcohol', 'drugs');
    }
    $offensive = (float) ($data['offensive']['prob'] ?? 0);
    if ($offensive >= 0.5) {
        $unsafe = true;
        $detalle['offensive'] = $offensive;
    }

    if ($unsafe) {
        return [
            'ok' => false,
            'motivo' => 'api_imagen',
            'detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE),
            'api_fallo' => false,
        ];
    }

    return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => false];
}

/**
 * @param array<string, mixed> $cfg
 * @return array{ok: bool, motivo: ?string, detalle: ?string, api_fallo: bool}
 */
function pub_moderacion_api_fallo_result(array $cfg, string $origen): array
{
    if (!empty($cfg['pub_api_fallo_pendiente'])) {
        return [
            'ok' => false,
            'motivo' => 'api_fallo',
            'detalle' => json_encode(['origen' => $origen], JSON_UNESCAPED_UNICODE),
            'api_fallo' => true,
        ];
    }
    return ['ok' => true, 'motivo' => null, 'detalle' => null, 'api_fallo' => true];
}

function pub_moderacion_imagen_abs(string $rutaRel): ?string
{
    $rutaRel = trim($rutaRel);
    if (!directorio_publicacion_imagen_path_valida($rutaRel)) {
        return null;
    }
    $root = dirname(__DIR__);
    $abs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rutaRel);
    $real = realpath($abs);
    if ($real === false) {
        return null;
    }
    $base = realpath(directorio_publicacion_imagen_dir_abs());
    if ($base === false || !str_starts_with($real, $base)) {
        return null;
    }
    return $real;
}

/**
 * @return array{estado: string, motivo: ?string, detalle: ?string}
 */
function pub_moderacion_resolver_estado(PDO $pdo, string $texto, ?string $imagenPath, bool $esNueva): array
{
    $cfg = pub_moderacion_config($pdo);
    $motivos = [];
    $detalles = [];

    if ($cfg['pub_premoderacion'] && $esNueva) {
        $motivos[] = 'premoderacion';
    }

    $textoEval = pub_moderacion_evaluar_texto($pdo, $texto);
    if (!$textoEval['ok'] && $textoEval['motivo'] !== null) {
        $motivos[] = $textoEval['motivo'];
        if ($textoEval['detalle'] !== null) {
            $detalles[] = $textoEval['detalle'];
        }
    }

    $imgEval = pub_moderacion_evaluar_imagen($pdo, $imagenPath);
    if (!$imgEval['ok'] && $imgEval['motivo'] !== null) {
        $motivos[] = $imgEval['motivo'];
        if ($imgEval['detalle'] !== null) {
            $detalles[] = $imgEval['detalle'];
        }
    }

    if ($cfg['pub_premoderacion'] && $esNueva) {
        return [
            'estado' => 'pendiente',
            'motivo' => 'premoderacion',
            'detalle' => $detalles !== [] ? implode("\n", $detalles) : null,
        ];
    }

    if ($motivos !== []) {
        $estado = 'pendiente';
        $motivoPrincipal = $motivos[0];
        foreach (['api_imagen', 'api_texto', 'palabra_prohibida', 'api_fallo'] as $prio) {
            if (in_array($prio, $motivos, true)) {
                $motivoPrincipal = $prio;
                break;
            }
        }
        return [
            'estado' => $estado,
            'motivo' => $motivoPrincipal,
            'detalle' => $detalles !== [] ? implode("\n", $detalles) : null,
        ];
    }

    return ['estado' => 'activo', 'motivo' => null, 'detalle' => null];
}

function pub_moderacion_mensaje_guardado(string $estado): string
{
    return match ($estado) {
        'pendiente' => 'Tu publicación se ha enviado a observación y está pendiente de revisión. Aparecerá en el feed cuando sea aprobada.',
        'oculto' => 'Tu publicación fue ocultada por moderación',
        default => 'Publicación guardada',
    };
}

/**
 * @return array{ok: bool, msg: string, auto_oculto: bool, reportes_count: int}
 */
function pub_moderacion_registrar_reporte(
    PDO $pdo,
    int $idPub,
    int $idUsuario,
    string $motivo,
    ?string $comentario
): array {
    $cfg = pub_moderacion_config($pdo);
    if (!$cfg['pub_reportes_activo']) {
        return ['ok' => false, 'msg' => 'Los reportes no están habilitados', 'auto_oculto' => false, 'reportes_count' => 0];
    }

    $motivosValidos = ['spam', 'contenido_inapropiado', 'odio', 'desinformacion', 'otro'];
    if (!in_array($motivo, $motivosValidos, true)) {
        $motivo = 'contenido_inapropiado';
    }
    $comentario = $comentario !== null ? trim(mb_substr($comentario, 0, 500, 'UTF-8')) : null;
    if ($comentario === '') {
        $comentario = null;
    }

    $st = $pdo->prepare(
        "SELECT id_publicacion, id_usuario, estado FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1"
    );
    $st->execute([$idPub]);
    $pub = $st->fetch(PDO::FETCH_ASSOC);
    if (!$pub) {
        return ['ok' => false, 'msg' => 'Publicación no encontrada', 'auto_oculto' => false, 'reportes_count' => 0];
    }
    if ((int) $pub['id_usuario'] === $idUsuario) {
        return ['ok' => false, 'msg' => 'No puede reportar su propia publicación', 'auto_oculto' => false, 'reportes_count' => 0];
    }
    if (($pub['estado'] ?? '') !== 'activo') {
        return ['ok' => false, 'msg' => 'Esta publicación no está disponible', 'auto_oculto' => false, 'reportes_count' => 0];
    }

    $stDup = $pdo->prepare(
        'SELECT id_reporte FROM directorio_publicacion_reporte WHERE id_publicacion = ? AND id_usuario = ? LIMIT 1'
    );
    $stDup->execute([$idPub, $idUsuario]);
    if ($stDup->fetchColumn()) {
        return ['ok' => false, 'msg' => 'Ya reportó esta publicación', 'auto_oculto' => false, 'reportes_count' => 0];
    }

    $pdo->prepare(
        'INSERT INTO directorio_publicacion_reporte (id_publicacion, id_usuario, motivo, comentario)
         VALUES (?, ?, ?, ?)'
    )->execute([$idPub, $idUsuario, $motivo, $comentario]);

    $count = pub_moderacion_sync_reportes_count($pdo, $idPub);
    $autoOculto = false;
    $umbral = $cfg['pub_reportes_umbral_ocultar'];
    if ($count >= $umbral) {
        $pdo->prepare(
            "UPDATE directorio_publicacion
             SET estado = 'oculto', motivo_moderacion = 'reportes', fecha_actualizado = NOW()
             WHERE id_publicacion = ? AND estado = 'activo'"
        )->execute([$idPub]);
        $autoOculto = true;
    }

    return [
        'ok' => true,
        'msg' => 'Reporte registrado. Gracias por ayudarnos a mantener la comunidad segura.',
        'auto_oculto' => $autoOculto,
        'reportes_count' => $count,
    ];
}

function pub_moderacion_sync_reportes_count(PDO $pdo, int $idPub): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM directorio_publicacion_reporte WHERE id_publicacion = ?');
    $st->execute([$idPub]);
    $count = (int) $st->fetchColumn();
    $pdo->prepare('UPDATE directorio_publicacion SET reportes_count = ? WHERE id_publicacion = ?')
        ->execute([$count, $idPub]);
    return $count;
}

function pub_moderacion_reportes_pendientes_count(PDO $pdo): int
{
    try {
        $st = $pdo->query(
            "SELECT COUNT(DISTINCT r.id_publicacion)
             FROM directorio_publicacion_reporte r
             INNER JOIN directorio_publicacion p ON p.id_publicacion = r.id_publicacion
             WHERE r.estado = 'pendiente' AND p.estado = 'activo'"
        );
        return (int) $st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function pub_moderacion_pendientes_count(PDO $pdo): int
{
    try {
        $st = $pdo->query("SELECT COUNT(*) FROM directorio_publicacion WHERE estado = 'pendiente'");
        return (int) $st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * @return array<string, mixed>
 */
function pub_moderacion_config_para_admin(PDO $pdo): array
{
    $cfg = pub_moderacion_config($pdo);
    return [
        'pub_premoderacion' => $cfg['pub_premoderacion'] ? 1 : 0,
        'pub_filtro_texto' => $cfg['pub_filtro_texto'],
        'pub_filtro_imagen' => $cfg['pub_filtro_imagen'],
        'pub_reportes_activo' => $cfg['pub_reportes_activo'] ? 1 : 0,
        'pub_reportes_umbral_ocultar' => $cfg['pub_reportes_umbral_ocultar'],
        'pub_api_perspective_configurada' => $cfg['pub_api_perspective_key'] !== '' ? 1 : 0,
        'pub_api_sightengine_configurada' => ($cfg['pub_api_sightengine_user'] !== '' && $cfg['pub_api_sightengine_secret'] !== '') ? 1 : 0,
        'pub_texto_umbral' => $cfg['pub_texto_umbral'],
        'pub_api_fallo_pendiente' => $cfg['pub_api_fallo_pendiente'] ? 1 : 0,
        'pub_cooldown_seg' => $cfg['pub_cooldown_seg'],
        'pub_max_por_hora' => $cfg['pub_max_por_hora'],
        'pendientes_count' => pub_moderacion_pendientes_count($pdo),
        'reportes_pendientes_count' => pub_moderacion_reportes_pendientes_count($pdo),
    ];
}

/**
 * @param array<string, mixed> $input
 */
function pub_moderacion_guardar_config(PDO $pdo, array $input): void
{
    $filtroTexto = (string) ($input['pub_filtro_texto'] ?? 'local');
    if (!in_array($filtroTexto, ['off', 'local', 'api', 'local_y_api'], true)) {
        $filtroTexto = 'local';
    }
    $filtroImagen = (string) ($input['pub_filtro_imagen'] ?? 'off');
    if (!in_array($filtroImagen, ['off', 'api'], true)) {
        $filtroImagen = 'off';
    }
    $umbral = max(0.0, min(1.0, (float) ($input['pub_texto_umbral'] ?? 0.75)));

    $pdo->prepare(
        'UPDATE configuracion SET
            pub_premoderacion = ?,
            pub_filtro_texto = ?,
            pub_filtro_imagen = ?,
            pub_reportes_activo = ?,
            pub_reportes_umbral_ocultar = ?,
            pub_texto_umbral = ?,
            pub_api_fallo_pendiente = ?,
            pub_cooldown_seg = ?,
            pub_max_por_hora = ?
         LIMIT 1'
    )->execute([
        !empty($input['pub_premoderacion']) ? 1 : 0,
        $filtroTexto,
        $filtroImagen,
        !empty($input['pub_reportes_activo']) ? 1 : 0,
        max(1, (int) ($input['pub_reportes_umbral_ocultar'] ?? 3)),
        $umbral,
        !empty($input['pub_api_fallo_pendiente']) ? 1 : 0,
        max(0, (int) ($input['pub_cooldown_seg'] ?? 60)),
        max(1, (int) ($input['pub_max_por_hora'] ?? 10)),
    ]);

    pub_moderacion_invalidate_config_cache();
    cache_delete('config_web:v1');
}
