<?php
/**
 * Carga GA4 (opcional) y el píxel de Meta con los IDs de config.php
 * y define window.mecEvento() para medir los eventos del sitio.
 * Google Tag Manager va directo en el HTML de cada página.
 * Se incluye en el <head> de cada página como <script src="seguimiento.php"></script>.
 */
declare(strict_types=1);
require __DIR__ . '/lib.php';
$c = mec_config();

$ga4 = preg_match('/^G-[A-Z0-9]+$/', (string) ($c['ga4_id'] ?? '')) ? $c['ga4_id'] : '';
$pixel = preg_replace('/\D+/', '', (string) ($c['meta_pixel_id'] ?? '')) ?? '';

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=600');
?>
/* Seguimiento · Mudanzas Estrés Cero */
(function (w, d) {
  "use strict";
  var GA4 = <?= json_encode($ga4) ?>, PIXEL = <?= json_encode($pixel) ?>;
  w.dataLayer = w.dataLayer || [];

  function cargar(src) { var s = d.createElement("script"); s.async = true; s.src = src; d.head.appendChild(s); }

  if (GA4) {
    w.gtag = function () { w.dataLayer.push(arguments); };
    w.gtag("js", new Date());
    w.gtag("config", GA4);
    cargar("https://www.googletagmanager.com/gtag/js?id=" + GA4);
  }
  if (PIXEL) {
    !function (f, b, e, v, n, t, s) {
      if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
      if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = "2.0"; n.queue = [];
      t = b.createElement(e); t.async = !0; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s);
    }(w, d, "script", "https://connect.facebook.net/en_US/fbevents.js");
    w.fbq("init", PIXEL);
    w.fbq("track", "PageView");
  }

  // Nombres de cada evento en GA4 y en Meta
  var MAPA = {
    lead:          { ga4: "generate_lead",  meta: "Lead" },
    whatsapp:      { ga4: "whatsapp_click", meta: "Contact" },
    form_inicio:   { ga4: "form_start",     meta: null },
    ver_contacto:  { ga4: "view_contact",   meta: "ViewContent" }
  };

  w.mecEvento = function (nombre, params, eventId) {
    params = params || {};
    var m = MAPA[nombre] || { ga4: nombre, meta: null };
    var dl = { event: "mec_" + nombre, event_id: eventId || null };
    for (var k in params) dl[k] = params[k];
    w.dataLayer.push(dl);
    if (GA4 && w.gtag && m.ga4) w.gtag("event", m.ga4, params);
    if (PIXEL && w.fbq && m.meta) w.fbq("track", m.meta, params, eventId ? { eventID: eventId } : undefined);
  };
})(window, document);
