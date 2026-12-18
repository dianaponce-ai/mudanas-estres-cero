<?php
/**
 * Funciones compartidas: configuración y base de datos.
 */
declare(strict_types=1);

function mec_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $config = require __DIR__ . '/config.php';
    if (is_file(__DIR__ . '/config.local.php')) {
        $config = array_merge($config, (array) require __DIR__ . '/config.local.php');
    }
    return $config;
}

/** Conexión a la base de datos, o null si no está configurada o falla. */
function mec_db(): ?PDO
{
    static $pdo = false;
    if ($pdo !== false) {
        return $pdo;
    }
    $c = mec_config();
    $pdo = null;
    try {
        if (!empty($c['db_dsn'])) { // solo para pruebas locales
            $pdo = new PDO($c['db_dsn']);
        } elseif (!empty($c['db_nombre']) && !empty($c['db_usuario'])) {
            $dsn = 'mysql:host=' . ($c['db_host'] ?: 'localhost') . ';dbname=' . $c['db_nombre'] . ';charset=utf8mb4';
            $pdo = new PDO($dsn, (string) $c['db_usuario'], (string) $c['db_clave'], [
                PDO::ATTR_TIMEOUT => 5,
            ]);
        }
        if ($pdo) {
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            mec_crear_tabla($pdo);
        }
    } catch (Throwable $e) {
        error_log('Mudanzas Estrés Cero · base de datos: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

function mec_crear_tabla(PDO $pdo): void
{
    $mysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $sufijo = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $pdo->exec("CREATE TABLE IF NOT EXISTS leads (
        id {$id},
        creado DATETIME NOT NULL,
        nombre VARCHAR(80) NOT NULL,
        telefono VARCHAR(30) NOT NULL,
        email VARCHAR(120) NULL,
        origen VARCHAR(160) NOT NULL,
        destino VARCHAR(160) NOT NULL,
        carga TEXT NOT NULL,
        fecha_mudanza DATE NULL,
        acceso_origen VARCHAR(40) NULL,
        acceso_destino VARCHAR(40) NULL,
        extras VARCHAR(80) NULL,
        comentarios TEXT NULL,
        utm_source VARCHAR(120) NULL,
        utm_medium VARCHAR(120) NULL,
        utm_campaign VARCHAR(200) NULL,
        utm_content VARCHAR(200) NULL,
        utm_term VARCHAR(200) NULL,
        gclid VARCHAR(255) NULL,
        gbraid VARCHAR(255) NULL,
        wbraid VARCHAR(255) NULL,
        fbclid VARCHAR(255) NULL,
        fbp VARCHAR(120) NULL,
        fbc VARCHAR(400) NULL,
        landing VARCHAR(500) NULL,
        referrer VARCHAR(500) NULL,
        pagina VARCHAR(255) NULL,
        event_id VARCHAR(64) NULL,
        ip VARCHAR(45) NULL,
        user_agent VARCHAR(400) NULL,
        mail_enviado TINYINT NOT NULL DEFAULT 0,
        capi_enviado TINYINT NOT NULL DEFAULT 0,
        estado VARCHAR(20) NOT NULL DEFAULT 'nuevo',
        notas TEXT NULL,
        actualizado DATETIME NULL
    ){$sufijo}");
}

function mec_ahora(): string
{
    return (new DateTime('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d H:i:s');
}

/** Teléfono argentino en formato internacional (549...) para WhatsApp y Meta. */
function mec_tel_internacional(string $tel): string
{
    $d = preg_replace('/\D+/', '', $tel) ?? '';
    if ($d === '') {
        return '';
    }
    if (str_starts_with($d, '54')) {
        return $d;
    }
    $d = ltrim($d, '0');
    return strlen($d) <= 10 ? '549' . $d : $d;
}

const MEC_ESTADOS = [
    'nuevo' => 'Nuevo',
    'contactado' => 'Contactado',
    'presupuestado' => 'Presupuesto enviado',
    'ganado' => 'Mudanza confirmada',
    'perdido' => 'No avanzó',
];

/**
 * Envía un mail por SMTP con usuario y contraseña (por defecto la casilla del dominio en Hostinger).
 * $destinos incluye a todos los que lo reciben (también la copia oculta).
 * $mensaje son los encabezados y el cuerpo, ya armados, con saltos \r\n.
 */
function mec_smtp_enviar(array $c, string $remitente, array $destinos, string $mensaje): bool
{
    $host = (string) ($c['smtp_host'] ?? 'smtp.hostinger.com');
    $puerto = (int) ($c['smtp_puerto'] ?? 465);
    $usuario = (string) (($c['smtp_usuario'] ?? '') ?: $remitente);
    $clave = (string) ($c['smtp_clave'] ?? '');
    $esquema = (string) ($c['smtp_seguridad'] ?? 'ssl'); // ssl (465) o tcp (solo para pruebas locales)

    $errno = 0;
    $errstr = '';
    $s = @stream_socket_client("{$esquema}://{$host}:{$puerto}", $errno, $errstr, 15);
    if (!$s) {
        error_log("Mudanzas Estrés Cero · SMTP: no se pudo conectar a {$host}:{$puerto} ({$errstr})");
        return false;
    }
    stream_set_timeout($s, 15);

    $leer = static function () use ($s): string {
        $resp = '';
        while (($linea = fgets($s, 1024)) !== false) {
            $resp .= $linea;
            if (strlen($linea) < 4 || $linea[3] !== '-') {
                break;
            }
        }
        return $resp;
    };
    $paso = static function (?string $cmd, array $esperados, string $etiqueta = '') use ($s, $leer): bool {
        if ($cmd !== null) {
            fwrite($s, $cmd . "\r\n");
        }
        $resp = $leer();
        if (!in_array((int) substr($resp, 0, 3), $esperados, true)) {
            // Nunca se registra el usuario ni la clave: solo el nombre del paso
            $nombre = $etiqueta !== '' ? $etiqueta : (strtok((string) $cmd, ' :') ?: 'saludo');
            error_log('Mudanzas Estrés Cero · SMTP: respuesta inesperada en ' . $nombre . ': ' . mb_substr(trim($resp), 0, 200));
            return false;
        }
        return true;
    };

    $nombreHost = preg_replace('/[^a-z0-9.\-]/i', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
    $ok = $paso(null, [220])
        && $paso('EHLO ' . $nombreHost, [250])
        && $paso('AUTH LOGIN', [334])
        && $paso(base64_encode($usuario), [334], 'usuario')
        && $paso(base64_encode($clave), [235], 'clave')
        && $paso('MAIL FROM:<' . $remitente . '>', [250]);
    if ($ok) {
        foreach ($destinos as $d) {
            if (!$paso('RCPT TO:<' . $d . '>', [250, 251])) {
                $ok = false;
                break;
            }
        }
    }
    if ($ok) {
        // Normaliza saltos de línea y duplica los puntos al inicio de línea (regla de SMTP)
        $datos = preg_replace("/\r?\n/", "\r\n", $mensaje) ?? $mensaje;
        $datos = preg_replace('/^\./m', '..', $datos) ?? $datos;
        $ok = $paso('DATA', [354]) && $paso(rtrim($datos, "\r\n") . "\r\n.", [250], 'mensaje');
    }
    fwrite($s, "QUIT\r\n");
    fclose($s);
    return $ok;
}
