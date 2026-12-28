/**
 * DAT · Inventario tecnológico
 *  - "Historial": abre la ventana y carga la línea de tiempo (dat/historial).
 *  - "Dar de baja / Reactivar / Cambiar estatus": abre la ventana del movimiento con el estatus sugerido.
 *  - Resguardo: muestra sitio, sitio nuevo o unidad según el tipo de asignación.
 *  - Mapas (Leaflet + OpenStreetMap), como en Eventos: ver la ubicación del equipo y elegir las coordenadas
 *    del sitio con un clic, arrastrando el punto o con "Usar mi ubicación actual"; "Quitar punto" las borra.
 *  - "Editar datos" abre el formulario para corregir el resguardo vigente.
 */
(function ($) {
    $(document).on('click', '.pc-dat-historial', function () {
        var $m = $('#datHistorial');
        $m.find('.pc-dat-modal-titulo').text($(this).data('titulo'));
        $m.find('.pc-dat-historial-cuerpo').html('<p class="text-muted">Cargando…</p>');
        $m.modal('show');
        $.get($m.data('url'), { id: $(this).data('id') })
            .done(function (html) { $m.find('.pc-dat-historial-cuerpo').html(html); })
            .fail(function () { $m.find('.pc-dat-historial-cuerpo').html('<p class="text-danger">No se pudo cargar el historial.</p>'); });
    });

    $(document).on('click', '.pc-dat-estatus', function () {
        var $m = $('#datEstatus'), accion = $(this).data('accion'), actual = $(this).data('actual') || '';
        var $sel = $m.find('select[name=estatus]');
        $m.find('input[name=id]').val($(this).data('id'));
        $m.find('.pc-dat-modal-titulo').text($(this).data('titulo'));
        $m.find('textarea[name=motivo]').val('');
        $sel.find('option').prop('disabled', false).show();
        if (accion === 'baja') {
            $m.find('.pc-dat-estatus-accion').text('Dar de baja');
            $sel.val('baja_definitiva');
        } else if (accion === 'reactivar') {
            $m.find('.pc-dat-estatus-accion').text('Reactivar');
            $sel.find('option[value=baja_definitiva]').prop('disabled', true).hide();
            $sel.val($sel.data('reactivar') || 'en_stock');
        } else {
            $m.find('.pc-dat-estatus-accion').text('Cambiar estatus');
            $sel.find('option[value="' + actual + '"]').prop('disabled', true).hide();
            $sel.val($sel.find('option:not(:disabled)').first().val());
        }
        $sel.trigger('change');
        $m.modal('show');
    });

    $(document).on('change', '#datEstatus select[name=estatus]', function () {
        $('#datEstatus .pc-dat-aviso-baja').prop('hidden', this.value !== 'baja_definitiva');
    });

    function resguardo() {
        var $f = $('.pc-dat-resguardo');
        if (!$f.length) return;
        var tipo = $f.find('select[name=tipo_asignacion]').val(), sitio = $f.find('select[name=sitio_id]').val();
        var conSitio = tipo === 'sitio_fijo' || tipo === 'bodega';
        // Unidad móvil y portador: el sitio es opcional (base de operación, para ubicarlo en el mapa)
        $f.find('.pc-dat-lbl-sitio').text(conSitio ? 'Sitio *' : 'Base de operación (opcional)');
        $f.find('.pc-dat-si-unidad').toggle(tipo === 'unidad_movil');
        $f.find('.pc-dat-sitio-nuevo').toggle(sitio === 'nuevo');
        $f.find('.pc-dat-req').toggle(tipo !== 'bodega');
    }
    $(document).on('change', '.pc-dat-resguardo select', function () { resguardo(); refrescarMapas(); });

    // ---------------- Mapas ----------------
    var CENTRO = [14.9056, -92.2634];   // Tapachula
    var mapas = [];
    function tiles(m) {
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; colaboradores de OpenStreetMap' }).addTo(m);
    }
    function refrescarMapas() {
        setTimeout(function () { mapas.forEach(function (m) { m.invalidateSize(); }); }, 60);
    }

    function mapaVer(el) {
        var p = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
        var m = L.map(el, { scrollWheelZoom: false }).setView(p, 16);
        tiles(m);
        L.marker(p).addTo(m).bindPopup(el.dataset.titulo || '');
        mapas.push(m);
    }

    function selector(caja) {
        var el = caja.querySelector('.pc-dat-mapa'), lat = caja.querySelector('.pc-dat-lat'), lng = caja.querySelector('.pc-dat-lng');
        var alt = caja.querySelector('input[name=altitud]'), msg = caja.querySelector('.pc-dat-gps-msg');
        var ini = [parseFloat(lat.value), parseFloat(lng.value)], hay = !isNaN(ini[0]) && !isNaN(ini[1]);
        var m = L.map(el, { scrollWheelZoom: false }).setView(hay ? ini : CENTRO, hay ? 16 : 13);
        tiles(m);
        mapas.push(m);
        var marca = null;
        function poner(p, centrar) {
            lat.value = p.lat.toFixed(7);
            lng.value = p.lng.toFixed(7);
            if (!marca) {
                marca = L.marker(p, { draggable: true }).addTo(m);
                marca.on('dragend', function () { poner(marca.getLatLng(), false); });
            } else {
                marca.setLatLng(p);
            }
            if (centrar) m.setView(p, Math.max(m.getZoom(), 16));
        }
        if (hay) poner(L.latLng(ini[0], ini[1]), false);
        m.on('click', function (e) { poner(e.latlng, false); });
        [lat, lng].forEach(function (i) {
            i.addEventListener('change', function () {
                var a = parseFloat(lat.value), b = parseFloat(lng.value);
                if (!isNaN(a) && !isNaN(b)) poner(L.latLng(a, b), true);
            });
        });
        caja.querySelector('.pc-dat-quitar').addEventListener('click', function () {
            lat.value = ''; lng.value = '';
            if (marca) { m.removeLayer(marca); marca = null; }
            msg.textContent = '';
        });
        caja.querySelector('.pc-dat-gps').addEventListener('click', function () {
            if (!navigator.geolocation) { msg.textContent = 'Este navegador no permite obtener la ubicación.'; return; }
            msg.textContent = 'Obteniendo ubicación…';
            navigator.geolocation.getCurrentPosition(function (p) {
                poner(L.latLng(p.coords.latitude, p.coords.longitude), true);
                if (p.coords.altitude !== null && alt && alt.value === '') alt.value = p.coords.altitude.toFixed(1);
                msg.textContent = 'Ubicación obtenida (precisión aprox. ' + Math.round(p.coords.accuracy) + ' m).';
            }, function () {
                msg.textContent = 'No se pudo obtener la ubicación. Revisa el permiso del navegador o marca el punto en el mapa.';
            }, { enableHighAccuracy: true, timeout: 15000 });
        });
    }


    // ---------------- Servicio VHF: formulario dinámico ----------------
    // modo = inspeccion | mantenimiento | programar → muestra solo los campos de ese modo
    function modoServicio() {
        var $f = $('.pc-dat-mtto-vhf');
        if (!$f.length) return;
        var modo = $f.find('input[name=modo]:checked').val() || 'inspeccion';
        $f.find('.pc-dat-m').each(function () { $(this).toggle(this.classList.contains('pc-dat-m--' + modo)); });
        $f.find('.pc-dat-modo').each(function () { $(this).toggleClass('is-activo', $(this).find('input').is(':checked')); });
        $f.find('.pc-dat-lbl-desc').text(modo === 'programar' ? 'Trabajo a realizar *' : (modo === 'inspeccion' ? 'Hallazgos de la inspección' : 'Descripción de la falla o trabajo realizado *'));
        $f.find('.pc-dat-req-tec').toggle(modo !== 'programar');
        $f.find('.pc-dat-btn-guardar').text(modo === 'programar' ? 'Programar servicio' : (modo === 'inspeccion' ? 'Guardar inspección' : 'Guardar mantenimiento'));
        // "programar" no aplica para registrar un servicio que ya estaba programado
        var realizando = !!$f.find('input[name=mtto_id]').val();
        $f.find('input[name=modo][value=programar]').closest('.pc-dat-modo').toggle(!realizando);
    }
    $(document).on('change', '.pc-dat-mtto-vhf input[name=modo]', modoServicio);

    // "Nueva inspección o mantenimiento": formulario limpio (no ligado a un programado)
    $(document).on('click', '.pc-dat-nuevo-mtto', function () {
        var $f = $('.pc-dat-mtto-vhf');
        if (!$f.length) return;
        $f.find('input[name=mtto_id]').val('');
        $f.find('.pc-dat-realiza-aviso').prop('hidden', true);
        modoServicio();
    });

    // "Registrar realizado" de un servicio programado: abre el formulario ligado a ese servicio
    $(document).on('click', '.pc-dat-realizar', function () {
        var $f = $('.pc-dat-mtto-vhf'), b = $(this).data();
        $f.find('input[name=mtto_id]').val(b.id);
        $f.find('input[name=modo][value=mantenimiento]').prop('checked', true);
        $f.find('select[name=tipo]').val(b.tipo);
        if (b.tecnico) $f.find('input[name=tecnico]').val(b.tecnico);
        $f.find('textarea[name=descripcion]').val(b.desc);
        $f.find('.pc-dat-realiza-aviso').prop('hidden', false);
        modoServicio();
        var d = document.getElementById('form-mantenimiento');
        document.querySelectorAll('details.pc-dat-form[open]').forEach(function (o) { if (o !== d) o.open = false; });
        d.open = true;
        d.scrollIntoView({ block: 'start', behavior: 'smooth' });
    });

    // ---------------- Mapa general (PCIVILTAP / VHF) ----------------
    // Pines de color (dictamen o estatus), filtros rápidos por zona, tipo y dictamen/estatus, tarjeta emergente al dar clic.
    function mapaGeneral(el) {
        var puntos = JSON.parse(el.dataset.puntos || '[]');
        var m = L.map(el).setView(CENTRO, 12);
        tiles(m);
        mapas.push(m);
        var capa = L.featureGroup().addTo(m);
        var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        function pintar(ajustar) {
            var f = {};
            document.querySelectorAll('.pc-dat-mapa-filtros [data-filtro]').forEach(function (s) { f[s.dataset.filtro] = s.value; });
            document.querySelectorAll('.pc-dat-mapa-filtros [data-filtro-radio]:checked').forEach(function (s) { f[s.dataset.filtroRadio] = s.value; });
            document.querySelectorAll('.pc-dat-capa').forEach(function (l) { l.classList.toggle('is-activo', l.querySelector('input').checked); });
            capa.clearLayers();
            var n = 0;
            puntos.forEach(function (p) {
                if ((f.zona && p.zona !== f.zona) || (f.tipo && p.tipo !== f.tipo) || (f.clase && p.clase !== f.clase) || (f.sec && p.sec !== f.sec)) return;
                n++;
                // Con ícono (mapa de Eventos): pin con el ícono del tipo de equipo; si no, punto de color.
                // Ambos llevan una onda que parpadea alrededor (desfasada para que no pulsen todos a la vez).
                var onda = 'style="--c:' + p.color + ';--d:' + (Math.random() * 2).toFixed(2) + 's"';
                var marca = p.icono
                    ? L.marker([p.lat, p.lng], { icon: L.divIcon({ className: 'pc-dat-pin-wrap', iconSize: [34, 34], iconAnchor: [17, 17], popupAnchor: [0, -16],
                        html: '<span class="pc-dat-pulso pc-dat-pulso--' + p.sec + '" ' + onda + '><span class="pc-dat-pin pc-dat-pin--' + p.sec + '" style="background:' + p.color + '"><i class="la ' + p.icono + '"></i></span></span>' }) })
                    : L.marker([p.lat, p.lng], { icon: L.divIcon({ className: 'pc-dat-pin-wrap', iconSize: [20, 20], iconAnchor: [10, 10], popupAnchor: [0, -10],
                        html: '<span class="pc-dat-pulso" ' + onda + '><span class="pc-dat-punto" style="background:' + p.color + '"></span></span>' }) });
                marca
                    .bindPopup('<div class="pc-dat-pop"><b>' + esc(p.inv) + '</b><span>' + esc(p.tipoTxt) + (p.modelo ? ' · ' + esc(p.modelo) : '') + '</span>'
                        + '<dl><dt>Sitio</dt><dd>' + esc(p.sitio) + '</dd><dt>Asignación</dt><dd>' + esc(p.asignacion) + '</dd>'
                        + '<dt>Portador</dt><dd>' + (esc(p.portador) || '—') + '</dd><dt>Última inspección</dt><dd>' + esc(p.ultima) + '</dd></dl>'
                        + '<i style="background:' + p.color + '"></i> ' + esc(p.estado)
                        + '<a href="' + esc(p.url) + '">Abrir expediente</a></div>')
                    .addTo(capa);
            });
            document.querySelectorAll('.pc-dat-mapa-n').forEach(function (b) { b.textContent = n; });
            if (ajustar && n) m.fitBounds(capa.getBounds(), { padding: [40, 40], maxZoom: 15 });
        }
        document.querySelectorAll('.pc-dat-mapa-filtros [data-filtro], .pc-dat-mapa-filtros [data-filtro-radio]').forEach(function (s) { s.addEventListener('change', function () { pintar(true); }); });
        pintar(true);
    }


    // ---------------- Expediente: secciones como pestañas ----------------
    // Las tarjetas (Resguardo actual, Resguardantes anteriores, Mantenimiento) muestran solo su sección.
    function mostrarTab(id, desplazar) {
        var sec = document.getElementById(id);
        if (!sec || !sec.classList.contains('pc-dat-tabsec')) return;
        document.querySelectorAll('.pc-dat-tabsec').forEach(function (s) { s.classList.toggle('is-visible', s === sec); });
        document.querySelectorAll('.pc-dat-tab').forEach(function (a) { a.classList.toggle('is-tab-activa', a.dataset.tab === id); });
        if (history.replaceState) history.replaceState(null, '', '#' + id);
        refrescarMapas();
        if (desplazar) sec.scrollIntoView({ block: 'start', behavior: 'smooth' });
    }
    window.addEventListener('hashchange', function () {
        var h = location.hash.replace('#', '');
        if (/^sec-(resguardo|anteriores|mantenimiento)$/.test(h)) mostrarTab(h, true);
    });
    $(document).on('click', '.pc-dat-tab', function (e) {
        e.preventDefault();
        mostrarTab(this.dataset.tab, true);
    });

    // "Editar datos" abre / "Cancelar" cierra el formulario de corrección
    $(document).on('click', '.pc-dat-abrir', function () {
        var d = document.querySelector($(this).data('abrir'));
        var sec = d.closest('.pc-dat-tabsec');
        if (sec && !sec.classList.contains('is-visible')) mostrarTab(sec.id, false);
        document.querySelectorAll('details.pc-dat-form[open]').forEach(function (o) { if (o !== d) o.open = false; });
        d.open = true;
        d.scrollIntoView({ block: 'start', behavior: 'smooth' });
        refrescarMapas();
    });
    $(document).on('click', '.pc-dat-cerrar', function () { $(this).closest('details').prop('open', false); });
    document.addEventListener('toggle', refrescarMapas, true);
    $(document).on('shown.bs.tab', refrescarMapas);

    $(function () {
        // Pestañas del expediente: la sección del formulario con errores, o la del #ancla, o Resguardo actual
        var partes = document.querySelector('.pc-dat-partes');
        if (partes) {
            document.documentElement.classList.add('pc-dat-tabs-on');
            var h = location.hash.replace('#', ''), ini = partes.dataset.tabInicial;
            if (!partes.dataset.forzar && /^sec-(resguardo|anteriores|mantenimiento)$/.test(h)) ini = h;
            if (!partes.dataset.forzar && h === 'form-mantenimiento') ini = 'sec-mantenimiento';
            if (!partes.dataset.forzar && (h === 'form-resguardo' || h === 'form-corregir')) ini = 'sec-resguardo';
            if (!partes.dataset.forzar && /^mtto-\d+$/.test(h)) ini = 'sec-mantenimiento';      // servicio recién corregido
            mostrarTab(ini, false);
            var servicio = /^mtto-\d+$/.test(h) && document.getElementById(h);
            if (servicio) { servicio.classList.add('is-resaltado'); setTimeout(function () { servicio.scrollIntoView({ block: 'center' }); }, 50); }
        }
        if (window.L) {
            document.querySelectorAll('.pc-dat-mapa--ver').forEach(mapaVer);
            document.querySelectorAll('.pc-dat-picker').forEach(selector);
            var mg = document.getElementById('pc-dat-mapa-general');
            if (mg) mapaGeneral(mg);
        }
        modoServicio();
        resguardo();
        if (window.GLightbox) GLightbox({ selector: '.glightbox' });
        // Al volver con errores, desplaza al formulario abierto
        var abierto = document.querySelector('details.pc-mtto-nuevo[open], details.pc-dat-corr[open]');
        if (abierto) abierto.scrollIntoView({ block: 'start' });
    });
})(jQuery);
