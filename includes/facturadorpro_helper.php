<?php
declare(strict_types=1);

/**
 * Cliente API Facturador PRO (emisión de facturas/boletas).
 * Credenciales: C:\xampp\sisprocu.env vía core/facturadorpro_config.php.
 */

require_once __DIR__ . '/../core/facturadorpro_config.php';

/**
 * @return array{url:string,token:string}
 */
function facturadorpro_credenciales(): array
{
    $url = defined('FACTURADORPRO_API_URL') ? trim((string) FACTURADORPRO_API_URL) : '';
    $token = defined('FACTURADORPRO_API_TOKEN') ? trim((string) FACTURADORPRO_API_TOKEN) : '';

    if ($url !== '' && !str_ends_with($url, '/')) {
        $url .= '/';
    }

    return ['url' => $url, 'token' => $token];
}

function facturadorpro_get_api_url(): string
{
    return facturadorpro_credenciales()['url'];
}

function facturadorpro_get_api_token(): string
{
    return facturadorpro_credenciales()['token'];
}

function facturadorpro_configurado(): bool
{
    $creds = facturadorpro_credenciales();
    if ($creds['url'] === '' || $creds['token'] === '') {
        return false;
    }
    return (bool) preg_match('#^https?://.+#i', $creds['url']);
}

/**
 * @param array<string,mixed> $payload
 * @return array{ok:bool,msg:string,http?:int,data?:array<string,mixed>,raw?:string}
 */
function facturadorpro_api_request(string $method, string $path, ?array $payload = null): array
{
    if (!facturadorpro_configurado()) {
        return [
            'ok' => false,
            'msg' => 'Facturador PRO no está configurado. Defina FACTURADORPRO_API_URL y FACTURADORPRO_API_TOKEN en sisprocu.env.',
        ];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'msg' => 'La extensión cURL no está disponible en el servidor'];
    }

    $creds = facturadorpro_credenciales();
    $url = rtrim($creds['url'], '/') . '/' . ltrim($path, '/');
    $ch = curl_init($url);
    $headers = [
        'Authorization: Bearer ' . $creds['token'],
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
    ];
    if ($payload !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($ch, $opts);

    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return ['ok' => false, 'msg' => 'No se pudo conectar con Facturador PRO: ' . $err, 'http' => $http];
    }

    $data = json_decode((string) $resp, true);
    if (!is_array($data)) {
        return [
            'ok' => false,
            'msg' => 'Respuesta inválida de Facturador PRO',
            'http' => $http,
            'raw' => (string) $resp,
        ];
    }

    $success = !empty($data['success']) || (!empty($data['ok']) && $http >= 200 && $http < 300);
    if ($http < 200 || $http >= 300 || !$success) {
        $msg = facturadorpro_extraer_mensaje_error($data);
        return ['ok' => false, 'msg' => $msg, 'http' => $http, 'data' => $data];
    }

    return ['ok' => true, 'msg' => 'OK', 'http' => $http, 'data' => $data];
}

/**
 * Extrae un mensaje legible de respuestas de error del Facturador PRO.
 *
 * @param array<string,mixed> $data
 */
function facturadorpro_extraer_mensaje_error(array $data): string
{
    if (isset($data['message']) && is_string($data['message']) && $data['message'] !== '') {
        return $data['message'];
    }
    if (isset($data['msg']) && is_string($data['msg']) && $data['msg'] !== '') {
        return $data['msg'];
    }
    if (isset($data['error']) && is_string($data['error']) && $data['error'] !== '') {
        return $data['error'];
    }

    $errors = $data['errors'] ?? null;
    if (is_array($errors) && $errors !== []) {
        $parts = [];
        foreach ($errors as $key => $val) {
            if (is_array($val)) {
                foreach ($val as $v) {
                    if (is_string($v) && $v !== '') {
                        $parts[] = is_string($key) ? ($key . ': ' . $v) : $v;
                    }
                }
            } elseif (is_string($val) && $val !== '') {
                $parts[] = is_string($key) ? ($key . ': ' . $val) : $val;
            }
        }
        if ($parts !== []) {
            return implode(' · ', $parts);
        }
    }

    if (isset($data['message']) && is_array($data['message'])) {
        $encoded = json_encode($data['message'], JSON_UNESCAPED_UNICODE);
        if (is_string($encoded) && $encoded !== '') {
            return $encoded;
        }
    }

    return 'Error Facturador PRO';
}

/**
 * Calcula campos de línea para el payload (precio unitario incluye IGV si gravado).
 *
 * @return array{
 *   valor_unitario:float,precio_unitario:float,total_base_igv:float,
 *   total_igv:float,total_impuestos:float,total_valor_item:float,total_item:float,porcentaje_igv:float
 * }
 */
function facturadorpro_calcular_linea(
    float $cantidad,
    float $precioUnitarioIncIgv,
    string $afectacionIgv,
    float $porcentajeIgv = 18.0
): array {
    $cantidad = max(0.0001, $cantidad);
    $precioUnitarioIncIgv = max(0.0, $precioUnitarioIncIgv);
    $afectacionIgv = trim($afectacionIgv);
    $esGravado = ($afectacionIgv === '10');

    if ($esGravado && $porcentajeIgv > 0) {
        $factor = 1 + ($porcentajeIgv / 100);
        $valorUnitario = round($precioUnitarioIncIgv / $factor, 6);
        $totalValor = round($valorUnitario * $cantidad, 2);
        $totalIgv = round($totalValor * ($porcentajeIgv / 100), 2);
        $totalItem = round($totalValor + $totalIgv, 2);
        return [
            'valor_unitario' => $valorUnitario,
            'precio_unitario' => round($precioUnitarioIncIgv, 6),
            'total_base_igv' => $totalValor,
            'total_igv' => $totalIgv,
            'total_impuestos' => $totalIgv,
            'total_valor_item' => $totalValor,
            'total_item' => $totalItem,
            'porcentaje_igv' => $porcentajeIgv,
        ];
    }

    $valorUnitario = round($precioUnitarioIncIgv, 6);
    $totalValor = round($valorUnitario * $cantidad, 2);
    return [
        'valor_unitario' => $valorUnitario,
        'precio_unitario' => $valorUnitario,
        'total_base_igv' => $totalValor,
        'total_igv' => 0.0,
        'total_impuestos' => 0.0,
        'total_valor_item' => $totalValor,
        'total_item' => $totalValor,
        'porcentaje_igv' => 0.0,
    ];
}

/**
 * @param array<string,mixed> $venta
 * @param list<array<string,mixed>> $detalle
 * @return array<string,mixed>
 */
function facturadorpro_map_venta_payload(array $venta, array $detalle): array
{
    $fechaEmision = (string) ($venta['fecha_emision'] ?? date('Y-m-d'));
    $fechaVenc = (string) ($venta['fecha_vencimiento'] ?? $fechaEmision);
    $hora = date('H:i:s');

    $items = [];
    foreach ($detalle as $row) {
        $items[] = [
            'codigo_interno' => (string) ($row['codigo_interno'] ?? ''),
            'descripcion' => (string) ($row['descripcion'] ?? ''),
            'codigo_producto_sunat' => '',
            'unidad_de_medida' => (string) ($row['unidad_medida'] ?? 'NIU'),
            'cantidad' => (float) ($row['cantidad'] ?? 0),
            'valor_unitario' => (float) ($row['valor_unitario'] ?? 0),
            'codigo_tipo_precio' => '01',
            'precio_unitario' => (float) ($row['precio_unitario'] ?? 0),
            'codigo_tipo_afectacion_igv' => (string) ($row['codigo_tipo_afectacion_igv'] ?? '10'),
            'total_base_igv' => (float) ($row['total_base_igv'] ?? 0),
            'porcentaje_igv' => (float) ($row['porcentaje_igv'] ?? 18),
            'total_igv' => (float) ($row['total_igv'] ?? 0),
            'total_impuestos' => (float) ($row['total_impuestos'] ?? 0),
            'total_valor_item' => (float) ($row['total_valor_item'] ?? 0),
            'total_item' => (float) ($row['total_item'] ?? 0),
        ];
    }

    $codigoTipoDoc = (string) ($venta['codigo_tipo_documento'] ?? '03');
    if ($codigoTipoDoc === 'NV') {
        $codigoTipoDoc = '03';
    }

    return [
        'serie_documento' => (string) ($venta['serie'] ?? ''),
        'numero_documento' => '#',
        'fecha_de_emision' => $fechaEmision,
        'hora_de_emision' => $hora,
        'codigo_tipo_operacion' => (string) ($venta['tipo_operacion'] ?? '0101'),
        'codigo_tipo_documento' => $codigoTipoDoc,
        'codigo_tipo_moneda' => (string) ($venta['moneda'] ?? 'PEN'),
        'fecha_de_vencimiento' => $fechaVenc,
        'numero_orden_de_compra' => '',
        'datos_del_cliente_o_receptor' => [
            'codigo_tipo_documento_identidad' => (string) ($venta['cliente_tipo_doc'] ?? '1'),
            'numero_documento' => (string) ($venta['cliente_numero_doc'] ?? ''),
            'apellidos_y_nombres_o_razon_social' => (string) ($venta['cliente_razon_social'] ?? ''),
            'codigo_pais' => 'PE',
            'ubigeo' => '',
            'direccion' => (string) ($venta['cliente_direccion'] ?? ''),
            'correo_electronico' => (string) ($venta['cliente_email'] ?? ''),
            'telefono' => '',
        ],
        'totales' => [
            'total_exportacion' => 0,
            'total_operaciones_gravadas' => (float) ($venta['total_gravadas'] ?? 0),
            'total_operaciones_inafectas' => (float) ($venta['total_inafectas'] ?? 0),
            'total_operaciones_exoneradas' => (float) ($venta['total_exoneradas'] ?? 0),
            'total_operaciones_gratuitas' => 0,
            'total_igv' => (float) ($venta['total_igv'] ?? 0),
            'total_impuestos' => (float) ($venta['total_igv'] ?? 0),
            'total_valor' => round(
                (float) ($venta['total_gravadas'] ?? 0)
                + (float) ($venta['total_exoneradas'] ?? 0)
                + (float) ($venta['total_inafectas'] ?? 0),
                2
            ),
            'total_venta' => (float) ($venta['total'] ?? 0),
        ],
        'items' => $items,
        'informacion_adicional' => (string) ($venta['observaciones'] ?? ''),
    ];
}

/**
 * @param array<string,mixed> $payload
 * @return array{ok:bool,msg:string,http?:int,data?:array<string,mixed>,raw?:string}
 */
function facturadorpro_crear_documento(array $payload): array
{
    return facturadorpro_api_request('POST', 'documents', $payload);
}

/**
 * Envía a SUNAT un documento ya creado (external_id).
 * Manual Pro 8: POST /api/documents/send
 *
 * @return array{ok:bool,msg:string,http?:int,data?:array<string,mixed>,raw?:string}
 */
function facturadorpro_enviar_sunat(string $externalId): array
{
    $externalId = trim($externalId);
    if ($externalId === '') {
        return ['ok' => false, 'msg' => 'external_id vacío'];
    }
    return facturadorpro_api_request('POST', 'documents/send', [
        'external_id' => $externalId,
    ]);
}

/**
 * Consulta el estado del comprobante en Facturador PRO (solo lectura, no reenvía).
 * Endpoint: POST /api/documents/status
 * Body: { "serie_number": "B001-1" }
 *
 * Respuesta típica: data.status_id (05=Aceptado, 09=Rechazado, 11=Anulado, …) y links PDF/XML/CDR.
 *
 * @return array{ok:bool,msg:string,http?:int,data?:array<string,mixed>,raw?:string}
 */
function facturadorpro_consultar_estado(string $serie, int $numero, ?string $fpNumber = null): array
{
    $serieNumber = trim((string) $fpNumber);
    if ($serieNumber === '' || !str_contains($serieNumber, '-')) {
        $serie = strtoupper(trim($serie));
        $numero = max(0, $numero);
        if ($serie === '' || $numero <= 0) {
            return ['ok' => false, 'msg' => 'Serie y número son requeridos para consultar el estado.'];
        }
        $serieNumber = $serie . '-' . $numero;
    }

    return facturadorpro_api_request('POST', 'documents/status', [
        'serie_number' => $serieNumber,
    ]);
}

/**
 * Mapea state_type_id del facturador a sunat_estado local.
 * Códigos Pro 8: 01 Registrado, 03 Enviado, 05 Aceptado, 07 Observado, 09 Rechazado, 11 Anulado, 13 Por anular.
 */
function facturadorpro_map_state_type(?string $stateTypeId): ?string
{
    $id = trim((string) $stateTypeId);
    $map = [
        '01' => 'registrado',
        '03' => 'enviado',
        '05' => 'aceptado',
        '07' => 'observado',
        '09' => 'rechazado',
        '11' => 'anulado',
        '13' => 'por_anular',
    ];
    return $map[$id] ?? null;
}

/**
 * Normaliza la respuesta data del facturador a campos de ventas.
 *
 * @param array<string,mixed> $apiResult
 * @return array{
 *   external_id:?string,fp_number:?string,fp_filename:?string,
 *   link_xml:?string,link_pdf:?string,link_cdr:?string,sunat_estado:string,
 *   state_type_id:?string,state_description:?string,message:string
 * }
 */
function facturadorpro_extraer_respuesta(array $apiResult): array
{
    $data = $apiResult['data'] ?? [];
    if (!is_array($data)) {
        $data = [];
    }
    $inner = $data['data'] ?? $data;
    if (!is_array($inner)) {
        $inner = [];
    }

    $links = [];
    if (isset($inner['links']) && is_array($inner['links'])) {
        $links = $inner['links'];
    } elseif (isset($data['links']) && is_array($data['links'])) {
        $links = $data['links'];
    }

    $stateTypeId = null;
    $stateDesc = null;
    if (isset($inner['state_type_id'])) {
        $stateTypeId = (string) $inner['state_type_id'];
    } elseif (isset($inner['status_id'])) {
        $stateTypeId = (string) $inner['status_id'];
    }
    if (isset($inner['state_description'])) {
        $stateDesc = (string) $inner['state_description'];
    } elseif (isset($inner['state_type_description'])) {
        $stateDesc = (string) $inner['state_type_description'];
    } elseif (isset($inner['status']) && is_string($inner['status'])) {
        $stateDesc = (string) $inner['status'];
    }

    $stateType = $inner['state_type'] ?? null;
    if (is_array($stateType)) {
        if ($stateTypeId === null && isset($stateType['id'])) {
            $stateTypeId = (string) $stateType['id'];
        }
        if ($stateDesc === null && isset($stateType['description'])) {
            $stateDesc = (string) $stateType['description'];
        }
    } elseif (is_string($stateType) && $stateType !== '' && $stateTypeId === null) {
        $stateTypeId = $stateType;
    }

    $msg = (string) ($data['message'] ?? $apiResult['msg'] ?? '');
    $estado = facturadorpro_map_state_type($stateTypeId);
    if ($estado === null) {
        $estado = 'enviado';
        $hay = mb_strtolower(trim($msg . ' ' . (string) $stateDesc));
        if (str_contains($hay, 'aceptad')) {
            $estado = 'aceptado';
        } elseif (str_contains($hay, 'rechaz')) {
            $estado = 'rechazado';
        } elseif (str_contains($hay, 'anul')) {
            $estado = 'anulado';
        } elseif (str_contains($hay, 'observ')) {
            $estado = 'observado';
        } elseif (str_contains($hay, 'registr')) {
            $estado = 'registrado';
        }
    }

    if (($msg === '' || $msg === 'OK') && $stateDesc !== null && $stateDesc !== '') {
        $msg = $stateDesc;
    }

    return [
        'external_id' => isset($inner['external_id']) ? (string) $inner['external_id'] : null,
        'fp_number' => isset($inner['number']) ? (string) $inner['number'] : (isset($inner['number_full']) ? (string) $inner['number_full'] : null),
        'fp_filename' => isset($inner['filename']) ? (string) $inner['filename'] : null,
        'link_xml' => isset($links['xml']) ? (string) $links['xml'] : null,
        'link_pdf' => isset($links['pdf']) ? (string) $links['pdf'] : null,
        'link_cdr' => isset($links['cdr']) ? (string) $links['cdr'] : null,
        'sunat_estado' => $estado,
        'state_type_id' => $stateTypeId,
        'state_description' => $stateDesc,
        'message' => $msg,
    ];
}
