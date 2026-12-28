# Mudanzas Estrés Cero · sitio web

Sitio en HTML, CSS y JS con PHP para el formulario, base de datos MySQL para los leads, seguimiento para la pauta y un panel protegido.

## Páginas
- `index.html` · landing: beneficios incluidos, servicios, galería, videos, reseñas, zonas, preguntas y formulario.
- `nosotros.html` · el equipo y los compromisos.
- `contacto.html` · formulario de presupuesto y datos de contacto.
- `blog.html` · índice del blog. Cada nota es una página: `checklist-de-mudanza.html`, `tips-para-embalar.html`, `errores-al-mudarte.html` y `caja-de-la-primera-noche.html`. Al sumar una nota, agregarla también en `blog.html`, `sitemap.xml` y la regla de `.htaccess`.
- `gracias.html` · gracias después de enviar: resumen del pedido, botón para mandarlo también por WhatsApp y evento de conversión.
- `panel/` · panel de leads con clave (estado, notas, origen de pauta y exportación a CSV).

## Diseño
Negro, amarillo y blanco, sin emojis ni cursivas. Títulos en Red Hat Display y textos en Red Hat Text (licencia OFL), servidas desde `assets/fonts`. Al cambiar `styles.css` o `main.js`, subir el número `?v=` en todas las páginas.

## Reseñas
Se cargan en `assets/data/testimonios.json` (ver `COMO-CARGAR-TESTIMONIOS.md`). Solo reseñas reales. Mientras la lista está vacía, la sección muestra los botones a Google.

## Qué pasa cuando alguien completa el formulario (`enviar.php`)
1. Se guarda en la tabla `leads` de MySQL, con UTM, gclid, gbraid, wbraid, fbclid, cookies de Meta (_fbp, _fbc), página de entrada y referencia. La tabla se crea sola la primera vez.
2. Se guarda una copia en `leads/presupuestos.csv` (bloqueado para la web).
3. Llega un mail de aviso con los datos y de qué campaña vino.
4. Se manda el evento `Lead` a la API de conversiones de Meta (si hay píxel y token), con el mismo ID que el píxel para no duplicar.
5. Redirige a `gracias.html`.

## Seguimiento
- **Google Tag Manager** `GTM-PSGLLRTB` en el HTML de todas las páginas (GA4 y Google Ads se configuran dentro de GTM).
- **Píxel de Meta**: se carga desde `seguimiento.php` cuando `meta_pixel_id` tiene valor.
- Eventos al `dataLayer` (para usar como activadores en GTM):
  - `mec_lead` · formulario enviado (en gracias.html, una vez por envío). En Meta: `Lead`. En GA4 directo: `generate_lead`.
  - `mec_whatsapp` · clic en cualquier botón de WhatsApp, con `ubicacion`. En Meta: `Contact`.
  - `mec_form_inicio` · primera vez que alguien toca el formulario.
  - Cada evento lleva `event_id`.

## Configuración
`config.php` tiene los valores públicos. Los privados van en **`config.local.php`**, que se crea en el servidor y no se sube a GitHub (modelo en `config.local.ejemplo.php`):
- `destinatario` y `remitente` del mail.
- `db_nombre`, `db_usuario`, `db_clave` de la base de datos.
- `meta_pixel_id` y `meta_capi_token`.
- `panel_clave` para entrar a `/panel`.

## Publicar en Hostinger
1. **Git**: hPanel › Sitios web › el dominio › Avanzado › GIT. Repositorio `https://github.com/dianaponce-ai/mudanas-estres-cero.git`, rama `main`, directorio vacío. Crear y Desplegar. (Opcional: Auto Deployment con el webhook en GitHub.)
2. **Base de datos**: Bases de datos › Administración. Crear base y usuario con una clave segura. Anotar el nombre completo de la base y del usuario (empiezan con `u…_`).
3. **Correo**: Correos › crear la casilla remitente del dominio (por ejemplo `web@dominio`).
4. **config.local.php**: Archivos › Administrador de archivos › `public_html`. Duplicar `config.local.ejemplo.php` como `config.local.php` y completar los datos.
5. **SSL**: Seguridad › SSL, activarlo para el dominio.
6. **Prueba**: mandar un pedido desde el sitio y verlo en `/panel`.

WhatsApp de los botones: 11-3317-0903 (`wa.me/5491133170903`).
