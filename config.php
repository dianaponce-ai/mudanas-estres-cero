<?php
/**
 * Configuración del sitio · Mudanzas Estrés Cero
 *
 * Los datos privados (contraseña de la base de datos, token de la API de conversiones
 * y clave del panel) NO van en este archivo, que está en GitHub. Van en config.local.php,
 * que se crea en el servidor de Hostinger y nunca se sube al repo.
 * Copiá config.local.ejemplo.php como config.local.php y completalo ahí.
 */
return [
    // ---------- Mail de aviso ----------
    // Mail que recibe los pedidos de presupuesto (se pueden poner varios separados por coma).
    'destinatario' => 'mudanzasestrescero@gmail.com, anahirrojas275@gmail.com',
    // Copia oculta (CCO) de cada pedido. Se completa solo en config.local.php para que no quede en GitHub.
    'copia_oculta' => '',
    // Casilla del dominio que figura como remitente (creala en Hostinger › Correos para que los avisos no caigan en spam).
    'remitente' => 'web@mudanzasestrescero.online',
    'remitente_nombre' => 'Web Mudanzas Estrés Cero',
    'asunto' => 'Nuevo pedido de presupuesto desde la web',
    // Envío por SMTP con la casilla del remitente (Hostinger tiene desactivado mail() en este hosting).
    // La contraseña de la casilla va SOLO en config.local.php como 'smtp_clave'. Sin clave, se intenta con mail().
    'smtp_host' => 'smtp.hostinger.com',
    'smtp_puerto' => 465,
    'smtp_usuario' => '', // vacío = usa el remitente
    'smtp_clave' => '',

    // ---------- Base de datos MySQL (Hostinger) ----------
    // Los cuatro datos se completan en config.local.php.
    'db_host' => 'localhost',
    'db_nombre' => '',
    'db_usuario' => '',
    'db_clave' => '',

    // ---------- Seguimiento para la pauta ----------
    // Google Tag Manager (GTM-PSGLLRTB) ya está en el HTML de cada página.
    // GA4 se configura adentro de GTM. Completá 'ga4_id' solo si algún día se saca GTM.
    'ga4_id' => '',        // G-XXXXXXXXXX
    'meta_pixel_id' => '', // solo números
    // API de conversiones de Meta: el token va en config.local.php.
    'meta_capi_token' => '',
    'meta_test_event_code' => '', // TEST12345 mientras se prueba en el Administrador de eventos; después vacío
    'meta_api_version' => 'v24.0',

    // ---------- Panel de leads (/panel) ----------
    // La clave va en config.local.php.
    'panel_clave' => '',

    // ---------- Otros ----------
    // Copia de cada pedido en leads/presupuestos.csv (respaldo si la base de datos falla).
    'guardar_csv' => true,
    'pagina_gracias' => '/gracias',
];
