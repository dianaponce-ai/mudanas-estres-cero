# Mudanzas Estrés Cero · sitio web

Sitio estático (HTML, CSS y JS) con un PHP simple para el formulario de presupuesto. No usa base de datos.

## Páginas
- `index.html` · landing: servicios, la camioneta, cómo trabajamos, material sin costo, zonas y formulario.
- `nosotros.html` · ¡Seguimos creciendo!, compromisos y equipo.
- `contacto.html` · formulario de presupuesto y datos de contacto.
- `gracias.html` · página de gracias después de enviar. Muestra el resumen y un botón para mandarlo también por WhatsApp.

## Formulario
`enviar.php` recibe los datos (origen, destino, qué trasladar, fecha, escaleras o ascensor, nombre y WhatsApp), los manda por mail y guarda una copia en `leads/presupuestos.csv` (bloqueado para la web y fuera de Git). Después redirige a `gracias.html`.

El mail se configura en `config.php`:
- `destinatario`: el mail que recibe los pedidos.
- `remitente`: una casilla del dominio del sitio creada en Hostinger (por ejemplo `web@dominio`).

Si preferís no dejar el mail en el repo, creá en el servidor un `config.local.php` con los mismos campos: pisa a `config.php` y no se sube a GitHub.

## Publicar en Hostinger
1. hPanel › Sitios web › el dominio › Avanzado › **GIT**.
2. Repositorio: `https://github.com/dianaponce-ai/mudanas-estres-cero.git`, rama `main`, directorio vacío (se instala en `public_html`). `public_html` tiene que estar vacío.
3. **Crear** y después **Desplegar**. Para que se actualice solo con cada cambio, activá **Auto Deployment** y pegá el webhook en GitHub (Settings › Webhooks).
4. Correos › crear la casilla remitente del dominio.
5. Activá el SSL del dominio (Seguridad › SSL).

WhatsApp de los botones: 11-3317-0903 (`wa.me/5491133170903`).
