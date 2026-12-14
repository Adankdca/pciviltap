/**
 * Bitácora de emergencias (panel):
 *  - Tipo de fenómeno → clasificación (lista dependiente).
 *  - Editor de texto enriquecido (Quill) para la descripción.
 *  - Mapa (Leaflet + OpenStreetMap): elegir la coordenada con un clic, ver el punto del evento y el mapa del tablero.
 *  - "Usar mi ubicación actual" (GPS) y botones "Agregar …" que muestran la parte del registro que se necesita.
 */
document.addEventListener('DOMContentLoaded', function () {
    var CENTRO = [14.9056, -92.2634];   // Tapachula
    var tiles = function (mapa) {
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; colaboradores de OpenStreetMap'
        }).addTo(mapa);
    };

    // --- Tipo → clasificación ---
    var tipo = document.getElementById('pc_bit_tipo'), clas = document.getElementById('pc_bit_clas');
    if (tipo && clas) {
        var opciones = JSON.parse(clas.dataset.opciones || '{}');
        var llenar = function (conservar) {
            var actual = conservar ? clas.dataset.actual : '';
            clas.innerHTML = '';
            var lista = opciones[tipo.value] || [];
            var primera = document.createElement('option');
            primera.value = '';
            primera.textContent = tipo.value ? '— Elige la clasificación —' : '— Primero elige el tipo —';
            clas.appendChild(primera);
            lista.forEach(function (c) {
                var o = document.createElement('option');
                o.value = c[0];
                o.textContent = c[1];
                if (String(c[0]) === String(actual)) o.selected = true;
                clas.appendChild(o);
            });
        };
        tipo.addEventListener('change', function () { llenar(false); });
        llenar(true);
    }

    // --- Quill ---
    var editorEl = document.getElementById('pc_editor'), form = document.getElementById('pc_form_bitacora');
    if (editorEl && window.Quill && form) {
        var editor = new Quill(editorEl, {
            theme: 'snow', placeholder: 'Qué pasó, qué se hizo, recursos empleados, observaciones…',
            modules: { toolbar: [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['clean']] }
        });
        form.addEventListener('submit', function () {
            document.getElementById('pc_descripcion').value = editor.getText().trim() === '' ? '' : editor.root.innerHTML;
            var b = document.getElementById('pc_guardar');
            b.disabled = true;
            b.innerHTML = 'Guardando…';
        });
    }

    // --- Mapa del formulario (elegir coordenada) o del detalle (solo ver) ---
    var mapaEl = document.getElementById('pc_bit_mapa');
    if (mapaEl && window.L) {
        var lat = document.getElementById('pc_lat'), lng = document.getElementById('pc_lng');
        var editable = !!mapaEl.dataset.editable;
        var ini = editable ? [parseFloat(lat.value), parseFloat(lng.value)] : [parseFloat(mapaEl.dataset.lat), parseFloat(mapaEl.dataset.lng)];
        var tienePunto = !isNaN(ini[0]) && !isNaN(ini[1]);
        var mapa = L.map(mapaEl, { scrollWheelZoom: false }).setView(tienePunto ? ini : CENTRO, tienePunto ? 16 : 13);
        tiles(mapa);
        var marca = tienePunto ? L.marker(ini, { draggable: editable }).addTo(mapa) : null;
        if (editable) {
            var poner = function (p, centrar) {
                lat.value = p.lat.toFixed(7);
                lng.value = p.lng.toFixed(7);
                if (!marca) {
                    marca = L.marker(p, { draggable: true }).addTo(mapa);
                    marca.on('dragend', function () { poner(marca.getLatLng(), false); });
                } else {
                    marca.setLatLng(p);
                }
                if (centrar) mapa.setView(p, Math.max(mapa.getZoom(), 16));
            };
            if (marca) marca.on('dragend', function () { poner(marca.getLatLng(), false); });
            mapa.on('click', function (e) { poner(e.latlng, false); });
            [lat, lng].forEach(function (i) {
                i.addEventListener('change', function () {
                    var a = parseFloat(lat.value), b = parseFloat(lng.value);
                    if (!isNaN(a) && !isNaN(b)) poner(L.latLng(a, b), true);
                });
            });
            document.getElementById('pc_gps_quitar').addEventListener('click', function () {
                lat.value = ''; lng.value = '';
                if (marca) { mapa.removeLayer(marca); marca = null; }
            });
            var gps = document.getElementById('pc_gps'), msg = document.getElementById('pc_gps_msg');
            gps.addEventListener('click', function () {
                if (!navigator.geolocation) { msg.textContent = 'Este navegador no permite obtener la ubicación.'; return; }
                msg.textContent = 'Obteniendo ubicación…';
                navigator.geolocation.getCurrentPosition(function (p) {
                    poner(L.latLng(p.coords.latitude, p.coords.longitude), true);
                    msg.textContent = 'Ubicación obtenida (precisión aprox. ' + Math.round(p.coords.accuracy) + ' m).';
                }, function () {
                    msg.textContent = 'No se pudo obtener la ubicación. Revisa el permiso del navegador o marca el punto en el mapa.';
                }, { enableHighAccuracy: true, timeout: 15000 });
            });
        }
    }

    // --- Mapa del tablero ---
    var tablero = document.getElementById('pc_bit_mapa_tablero');
    if (tablero && window.L) {
        var puntos = JSON.parse(tablero.dataset.puntos || '[]');
        var m = L.map(tablero, { scrollWheelZoom: false }).setView(CENTRO, 12);
        tiles(m);
        var grupo = [];
        puntos.forEach(function (p) {
            var c = L.circleMarker([p[0], p[1]], { radius: 7, color: '#fff', weight: 2, fillColor: '#8b1a22', fillOpacity: .85 }).addTo(m);
            var a = document.createElement('a');
            a.href = p[4];
            a.textContent = p[2];
            var cont = document.createElement('div');
            cont.appendChild(a);
            var s = document.createElement('small');
            s.textContent = p[3];
            cont.appendChild(document.createElement('br'));
            cont.appendChild(s);
            c.bindPopup(cont);
            grupo.push([p[0], p[1]]);
        });
        if (grupo.length) m.fitBounds(grupo, { padding: [30, 30], maxZoom: 15, animate: false });
    }

    // --- "Agregar …": muestra la parte y lleva a ella ---
    document.querySelectorAll('.pc-bit-mostrar').forEach(function (b) {
        b.addEventListener('click', function () {
            var parte = document.getElementById(b.dataset.parte);
            parte.hidden = false;
            // La tarjeta pasa de "Pendiente" a "En captura" y su pie lleva a la sección
            var card = b.closest('.pc-bit-pcard');
            if (card) {
                card.classList.add('is-captura');
                card.querySelector('.pc-bit-pcard__pie').innerHTML =
                    '<span class="pc-bit-estado pc-bit-estado--captura">En captura</span>' +
                    '<a href="#' + b.dataset.parte + '" class="pc-color small">Ir <i class="la la-angle-down"></i></a>';
            } else {
                b.remove();
            }
            parte.scrollIntoView({ behavior: 'smooth', block: 'start' });
            var primero = parte.querySelector('input:not([type=hidden]), select');
            if (primero) setTimeout(function () { primero.focus(); }, 400);
        });
    });
    // Si se vuelve a una parte (#lesionado tras guardar), que esté visible
    if (location.hash) {
        var dest = document.getElementById(location.hash.slice(1));
        if (dest && dest.classList.contains('pc-bit-parte') && dest.hidden) {
            var boton = document.querySelector('.pc-bit-mostrar[data-parte="' + dest.id + '"]');
            if (boton) boton.click(); else dest.hidden = false;
        }
    }
});
