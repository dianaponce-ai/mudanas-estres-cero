/* Mudanzas Estrés Cero · interacciones del sitio y datos para la pauta */
(function () {
  "use strict";

  var WHATSAPP = "5491133170903";
  var CLAVE_RESUMEN = "mec_presupuesto";
  var CLAVE_ORIGEN = "mec_origen";
  var DIAS_ORIGEN = 90;
  var CLAVE_AVISO = "mec_aviso_salida";
  var DESCUENTO_SALIDA = "5%"; // si cambia, actualizar también DESCUENTO_SALIDA en enviar.php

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
    guardar("mec_whatsapp", true, sessionStorage);
    var donde = a.classList.contains("whatsapp-flotante") ? "boton_flotante"
      : a.closest(".aviso-salida") ? "aviso_salida"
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

  // Descuento del aviso de salida: vale solo el día en que se mostró
  function descuentoActivo() {
    var a = leer(CLAVE_AVISO);
    return !!a && a.dia === hoyISO();
  }
  function diaCorto() { return hoyISO().slice(5).split("-").reverse().join("/"); }
  function mostrarDescuentoEnFormularios() {
    if (!descuentoActivo()) return;
    document.querySelectorAll("[data-form-presupuesto]").forEach(function (form) {
      if (form.querySelector(".descuento-activo")) return;
      var p = document.createElement("p");
      p.className = "descuento-activo";
      p.textContent = "🎁 Tenés un " + DESCUENTO_SALIDA + " de descuento extra si contratás hoy, " + diaCorto() + ".";
      form.insertBefore(p, form.querySelector(".campos"));
    });
  }
  mostrarDescuentoEnFormularios();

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
      var conDescuento = descuentoActivo();
      oculto(form, "descuento_salida", conDescuento ? "1" : "");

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
        extras: datos.getAll("extras[]").join(", "),
        descuento: conDescuento ? DESCUENTO_SALIDA + " extra contratando el " + diaCorto() : "",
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
      if (r.descuento) filas.push(["Descuento", r.descuento]);

      var lista = cajaResumen.querySelector("[data-resumen-lista]");
      filas.forEach(function (f) {
        if (!f[1]) return;
        var dt = document.createElement("dt"); dt.textContent = f[0];
        var dd = document.createElement("dd"); dd.textContent = f[1];
        lista.appendChild(dt); lista.appendChild(dd);
      });
      cajaResumen.classList.add("visible");

      var texto = "Visité la web de Mudanzas Estrés Cero y quiero más información.\nSoy " + r.nombre + " y acabo de pedir presupuesto:\n" +
        "1⃣ Origen: " + filas[0][1] + "\n" +
        "2⃣ Destino: " + filas[1][1] + "\n" +
        "3⃣ Qué necesito trasladar: " + r.carga + "\n" +
        "4⃣ Fecha aproximada: " + fechaLinda + "\n" +
        "5⃣ Escaleras o ascensor: origen " + (r.acceso_origen || "-") + ", destino " + (r.acceso_destino || "-");
      if (r.extras) texto += "\nExtras: " + r.extras;
      if (r.descuento) texto += "\n🎁 Descuento: " + r.descuento;

      var botonWa = document.querySelector("[data-wa-resumen]");
      if (botonWa) {
        botonWa.href = "https://wa.me/" + WHATSAPP + "?text=" + encodeURIComponent(texto);
        botonWa.addEventListener("click", function () { evento("whatsapp", { ubicacion: "gracias", pagina: location.pathname }, nuevoId()); });
      }
    }
  }

  // ---------- Aviso de salida: "Psstttt, ¡no te vayas!" ----------
  // Aparece una vez por día cuando la persona está por irse:
  // · computadora: el mouse sale por arriba, hacia las pestañas o la barra de direcciones;
  // · celular: vuelve a la pestaña después de irse, o sube rápido después de haber bajado.
  // No aparece en gracias.html, ni si ya mandó el formulario o ya tocó WhatsApp en esta visita.
  (function () {
    if (cajaResumen || !window.HTMLDialogElement || descuentoActivo()) return;
    var desde = Date.now();
    var ultimoClic = 0;
    var mostrado = false;

    function puedeMostrarse() {
      return !mostrado && Date.now() - desde > 5000 && !leer(CLAVE_RESUMEN, sessionStorage) && !leer("mec_whatsapp", sessionStorage);
    }
    function escribiendo() {
      return !!(document.activeElement && document.activeElement.closest("[data-form-presupuesto]"));
    }

    function mostrar(motivo) {
      if (!puedeMostrarse()) return;
      mostrado = true;
      guardar(CLAVE_AVISO, { dia: hoyISO() });

      var destino = document.getElementById("presupuesto") ? "#presupuesto" : "/contacto#presupuesto";
      var mensaje = "Visité la web de Mudanzas Estrés Cero y quiero contratar mi mudanza hoy (" + diaCorto() + ") con el " + DESCUENTO_SALIDA + " de descuento extra.";
      var d = document.createElement("dialog");
      d.className = "aviso-salida";
      d.setAttribute("aria-labelledby", "aviso-salida-titulo");
      d.innerHTML =
        '<button class="aviso-salida-cerrar" type="button" aria-label="Cerrar" data-cerrar>×</button>' +
        '<p class="aviso-salida-psst">Psstttt…</p>' +
        '<h2 class="titulo" id="aviso-salida-titulo" tabindex="-1" autofocus>¡No te <em>vayas</em>!</h2>' +
        '<p class="aviso-salida-oferta"><strong>' + DESCUENTO_SALIDA + '</strong><span>de descuento extra si contratás tu mudanza hoy</span></p>' +
        '<div class="aviso-salida-acciones">' +
        '<a class="boton boton-amarillo" href="' + destino + '" data-ir>Quiero mi descuento</a>' +
        '<a class="boton boton-whatsapp" href="https://wa.me/' + WHATSAPP + "?text=" + encodeURIComponent(mensaje) + '" target="_blank" rel="noopener" data-wa>Contratar por WhatsApp</a>' +
        '<button class="aviso-salida-no" type="button" data-cerrar>No, gracias</button>' +
        "</div>" +
        '<p class="aviso-salida-vence">Válido solo hoy, ' + diaCorto() + ".</p>";
      document.body.appendChild(d);

      d.addEventListener("click", function (e) {
        if (e.target === d || e.target.closest("[data-cerrar]")) { d.close(); return; }
        if (e.target.closest("[data-wa]")) { d.close(); return; }
        if (e.target.closest("[data-ir]")) {
          evento("aviso_salida_clic", { pagina: location.pathname });
          d.close();
          var nombre = document.querySelector('#presupuesto [name="nombre"]');
          if (nombre) nombre.focus({ preventScroll: true });
        }
      });
      d.addEventListener("close", function () { setTimeout(function () { d.remove(); }, 0); });
      d.showModal();
      mostrarDescuentoEnFormularios();
      evento("aviso_salida", { motivo: motivo, pagina: location.pathname });
    }

    document.addEventListener("mouseout", function (e) {
      if (!e.relatedTarget && e.clientY <= 0) mostrar("mouse");
    });

    if (!window.matchMedia("(hover: none)").matches) return;

    document.addEventListener("visibilitychange", function () {
      if (document.visibilityState === "visible") mostrar("vuelta");
    });
    // Los enlaces del menú también suben la página: después de un toque no se cuenta
    document.addEventListener("click", function () { ultimoClic = Date.now(); }, true);
    var maximo = 0, muestras = [];
    window.addEventListener("scroll", function () {
      var y = window.scrollY, t = Date.now();
      maximo = Math.max(maximo, y);
      muestras.push({ y: y, t: t });
      while (muestras.length && t - muestras[0].t > 400) muestras.shift();
      var subio = muestras[0].y - y;
      if (maximo > window.innerHeight * 1.5 && subio > window.innerHeight * 0.8 && t - ultimoClic > 1500 && !escribiendo()) mostrar("scroll");
    }, { passive: true });
  })();

  // ---------- Videos: se reproducen solos (sin sonido) cuando están a la vista ----------
  var videos = document.querySelectorAll("video[data-auto]");
  if (videos.length && "IntersectionObserver" in window) {
    var reducir = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var obsVideo = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        var v = en.target;
        if (en.isIntersecting) { if (!reducir && v.paused && !v.dataset.pausado) { var p = v.play(); if (p && p.catch) p.catch(function () {}); } }
        else if (!v.paused) { v.pause(); }
      });
    }, { threshold: 0.5 });
    videos.forEach(function (v) {
      v.addEventListener("pause", function () { if (!v.ended && document.visibilityState === "visible" && v.dataset.visto) v.dataset.pausado = "1"; });
      v.addEventListener("play", function () { v.dataset.visto = "1"; delete v.dataset.pausado; });
      obsVideo.observe(v);
    });
  }

  // ---------- Mini carrusel de placas ----------
  document.querySelectorAll("[data-carrusel]").forEach(function (c) {
    var pista = c.querySelector("[data-pista]");
    var puntos = c.querySelectorAll("[data-puntos] button");
    function marcar() {
      var i = Math.round(pista.scrollLeft / pista.clientWidth);
      puntos.forEach(function (b, k) { b.classList.toggle("activo", k === i); });
    }
    puntos.forEach(function (b, k) {
      b.addEventListener("click", function () { pista.scrollTo({ left: k * pista.clientWidth, behavior: "smooth" }); });
    });
    pista.addEventListener("scroll", function () { window.requestAnimationFrame(marcar); }, { passive: true });
    marcar();
  });

  // ---------- Botón de reseña en Google ----------
  var btnResena = document.querySelector("[data-resena-google]");
  if (btnResena) btnResena.addEventListener("click", function () { window.dataLayer = window.dataLayer || []; window.dataLayer.push({ event: "mec_resena_google", ubicacion: "inicio" }); });

  // ---------- Testimonios (se cargan desde assets/data/testimonios.json) ----------
  var seccionTest = document.getElementById("testimonios");
  var pistaTest = document.querySelector("[data-testimonios]");
  if (seccionTest && pistaTest && window.fetch) {
    fetch("/assets/data/testimonios.json", { cache: "no-cache" })
      .then(function (r) { return r.ok ? r.json() : []; })
      .then(function (lista) {
        if (!Array.isArray(lista)) return;
        lista = lista.filter(function (t) { return t && t.nombre && t.texto; });
        if (!lista.length) return;
        lista.forEach(function (t) {
          var li = document.createElement("li"); li.className = "testimonio";
          var cab = document.createElement("div"); cab.className = "testimonio-cabeza";
          var n = document.createElement("strong"); n.textContent = String(t.nombre);
          var e = document.createElement("span"); e.className = "estrellas";
          var k = Math.max(1, Math.min(5, parseInt(t.estrellas, 10) || 5));
          e.textContent = "\u2605\u2605\u2605\u2605\u2605".slice(0, k); e.setAttribute("aria-label", k + " de 5 estrellas");
          cab.appendChild(n); cab.appendChild(e); li.appendChild(cab);
          if (t.zona) { var z = document.createElement("span"); z.className = "zona"; z.textContent = String(t.zona); li.appendChild(z); }
          var p = document.createElement("p"); p.textContent = String(t.texto); li.appendChild(p);
          pistaTest.appendChild(li);
        });
        var cajaRes = seccionTest.querySelector("[data-resenas]"); if (cajaRes) cajaRes.hidden = false;
        var paso = function () { var c = pistaTest.querySelector(".testimonio"); return c ? c.offsetWidth + 20 : 300; };
        var ant = seccionTest.querySelector("[data-ant]"), sig = seccionTest.querySelector("[data-sig]");
        if (ant) ant.addEventListener("click", function () { pistaTest.scrollBy({ left: -paso(), behavior: "smooth" }); });
        if (sig) sig.addEventListener("click", function () { pistaTest.scrollBy({ left: paso(), behavior: "smooth" }); });
      })
      .catch(function () { /* sin testimonios */ });
  }

})();
