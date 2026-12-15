/* Mudanzas Estrés Cero · interacciones del sitio */
(function () {
  "use strict";

  var WHATSAPP = "5491133170903";
  var CLAVE_RESUMEN = "mec_presupuesto";

  // Menú móvil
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
  document.querySelectorAll("[data-anio]").forEach(function (el) {
    el.textContent = new Date().getFullYear();
  });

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

  // Formulario de presupuesto
  function hoyISO() {
    var d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 10);
  }

  var params = new URLSearchParams(window.location.search);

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

    form.addEventListener("submit", function (e) {
      if (!form.checkValidity()) {
        e.preventDefault();
        if (alerta) {
          alerta.textContent = "Revisá los campos marcados: falta completar algún dato.";
          alerta.classList.add("visible");
        }
        var primero = form.querySelector(":invalid");
        if (primero) primero.focus();
        form.querySelectorAll("input, textarea, select").forEach(function (c) { c.classList.add("tocado"); });
        return;
      }

      // Guarda un resumen para armar el mensaje de WhatsApp en la página de gracias
      var datos = new FormData(form);
      var resumen = {
        nombre: datos.get("nombre") || "",
        origen: datos.get("origen") || "",
        destino: datos.get("destino") || "",
        carga: datos.get("carga") || "",
        fecha: datos.get("fecha") || "",
        acceso_origen: datos.get("acceso_origen") || "",
        acceso_destino: datos.get("acceso_destino") || "",
        extras: datos.get("extras") || ""
      };
      try { sessionStorage.setItem(CLAVE_RESUMEN, JSON.stringify(resumen)); } catch (err) { /* sin almacenamiento */ }

      var boton = form.querySelector("button[type=submit]");
      if (boton) { boton.disabled = true; boton.textContent = "Enviando…"; }
    });
  });

  // Página de gracias: resumen y mensaje de WhatsApp con los datos
  var cajaResumen = document.querySelector("[data-resumen]");
  if (cajaResumen) {
    var r = null;
    try { r = JSON.parse(sessionStorage.getItem(CLAVE_RESUMEN) || "null"); } catch (err) { r = null; }
    if (r && r.origen) {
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
      if (botonWa) botonWa.href = "https://wa.me/" + WHATSAPP + "?text=" + encodeURIComponent(texto);
    }
  }
})();
