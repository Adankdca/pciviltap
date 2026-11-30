/**
 * Módulo de eventos (panel):
 *  - Editor de texto enriquecido (Quill) → al enviar copia el HTML al campo oculto "descripcion".
 *  - Botón "Usar mi ubicación actual" (GPS del celular o la computadora).
 *  - Muestra cuántos archivos se eligieron y su peso.
 *  - Confirmación en dos pasos para quitar archivos o eliminar (sin ventanas emergentes).
 *  - Visor de fotos (GLightbox) en el detalle.
 */
document.addEventListener('DOMContentLoaded', function () {

    // --- Editor de texto enriquecido ---
    var editorEl = document.getElementById('pc_editor');
    if (editorEl && window.Quill) {
        var editor = new Quill(editorEl, {
            theme: 'snow',
            placeholder: 'Describe el evento: participantes, temas, acuerdos, observaciones…',
            modules: { toolbar: [[{ header: [3, 4, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link'], ['clean']] }
        });
        document.getElementById('pc_form_evento').addEventListener('submit', function () {
            var vacio = editor.getText().trim() === '';
            document.getElementById('pc_descripcion').value = vacio ? '' : editor.root.innerHTML;
            var b = document.getElementById('pc_guardar');
            b.disabled = true;
            b.innerHTML = '<i class="la la-spinner"></i> Guardando…';
        });
    }

    // --- GPS ---
    var gps = document.getElementById('pc_gps');
    if (gps) {
        gps.addEventListener('click', function () {
            var msg = document.getElementById('pc_gps_msg');
            if (!navigator.geolocation) { msg.textContent = 'Este navegador no permite obtener la ubicación.'; return; }
            msg.textContent = 'Obteniendo ubicación…';
            navigator.geolocation.getCurrentPosition(function (p) {
                document.getElementById('pc_lat').value = p.coords.latitude.toFixed(7);
                document.getElementById('pc_lng').value = p.coords.longitude.toFixed(7);
                msg.textContent = 'Ubicación obtenida (precisión aprox. ' + Math.round(p.coords.accuracy) + ' m).';
            }, function () {
                msg.textContent = 'No se pudo obtener la ubicación. Revisa el permiso del navegador (requiere HTTPS en internet).';
            }, { enableHighAccuracy: true, timeout: 15000 });
        });
    }

    // --- Archivos elegidos ---
    var input = document.getElementById('pc_archivos');
    if (input) {
        var etiqueta = input.closest('label').querySelector('.pc-archivo-nombre');
        var original = etiqueta.textContent;
        input.addEventListener('change', function () {
            var lista = Array.prototype.slice.call(this.files);
            var total = lista.reduce(function (s, f) { return s + f.size; }, 0) / 1048576;
            etiqueta.textContent = lista.length ? lista.length + ' archivo(s) seleccionados (' + total.toFixed(2) + ' MB)' : original;
            if (lista.length > 10) { this.value = ''; etiqueta.textContent = 'Puedes elegir como máximo 10 archivos a la vez.'; }
        });
    }

    // --- Confirmación en dos pasos ---
    document.querySelectorAll('.pc-quitar').forEach(function (f) {
        f.querySelector('.pc-quitar__pedir').addEventListener('click', function () {
            this.hidden = true; f.querySelector('.pc-quitar__confirmar').hidden = false;
        });
        f.querySelector('.pc-quitar__no').addEventListener('click', function () {
            f.querySelector('.pc-quitar__confirmar').hidden = true; f.querySelector('.pc-quitar__pedir').hidden = false;
        });
    });

    // --- Visor de fotos ---
    if (window.GLightbox && document.querySelector('.glightbox')) {
        GLightbox({ selector: '.glightbox', zoomable: true, touchNavigation: true, loop: false });
    }
});
