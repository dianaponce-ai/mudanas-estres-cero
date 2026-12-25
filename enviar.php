<?php
/**
 * Recibe el formulario de presupuesto:
 * 1. lo guarda en la base de datos (con UTM y clics de anuncios),
 * 2. guarda una copia en leads/presupuestos.csv,
 * 3. avisa por mail,
 * 4. manda el evento Lead a la API de conversiones de Meta,
 * y redirige a la página de gracias.
 */
declare(strict_types=1);

require __DIR__ . '/lib.php';
$config = mec_config();

function volver(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

// Página desde la que vino el pedido (solo las que tienen formulario)
$pagina = '/contacto';
$ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
if ($ref !== '' && !in_array(basename((string) parse_url($ref, PHP_URL_PATH)), ['contacto', 'contacto.html'], true)) {
    $pagina = '/';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    volver('/');
}

$gracias = $config['pagina_gracias'] ?? '/gracias';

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
/** Servicios extra: se pueden elegir varios (checkboxes extras[]). Solo se aceptan los de la lista. */
function extras_elegidos(): string
{
    $validos = ['Embalaje con material', 'Desembalaje', 'Armado/desarmado', 'Izaje', 'Asesoramiento'];
    $v = $_POST['extras'] ?? [];
    if (!is_array($v)) {
        $v = [$v];
    }
    $v = array_values(array_intersect($validos, array_map('strval', $v)));
    return mb_substr(implode(', ', $v), 0, 80);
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
    'extras'         => extras_elegidos(),
    'comentarios'    => campo('comentarios', 1500),
];

// Descuento del aviso de salida ("Psstttt, no te vayas"). El día lo pone el servidor.
// Si cambia, actualizar también DESCUENTO_SALIDA en assets/js/main.js
const DESCUENTO_SALIDA = '5%';
$descuento = campo('descuento_salida', 1) === '1'
    ? DESCUENTO_SALIDA . ' extra si contrata hoy, ' . date('d/m/Y', strtotime(mec_ahora()))
    : '';
// En la base y en el CSV va adelante de los comentarios, así también se ve en el panel
$comentariosGuardados = trim(($descuento !== '' ? "[Descuento: {$descuento}]\n" : '') . $datos['comentarios']);

// Datos de seguimiento que completa el navegador
$seg = [];
foreach (['utm_source' => 120, 'utm_medium' => 120, 'utm_campaign' => 200, 'utm_content' => 200, 'utm_term' => 200,
          'gclid' => 255, 'gbraid' => 255, 'wbraid' => 255, 'fbclid' => 255, 'fbp' => 120, 'fbc' => 400,
          'landing' => 500, 'referrer' => 500, 'pagina' => 255, 'event_id' => 64] as $k => $max) {
    $seg[$k] = linea(campo($k, $max));
}
if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $seg['event_id'])) {
    $seg['event_id'] = bin2hex(random_bytes(12));
}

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
$ahora = mec_ahora();
$recibido = date('d/m/Y H:i', strtotime($ahora));
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
$telInt = mec_tel_internacional($datos['telefono']);

// ---------- 1. Base de datos ----------
$leadId = null;
$db = mec_db();
if ($db) {
    try {
        $st = $db->prepare('INSERT INTO leads
            (creado, nombre, telefono, email, origen, destino, carga, fecha_mudanza, acceso_origen, acceso_destino, extras, comentarios,
             utm_source, utm_medium, utm_campaign, utm_content, utm_term, gclid, gbraid, wbraid, fbclid, fbp, fbc,
             landing, referrer, pagina, event_id, ip, user_agent)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $ahora, $datos['nombre'], $datos['telefono'], $datos['email'] ?: null, $datos['origen'], $datos['destino'], $datos['carga'],
            $datos['fecha'], $datos['acceso_origen'], $datos['acceso_destino'], $datos['extras'] ?: null, $comentariosGuardados ?: null,
            $seg['utm_source'] ?: null, $seg['utm_medium'] ?: null, $seg['utm_campaign'] ?: null, $seg['utm_content'] ?: null, $seg['utm_term'] ?: null,
            $seg['gclid'] ?: null, $seg['gbraid'] ?: null, $seg['wbraid'] ?: null, $seg['fbclid'] ?: null, $seg['fbp'] ?: null, $seg['fbc'] ?: null,
            $seg['landing'] ?: null, $seg['referrer'] ?: null, $seg['pagina'] ?: null, $seg['event_id'], $ip ?: null, $ua ?: null,
        ]);
        $leadId = (int) $db->lastInsertId();
    } catch (Throwable $e) {
        error_log('Mudanzas Estrés Cero · no se pudo guardar el lead: ' . $e->getMessage());
    }
}

// ---------- 2. Respaldo en CSV ----------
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
            fputcsv($fh, ['recibido', 'nombre', 'telefono', 'email', 'origen', 'destino', 'carga', 'fecha', 'acceso_origen', 'acceso_destino', 'extras', 'comentarios', 'utm_source', 'utm_medium', 'utm_campaign', 'gclid', 'fbclid'], ';');
        }
        $fila = [$recibido, $datos['nombre'], $datos['telefono'], $datos['email'], $datos['origen'], $datos['destino'], $datos['carga'], $fechaLinda, $datos['acceso_origen'], $datos['acceso_destino'], $datos['extras'], $comentariosGuardados, $seg['utm_source'], $seg['utm_medium'], $seg['utm_campaign'], $seg['gclid'], $seg['fbclid']];
        // Evita que una celda empiece con fórmula al abrir el CSV en Excel
        $fila = array_map(static fn($c) => preg_match('/^[=+\-@]/', (string) $c) ? "'" . $c : $c, $fila);
        $guardado = fputcsv($fh, $fila, ';') !== false;
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

// ---------- 3. Mail ----------
$origenPauta = trim(implode(' · ', array_filter([$seg['utm_source'], $seg['utm_medium'], $seg['utm_campaign']])));
if ($origenPauta === '') {
    $origenPauta = $seg['gclid'] !== '' ? 'Google Ads' : ($seg['fbclid'] !== '' ? 'Meta Ads' : 'directo u orgánico');
}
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
    . ($descuento !== '' ? "DESCUENTO: {$descuento}\n" : '')
    . 'Comentarios: ' . ($datos['comentarios'] !== '' ? "\n" . $datos['comentarios'] : '-') . "\n\n"
    . "Llegó desde: {$origenPauta}\n";
if ($telInt !== '') {
    $cuerpo .= "Responder por WhatsApp: https://wa.me/{$telInt}\n";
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
    $copiaOculta = array_filter(array_map('trim', explode(',', (string) ($config['copia_oculta'] ?? ''))), fn($m) => filter_var($m, FILTER_VALIDATE_EMAIL));
    if ($copiaOculta) {
        $encabezados[] = 'Bcc: ' . implode(', ', $copiaOculta);
    }
    $enviado = @mail(
        $destinatario,
        '=?UTF-8?B?' . base64_encode($asunto) . '?=',
        $cuerpo,
        implode("\r\n", $encabezados),
        '-f' . $remitente
    );
}

// ---------- 4. API de conversiones de Meta ----------
$capi = false;
$pixel = preg_replace('/\D+/', '', (string) ($config['meta_pixel_id'] ?? '')) ?? '';
$token = trim((string) ($config['meta_capi_token'] ?? ''));
if ($pixel !== '' && $token !== '' && function_exists('curl_init')) {
    $h = static fn(string $v): string => hash('sha256', mb_strtolower(trim($v)));
    $partes = preg_split('/\s+/u', $datos['nombre']) ?: [];
    $userData = array_filter([
        'em' => $datos['email'] !== '' ? [$h($datos['email'])] : null,
        'ph' => $telInt !== '' ? [hash('sha256', $telInt)] : null,
        'fn' => isset($partes[0]) ? [$h($partes[0])] : null,
        'ln' => count($partes) > 1 ? [$h((string) end($partes))] : null,
        'country' => [hash('sha256', 'ar')],
        'client_ip_address' => $ip ?: null,
        'client_user_agent' => $ua ?: null,
        'fbp' => $seg['fbp'] ?: null,
        'fbc' => $seg['fbc'] ?: null,
        'external_id' => $leadId ? [hash('sha256', 'mec-' . $leadId)] : null,
    ]);
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $evento = [
        'event_name' => 'Lead',
        'event_time' => time(),
        'event_id' => $seg['event_id'],
        'action_source' => 'website',
        'event_source_url' => $esquema . '://' . ($_SERVER['HTTP_HOST'] ?? '') . '/' . ($seg['pagina'] !== '' ? ltrim($seg['pagina'], '/') : ltrim($pagina, '/')),
        'user_data' => $userData,
        'custom_data' => ['content_name' => 'Presupuesto de mudanza', 'content_category' => $datos['extras'] ?: 'Traslado'],
    ];
    $payload = ['data' => [$evento]];
    if (!empty($config['meta_test_event_code'])) {
        $payload['test_event_code'] = (string) $config['meta_test_event_code'];
    }
    $version = preg_match('/^v\d+\.\d+$/', (string) ($config['meta_api_version'] ?? '')) ? $config['meta_api_version'] : 'v24.0';
    $ch = curl_init("https://graph.facebook.com/{$version}/{$pixel}/events?access_token=" . rawurlencode($token));
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    $resp = curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $capi = $codigo === 200;
    if (!$capi) {
        error_log('Mudanzas Estrés Cero · API de conversiones respondió ' . $codigo . ': ' . mb_substr((string) $resp, 0, 300));
    }
}

if ($db && $leadId) {
    try {
        $db->prepare('UPDATE leads SET mail_enviado = ?, capi_enviado = ? WHERE id = ?')->execute([$enviado ? 1 : 0, $capi ? 1 : 0, $leadId]);
    } catch (Throwable $e) {
        // sin efecto para el visitante
    }
}

if (!$leadId && !$enviado && !$guardado) {
    volver($pagina . '?error=envio#presupuesto');
}
volver($gracias);
