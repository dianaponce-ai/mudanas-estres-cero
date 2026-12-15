<?php
/**
 * Configuración del formulario de presupuesto · Mudanzas Estrés Cero
 *
 * Completá "destinatario" con el mail donde tienen que llegar los pedidos.
 * "remitente" tiene que ser una casilla del mismo dominio del sitio en Hostinger
 * (por ejemplo web@tudominio.com.ar), así los mails no caen en spam.
 */
return [
    // Mail que recibe los pedidos de presupuesto. Se pueden poner varios separados por coma.
    'destinatario' => '',

    // Casilla del dominio que figura como remitente.
    'remitente' => '',
    'remitente_nombre' => 'Web Mudanzas Estrés Cero',

    // Asunto del mail que llega.
    'asunto' => 'Nuevo pedido de presupuesto desde la web',

    // Guarda además cada pedido en leads/presupuestos.csv (respaldo, no se ve desde la web).
    'guardar_csv' => true,

    // Página a la que se va después de enviar.
    'pagina_gracias' => 'gracias.html',
];
