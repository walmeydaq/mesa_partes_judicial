<?php
declare(strict_types=1);

require_once __DIR__ . '/security_helper.php';

security_session_start();
header('Content-Type: application/json; charset=utf-8');

const API_TOKEN = "b0326ea7ae4cd4927e8c05a7d7acea1606f09a9609c838b586aa8d33c1a98bbe";
const API_URL   = "https://apiperu.dev/api/ruc";
const SEGUNDOS_ESPERA = 3;

try {
    $ahora = time();
    if (isset($_SESSION['last_ruc_query'])) {
        $tiempoTranscurrido = $ahora - (int) $_SESSION['last_ruc_query'];
        if ($tiempoTranscurrido < SEGUNDOS_ESPERA) {
            $esperaRestante = SEGUNDOS_ESPERA - $tiempoTranscurrido;
            throw new Exception("Demasiadas consultas. Por favor, espere {$esperaRestante} segundos.");
        }
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $rateKey = 'api_ruc_' . preg_replace('/[^a-zA-Z0-9._:-]/', '_', $ip);
    if (!security_rate_limit($rateKey, 20, 300)) {
        throw new Exception('Límite de consultas alcanzado. Intente más tarde.');
    }

    $ruc = preg_replace('/\D+/', '', (string) ($_GET['ruc'] ?? $_POST['ruc'] ?? ''));
    if (strlen($ruc) !== 11) {
        throw new Exception('RUC no válido. Debe tener 11 dígitos.');
    }

    $params = json_encode(['ruc' => $ruc]);
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_POSTFIELDS     => $params,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer ' . API_TOKEN,
        ],
        CURLOPT_TIMEOUT        => 15,
    ]);

    $response = curl_exec($curl);
    $err = curl_error($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($err !== '') {
        throw new Exception('Error de conexión.');
    }
    if ($httpCode >= 400) {
        throw new Exception('No se pudo consultar el RUC.');
    }

    $_SESSION['last_ruc_query'] = time();

    echo $response !== false ? $response : json_encode(['success' => false, 'message' => 'Respuesta vacía.']);
} catch (Throwable $e) {
    security_json_error($e);
}
