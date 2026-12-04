<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');



require __DIR__ . '/../core/db.php';

require_once __DIR__ . '/../includes/security_helper.php';

require_once __DIR__ . '/../includes/directorio_horario_helper.php';

require_once __DIR__ . '/../includes/directorio_plan_helper.php';

require_once __DIR__ . '/../includes/cache_helper.php';

security_session_start();



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);

    exit;

}



$token = $_POST['csrf_token'] ?? '';

if (!security_csrf_validate($token)) {

    http_response_code(403);

    echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);

    exit;

}



$nombres = trim((string) ($_POST['nombres'] ?? ''));

$apellidos = trim((string) ($_POST['apellidos'] ?? ''));

$email = trim((string) ($_POST['email'] ?? ''));

$telefono = trim((string) ($_POST['telefono'] ?? ''));

$nombreComercial = trim((string) ($_POST['nombre_comercial'] ?? ''));

$idPlan = (int) ($_POST['id_plan'] ?? 1);

$idRubro = (int) ($_POST['id_rubro'] ?? 0);

$idDistrito = (int) ($_POST['id_distrito'] ?? 0) ?: null;

$direccion = trim((string) ($_POST['direccion'] ?? ''));

$detalle = trim((string) ($_POST['detalle'] ?? ''));

$ruc = trim((string) ($_POST['ruc'] ?? ''));

$razonSocial = trim((string) ($_POST['razon_social'] ?? ''));

$password = (string) ($_POST['password'] ?? '');



if ($nombreComercial === '') {

    http_response_code(400);

    echo json_encode(['ok' => false, 'error' => 'Indique el nombre comercial']);

    exit;

}



if (!empty($_SESSION['usuario']['id'])) {

    http_response_code(400);

    echo json_encode([

        'ok' => false,

        'error' => 'Ya inició sesión. Use Mi Directorio para agregar un negocio.',

        'redirect' => '/cuenta/mi_directorio',

    ]);

    exit;

}



if ($nombres === '' || $apellidos === '' || $email === '' || strlen($password) < 6) {

    http_response_code(400);

    echo json_encode(['ok' => false, 'error' => 'Complete los datos de cuenta (nombres, apellidos, correo y contraseña)']);

    exit;

}



if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    http_response_code(400);

    echo json_encode(['ok' => false, 'error' => 'Email inválido']);

    exit;

}



try {

    $planValido = false;

    $planRow = null;

    foreach (directorio_plan_listar_activos($pdo) as $p) {

        if ((int) ($p['id_plan'] ?? 0) === $idPlan) {

            $planValido = true;

            $planRow = $p;

            break;

        }

    }

    if (!$planValido || !$planRow) {

        throw new RuntimeException('Plan no válido o inactivo');

    }



    $planFeatures = directorio_plan_caracteristicas($planRow);

    if ($idRubro <= 0) {
        throw new RuntimeException('Seleccione un rubro');
    }

    if (!empty($planFeatures['datos_principales'])) {

        $rucVal = $ruc !== '' ? $ruc : null;

        $razonVal = $razonSocial !== '' ? $razonSocial : null;

    } else {

        $rucVal = null;

        $razonVal = null;

    }



    $direccionVal = !empty($planFeatures['ubicacion']) && $direccion !== '' ? $direccion : null;

    $detalleVal = !empty($planFeatures['perfil']) && $detalle !== '' ? $detalle : null;

    $whatsappVal = !empty($planFeatures['whatsapp_celular']) && $telefono !== '' ? $telefono : null;

    $estado = 'activo';



    $pdo->beginTransaction();



    $chk = $pdo->prepare('SELECT id_usuario FROM usuario WHERE email = ? LIMIT 1');

    $chk->execute([$email]);

    if ($chk->fetchColumn()) {

        throw new RuntimeException('El email ya está registrado. Inicie sesión primero.');

    }



    $hash = password_hash($password, PASSWORD_DEFAULT);

    $ins = $pdo->prepare(

        "INSERT INTO usuario (nombres, apellidos, email, telefono, hash_password, rol, estado)

         VALUES (?, ?, ?, ?, ?, 'afiliado', 'activo')"

    );

    $ins->execute([$nombres, $apellidos, $email, $telefono !== '' ? $telefono : null, $hash]);

    $idUsuario = (int) $pdo->lastInsertId();



    $slug = directorio_slug_unico($pdo, $nombreComercial);

    $insAf = $pdo->prepare(

        "INSERT INTO directorio_afiliados

         (id_usuario, nombre_comercial, razon_social, ruc, slug, id_rubro, id_plan, id_distrito, direccion, detalle, whatsapp, correo, estado)

         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"

    );

    $insAf->execute([

        $idUsuario,

        $nombreComercial,

        $razonVal,

        $rucVal,

        $slug,

        $idRubro > 0 ? $idRubro : null,

        $idPlan,

        $idDistrito,

        $direccionVal,

        $detalleVal,

        $whatsappVal,

        $email,

        $estado,

    ]);

    $idAfiliado = (int) $pdo->lastInsertId();



    $pdo->prepare(

        'INSERT INTO directorio_afiliado_solicitud (id_afiliado, id_plan, datos_json, estado, fecha_resolucion)

         VALUES (?, ?, ?, \'aprobada\', NOW())'

    )->execute([

        $idAfiliado,

        $idPlan,

        json_encode([

            'nombres' => $nombres,

            'apellidos' => $apellidos,

            'email' => $email,

            'telefono' => $telefono,

            'origen' => 'afiliate_publico',

        ], JSON_UNESCAPED_UNICODE),

    ]);



    $pdo->prepare(

        'INSERT INTO directorio_suscripcion (id_afiliado, id_plan, estado, fecha_inicio) VALUES (?, ?, \'activo\', CURDATE())'

    )->execute([$idAfiliado, $idPlan]);



    $pdo->commit();

    cache_invalidate_directorio_afiliado_related();

    echo json_encode([

        'ok' => true,

        'msg' => '¡Registro completado! Inicia sesión y completa tu ficha en Mi Directorio.',

        'slug' => $slug,

        'redirect' => '/login?redir=' . rawurlencode('/cuenta/editar_directorio?id=' . $idAfiliado),

    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }

    http_response_code(400);

    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);

}

