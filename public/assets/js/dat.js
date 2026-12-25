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
            $sel.val('en_stock');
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
        $f.find('.pc-dat-si-sitio').toggle(conSitio);
        $f.find('.pc-dat-si-unidad').toggle(tipo === 'unidad_movil');
        $f.find('.pc-dat-sitio-nuevo').toggle(conSitio && sitio === 'nuevo');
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

    // "Editar datos" abre / "Cancelar" cierra el formulario de corrección
    $(document).on('click', '.pc-dat-abrir', function () {
        var d = document.querySelector($(this).data('abrir'));
        document.querySelectorAll('details.pc-dat-form[open]').forEach(function (o) { if (o !== d) o.open = false; });
        d.open = true;
        d.scrollIntoView({ block: 'start', behavior: 'smooth' });
        refrescarMapas();
    });
    $(document).on('click', '.pc-dat-cerrar', function () { $(this).closest('details').prop('open', false); });
    document.addEventListener('toggle', refrescarMapas, true);
    $(document).on('shown.bs.tab', refrescarMapas);

    $(function () {
        if (window.L) {
            document.querySelectorAll('.pc-dat-mapa--ver').forEach(mapaVer);
            document.querySelectorAll('.pc-dat-picker').forEach(selector);
        }
        resguardo();
        if (window.GLightbox) GLightbox({ selector: '.glightbox' });
        // Al volver con errores, desplaza al formulario abierto
        var abierto = document.querySelector('details.pc-mtto-nuevo[open]');
        if (abierto) abierto.scrollIntoView({ block: 'start' });
    });
})(jQuery);
