<?php
declare(strict_types=1);

/**
 * Seed inicial: palabras prohibidas (español / Perú) para filtro local de publicaciones.
 * Idempotente: INSERT IGNORE por UNIQUE(termino).
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$palabras = [
    // Groserías generales
    'mierda', 'mierdas', 'mierdero', 'miercoles', 'miércoles', 'carajo', 'carajos', 'carajito',
    'coño', 'cojones', 'verga', 'vergas', 'vergazo', 'concha', 'conchas', 'chucha', 'chuchas',
    'chuchamadre', 'conchatumadre', 'conchesumadre', 'conchetumadre', 'conchetumare',
    'conchudo', 'conchuda', 'ctm', 'ctmr', 'ptm', 'pta', 'vrg', 'mrd',
  // Puta / familia
    'puta', 'putas', 'puto', 'putos', 'putear', 'puteado', 'puta madre', 'hijueputa', 'hijuep',
    'hijo de puta', 'hija de puta', 'hdp', 'hp', 'malparido', 'malparida', 'mal nacido',
    'malnacido', 'desgraciado', 'desgraciada',
    // Insultos comunes Perú / Latinoamérica
    'pendejo', 'pendeja', 'pendejada', 'pendejadas', 'p3ndejo', 'put4',
    'huevon', 'huevona', 'huevada', 'huevadas', 'webon', 'weon', 'weona', 'huevón',
    'cojudo', 'cojuda', 'imbecil', 'imbécil', 'idiota', 'estupido', 'estúpido', 'estupida',
    'estúpida', 'tarado', 'tarada', 'baboso', 'babosa', 'mamaguevo', 'mamagueva',
    'mamon', 'mamona', 'mamón', 'sopenco', 'sopenca', 'garca', 'culero', 'culera',
    'culiao', 'culiado', 'culiada', 'marica', 'maricon', 'maricón', 'maricona', 'maricón',
    'zorra', 'zorras', 'perra', 'perras', 'cabro', 'cabron', 'cabrón', 'cabrona',
    'sinverguenza', 'sinvergüenza', 'infeliz', 'bruto', 'bruta', 'bestia', 'animal',
    'rata', 'lacra', 'escoria', 'basura humana', 'lambón', 'lambona', 'gil', 'gil de mierda',
    // Anatomía / sexual explícito
    'pichula', 'picha', 'pinga', 'polla', 'panocha', 'chocho', 'choto', 'chota',
    'pornografia', 'pornografía', 'porno', 'pornoxxx', 'prostituta', 'prostituto', 'putero',
    'follador', 'follar', 'mamada', 'mamadas', 'mamón de', 'chupar verga', 'traga leche',
    'tragaleche', 'orgia', 'orgía', 'pajero', 'pajera', 'pajear', 'masturbacion',
    'masturbación', 'pedofilo', 'pedófilo', 'pedofilia', 'pedófilia',
    // Variantes escritas
    'c0ño', 'm1erda', 'h4ck',
    // Insultos contexto peruano
    'comechicha', 'come chicha', 'pituco de mierda', 'serrano de mierda', 'cholo de mierda',
    'chola de mierda', 'negro de mierda', 'indio de mierda', 'charapa', 'cholo imbecil',
    'serrano imbecil', 'chato de mierda',
    // Groserías y amenazas directas
    'joder', 'jodido', 'jodida', 'jodete', 'jódete', 'cagar', 'cagado', 'cagada', 'cagaste',
    'me cago', 'me cagué', 'me cague', 'vete a la mierda', 'vete al carajo', 'que te jodan',
    'violador', 'violar', 'violacion', 'violación',
    // Odio / extremismo
    'nazi', 'hitler', 'terrorista de mierda',
];

$unicas = [];
foreach ($palabras as $p) {
    $t = mb_strtolower(trim($p), 'UTF-8');
    if ($t === '' || mb_strlen($t, 'UTF-8') > 100) {
        continue;
    }
    $unicas[$t] = true;
}
$lista = array_keys($unicas);
sort($lista);

$st = $pdo->prepare(
    "INSERT IGNORE INTO directorio_publicacion_palabra (termino, estado) VALUES (?, 'activo')"
);

$insertadas = 0;
foreach ($lista as $termino) {
    $st->execute([$termino]);
    $insertadas += (int) $st->rowCount();
}

$stTotal = $pdo->query("SELECT COUNT(*) FROM directorio_publicacion_palabra WHERE estado = 'activo'");
$totalActivas = (int) $stTotal->fetchColumn();

echo "Palabras en seed: " . count($lista) . "\n";
echo "Nuevas insertadas: {$insertadas}\n";
echo "Total activas en BD: {$totalActivas}\n";
echo json_encode([
    'ok' => true,
    'msg' => 'Seed palabras prohibidas PE aplicado',
    'seed_count' => count($lista),
    'inserted' => $insertadas,
    'total_activas' => $totalActivas,
], JSON_UNESCAPED_UNICODE) . "\n";
