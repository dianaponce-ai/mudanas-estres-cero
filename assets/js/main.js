/* Mudanzas Estrés Cero · interacciones del sitio y datos para la pauta */
(function () {
  "use strict";

  var WHATSAPP = "5491133170903";
  var CLAVE_RESUMEN = "mec_presupuesto";
  var CLAVE_ORIGEN = "mec_origen";
  var DIAS_ORIGEN = 90;

  function evento(nombre, params, eventId) {
    try { if (window.mecEvento) window.mecEvento(nombre, params || {}, eventId); } catch (e) { /* sin seguimiento */ }
  }
  function leerCookie(nombre) {
    var m = document.cookie.match(new RegExp("(?:^|; )" + nombre + "=([^;]*)"));
    return m ? decodeURIComponent(m[1]) : "";
  }
  function nuevoId() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID().replace(/-/g, "");
    return Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
  }
  function guardar(clave, valor, almacen) {
    try { (almacen || localStorage).setItem(clave, JSON.stringify(valor)); } catch (e) { /* sin almacenamiento */ }
  }
  function leer(clave, almacen) {
    try { return JSON.parse((almacen || localStorage).getItem(clave) || "null"); } catch (e) { return null; }
  }

  // ---------- Origen de la visita (UTM y clics de anuncios) ----------
  // Se guarda la primera visita con datos de campaña y se renueva si llega una campaña nueva.
  var params = new URLSearchParams(window.location.search);
  var CAMPOS = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "utm_term", "gclid", "gbraid", "wbraid", "fbclid"];
  var origen = leer(CLAVE_ORIGEN);
  if (origen && origen.t && Date.now() - origen.t > DIAS_ORIGEN * 864e5) origen = null;
  var hayCampania = CAMPOS.some(function (c) { return params.get(c); });
  if (hayCampania) {
    origen = { t: Date.now(), landing: location.pathname + location.search, referrer: document.referrer.slice(0, 500) };
    CAMPOS.forEach(function (c) { if (params.get(c)) origen[c] = params.get(c).slice(0, 255); });
    if (origen.fbclid) origen.fbc = "fb.1." + Date.now() + "." + origen.fbclid;
    guardar(CLAVE_ORIGEN, origen);
  } else if (!origen) {
    origen = { t: Date.now(), landing: location.pathname + location.search, referrer: document.referrer.slice(0, 500) };
    guardar(CLAVE_ORIGEN, origen);
  }

  // ---------- Menú móvil ----------
  var botonMenu = document.getElementById("boton-menu");
  var menu = document.getElementById("menu");
  if (botonMenu && menu) {
    botonMenu.addEventListener("click", function () {
      var abierto = menu.classList.toggle("abierto");
      botonMenu.setAttribute("aria-expanded", abierto ? "true" : "false");
      botonMenu.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú");
    });
    menu.addEventListener("click", function (e) {
      if (e.target.closest("a")) {
        menu.classList.remove("abierto");
        botonMenu.setAttribute("aria-expanded", "false");
      }
    });
  }

  // Sombra del encabezado al bajar
  var encabezado = document.getElementById("encabezado");
  if (encabezado) {
    var alBajar = function () { encabezado.classList.toggle("con-sombra", window.scrollY > 10); };
    window.addEventListener("scroll", alBajar, { passive: true });
    alBajar();
  }

  // Año del pie
  document.querySelectorAll("[data-anio]").forEach(function (el) { el.textContent = new Date().getFullYear(); });

  // Animación de entrada
  var aparecen = document.querySelectorAll(".aparece");
  if ("IntersectionObserver" in window) {
    var obs = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add("visible"); obs.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    aparecen.forEach(function (el) { obs.observe(el); });
  } else {
    aparecen.forEach(function (el) { el.classList.add("visible"); });
  }

  // ---------- Clics a WhatsApp ----------
  document.addEventListener("click", function (e) {
    var a = e.target.closest('a[href*="wa.me/"]');
    if (!a || a.hasAttribute("data-wa-resumen")) return;
    var donde = a.classList.contains("whatsapp-flotante") ? "boton_flotante"
      : a.closest(".pie") ? "pie" : a.closest(".heroe") ? "portada" : "pagina";
    evento("whatsapp", { ubicacion: donde, pagina: location.pathname }, nuevoId());
  });

  // ---------- Formulario de presupuesto ----------
  function hoyISO() {
    var d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 10);
  }
  function oculto(form, nombre, valor) {
    var i = form.querySelector('input[type=hidden][name="' + nombre + '"]');
    if (!i) { i = document.createElement("input"); i.type = "hidden"; i.name = nombre; form.appendChild(i); }
    i.value = valor || "";
  }

  document.querySelectorAll("[data-form-presupuesto]").forEach(function (form) {
    var fecha = form.querySelector("[data-fecha]");
    if (fecha) fecha.min = hoyISO();

    var inicio = form.querySelector("[data-inicio]");
    if (inicio) inicio.value = String(Math.floor(Date.now() / 1000));

    var alerta = form.querySelector("[data-alerta]");
    if (params.get("error") && alerta) {
      alerta.textContent = params.get("error") === "envio"
        ? "No pudimos enviar tu pedido. Probá de nuevo o escribinos por WhatsApp al 11-3317-0903."
        : "Revisá los campos marcados: falta completar algún dato.";
      alerta.classList.add("visible");
    }

    var empezado = false;
    form.addEventListener("focusin", function () {
      if (empezado) return;
      empezado = true;
      evento("form_inicio", { pagina: location.pathname });
    });

    form.addEventListener("submit", function (e) {
      if (!form.checkValidity()) {
        e.preventDefault();
        if (alerta) {
          alerta.textContent = "Revisá los campos marcados: falta completar algún dato.";
          alerta.classList.add("visible");
        }
        var primero = form.querySelector(":invalid");
        if (primero) primero.focus();
        return;
      }

      // Datos de seguimiento que viajan con el formulario
      var o = leer(CLAVE_ORIGEN) || {};
      CAMPOS.forEach(function (c) { oculto(form, c, o[c]); });
      oculto(form, "landing", o.landing);
      oculto(form, "referrer", o.referrer);
      oculto(form, "pagina", location.pathname);
      oculto(form, "fbp", leerCookie("_fbp"));
      oculto(form, "fbc", leerCookie("_fbc") || o.fbc || "");
      var eventId = nuevoId();
      oculto(form, "event_id", eventId);

      // Resumen para la página de gracias (WhatsApp y evento de conversión)
      var datos = new FormData(form);
      guardar(CLAVE_RESUMEN, {
        nombre: datos.get("nombre") || "",
        origen: datos.get("origen") || "",
        destino: datos.get("destino") || "",
        carga: datos.get("carga") || "",
        fecha: datos.get("fecha") || "",
        acceso_origen: datos.get("acceso_origen") || "",
        acceso_destino: datos.get("acceso_destino") || "",
        extras: datos.get("extras") || "",
        event_id: eventId,
        pendiente: true
      }, sessionStorage);

      var boton = form.querySelector("button[type=submit]");
      if (boton) { boton.disabled = true; boton.textContent = "Enviando…"; }
    });
  });

  // ---------- Página de gracias ----------
  var cajaResumen = document.querySelector("[data-resumen]");
  if (cajaResumen) {
    var r = leer(CLAVE_RESUMEN, sessionStorage);
    if (r && r.origen) {
      // Conversión: se mide una sola vez por envío (con el mismo ID que la API de conversiones)
      if (r.pendiente) {
        evento("lead", { formulario: "presupuesto", servicio: r.extras || "traslado" }, r.event_id);
        r.pendiente = false;
        guardar(CLAVE_RESUMEN, r, sessionStorage);
      }

      var fechaLinda = r.fecha ? r.fecha.split("-").reverse().join("/") : "";
      var filas = [
        ["Origen", r.origen + (r.acceso_origen ? " (" + r.acceso_origen + ")" : "")],
        ["Destino", r.destino + (r.acceso_destino ? " (" + r.acceso_destino + ")" : "")],
        ["Qué llevamos", r.carga],
        ["Fecha", fechaLinda]
      ];
      if (r.extras) filas.push(["Extras", r.extras]);

      var lista = cajaResumen.querySelector("[data-resumen-lista]");
      filas.forEach(function (f) {
        if (!f[1]) return;
        var dt = document.createElement("dt"); dt.textContent = f[0];
        var dd = document.createElement("dd"); dd.textContent = f[1];
        lista.appendChild(dt); lista.appendChild(dd);
      });
      cajaResumen.classList.add("visible");

      var texto = "¡Hola! Soy " + r.nombre + " y acabo de pedir presupuesto en la web 🚚\n" +
        "1⃣ Origen: " + filas[0][1] + "\n" +
        "2⃣ Destino: " + filas[1][1] + "\n" +
        "3⃣ Qué necesito trasladar: " + r.carga + "\n" +
        "4⃣ Fecha aproximada: " + fechaLinda + "\n" +
        "5⃣ Escaleras o ascensor: origen " + (r.acceso_origen || "-") + ", destino " + (r.acceso_destino || "-");
      if (r.extras) texto += "\nExtras: " + r.extras;

      var botonWa = document.querySelector("[data-wa-resumen]");
      if (botonWa) {
        botonWa.href = "https://wa.me/" + WHATSAPP + "?text=" + encodeURIComponent(texto);
        botonWa.addEventListener("click", function () { evento("whatsapp", { ubicacion: "gracias", pagina: location.pathname }, nuevoId()); });
      }
    }
  }
})();
