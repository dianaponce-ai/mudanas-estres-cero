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
