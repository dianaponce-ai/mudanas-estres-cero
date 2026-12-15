<?php
/**
 * Recibe el formulario de presupuesto, lo manda por mail, lo guarda en un CSV de respaldo
 * y redirige a la página de gracias.
 */
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
// Opcional: config.local.php (no se sube a GitHub) pisa los valores de config.php
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, (array) require __DIR__ . '/config.local.php');
}

function volver(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

// Página desde la que vino el pedido (solo las que tienen formulario)
$pagina = 'contacto.html';
$ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
if ($ref !== '' && basename((string) parse_url($ref, PHP_URL_PATH)) !== 'contacto.html') {
    $pagina = 'index.html';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    volver('index.html');
}

$gracias = $config['pagina_gracias'] ?? 'gracias.html';

// Anti-spam: campo trampa y envío demasiado rápido
if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
    volver($gracias);
}
$inicio = (int) ($_POST['inicio'] ?? 0);
if ($inicio > 0 && (time() - $inicio) < 3) {
    volver($gracias);
}

function campo(string $nombre, int $max = 300): string
{
    $v = (string) ($_POST[$nombre] ?? '');
    $v = trim(strip_tags($v));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}
function linea(string $v): string
{
    return trim(preg_replace('/\s+/u', ' ', $v) ?? '');
}

$datos = [
    'nombre'         => linea(campo('nombre', 80)),
    'telefono'       => linea(campo('telefono', 30)),
    'email'          => linea(campo('email', 120)),
    'origen'         => linea(campo('origen', 160)),
    'destino'        => linea(campo('destino', 160)),
    'carga'          => campo('carga', 1500),
    'fecha'          => linea(campo('fecha', 10)),
    'acceso_origen'  => linea(campo('acceso_origen', 40)),
    'acceso_destino' => linea(campo('acceso_destino', 40)),
    'extras'         => linea(campo('extras', 80)),
    'comentarios'    => campo('comentarios', 1500),
];

$obligatorios = ['nombre', 'telefono', 'origen', 'destino', 'carga', 'fecha', 'acceso_origen', 'acceso_destino'];
foreach ($obligatorios as $o) {
    if ($datos[$o] === '') {
        volver($pagina . '?error=datos#presupuesto');
    }
}
if ($datos['email'] !== '' && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
    $datos['email'] = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datos['fecha'])) {
    volver($pagina . '?error=datos#presupuesto');
}
$fechaLinda = implode('/', array_reverse(explode('-', $datos['fecha'])));
$recibido = (new DateTime('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('d/m/Y H:i');

// ---------- Mail ----------
$telLimpio = preg_replace('/\D+/', '', $datos['telefono']) ?? '';
$cuerpo = "Nuevo pedido de presupuesto · Mudanzas Estrés Cero\n"
    . "Recibido: {$recibido} (hora de Argentina)\n\n"
    . "Nombre: {$datos['nombre']}\n"
    . "WhatsApp / teléfono: {$datos['telefono']}\n"
    . 'Email: ' . ($datos['email'] !== '' ? $datos['email'] : '-') . "\n\n"
    . "1. Dirección de origen: {$datos['origen']}\n"
    . "2. Dirección de destino: {$datos['destino']}\n"
    . "3. Qué necesita trasladar:\n{$datos['carga']}\n"
    . "4. Fecha aproximada: {$fechaLinda}\n"
    . "5. Escaleras o ascensor: origen {$datos['acceso_origen']} · destino {$datos['acceso_destino']}\n\n"
    . 'Servicios extra: ' . ($datos['extras'] !== '' ? $datos['extras'] : 'solo el traslado') . "\n"
    . 'Comentarios: ' . ($datos['comentarios'] !== '' ? "\n" . $datos['comentarios'] : '-') . "\n";
if ($telLimpio !== '') {
    $cuerpo .= "\nResponder por WhatsApp: https://wa.me/" . (strlen($telLimpio) <= 10 ? '549' . ltrim($telLimpio, '0') : $telLimpio) . "\n";
}

$enviado = false;
$destinatario = trim((string) ($config['destinatario'] ?? ''));
$remitente = trim((string) ($config['remitente'] ?? ''));
if ($destinatario !== '' && filter_var($remitente, FILTER_VALIDATE_EMAIL)) {
    $asunto = (string) ($config['asunto'] ?? 'Nuevo pedido de presupuesto') . ' · ' . $datos['nombre'];
    $nombreRemitente = '=?UTF-8?B?' . base64_encode((string) ($config['remitente_nombre'] ?? 'Web')) . '?=';
    $encabezados = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        "From: {$nombreRemitente} <{$remitente}>",
    ];
    if ($datos['email'] !== '') {
        $encabezados[] = 'Reply-To: ' . $datos['email'];
    }
    $enviado = @mail(
        $destinatario,
        '=?UTF-8?B?' . base64_encode($asunto) . '?=',
        $cuerpo,
        implode("\r\n", $encabezados),
        '-f' . $remitente
    );
}

// ---------- Respaldo en CSV ----------
$guardado = false;
if (!empty($config['guardar_csv'])) {
    $dir = __DIR__ . '/leads';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $archivo = $dir . '/presupuestos.csv';
    $nuevo = !file_exists($archivo);
    $fh = @fopen($archivo, 'ab');
    if ($fh) {
        flock($fh, LOCK_EX);
        if ($nuevo) {
            fwrite($fh, "\xEF\xBB\xBF");
            fputcsv($fh, ['recibido', 'nombre', 'telefono', 'email', 'origen', 'destino', 'carga', 'fecha', 'acceso_origen', 'acceso_destino', 'extras', 'comentarios', 'mail_enviado'], ';');
        }
        $fila = [$recibido, $datos['nombre'], $datos['telefono'], $datos['email'], $datos['origen'], $datos['destino'], $datos['carga'], $fechaLinda, $datos['acceso_origen'], $datos['acceso_destino'], $datos['extras'], $datos['comentarios'], $enviado ? 'si' : 'no'];
        // Evita que una celda empiece con fórmula al abrir el CSV en Excel
        $fila = array_map(static fn($c) => preg_match('/^[=+\-@]/', (string) $c) ? "'" . $c : $c, $fila);
        $guardado = fputcsv($fh, $fila, ';') !== false;
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

if (!$enviado && !$guardado) {
    volver($pagina . '?error=envio#presupuesto');
}
volver($gracias);
