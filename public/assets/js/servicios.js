/**
 * Servicios de emergencias (portal):
 *  - Calendario: al elegir un día libre se llena la fecha del servicio.
 *  - Fotos del árbol: vista previa y aviso si son menos o más de las requeridas.
 *  - Galería de la solicitud (GLightbox) y botón deshabilitado al enviar.
 */
document.addEventListener('DOMContentLoaded', function () {
    var fecha = document.getElementById('fecha_servicio');
    var marcar = function () {
        document.querySelectorAll('.pc-cal__dia[data-fecha]').forEach(function (b) {
            b.classList.toggle('pc-cal__dia--elegido', fecha && b.getAttribute('data-fecha') === fecha.value);
        });
    };
    document.querySelectorAll('.pc-cal__dia[data-fecha]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!fecha) return;
            fecha.value = b.getAttribute('data-fecha');
            marcar();
        });
    });
    if (fecha) { fecha.addEventListener('change', marcar); marcar(); }

    var fotos = document.getElementById('pc_fotos'), previa = document.getElementById('pc_fotos_previa');
    var revisarFotos = function () {
        if (!fotos) return true;
        var n = fotos.files.length, min = +fotos.dataset.min, max = +fotos.dataset.max;
        var msg = n && n < min ? 'Selecciona al menos ' + min + ' fotografías (llevas ' + n + ').'
                : n > max ? 'Puedes subir hasta ' + max + ' fotografías.' : '';
        fotos.setCustomValidity(msg);
        return !msg;
    };
    if (fotos && previa) {
        fotos.addEventListener('change', function () {
            previa.innerHTML = '';
            Array.prototype.forEach.call(fotos.files, function (f) {
                if (!/^image\//.test(f.type)) return;
                var img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.onload = function () { URL.revokeObjectURL(img.src); };
                previa.appendChild(img);
            });
            revisarFotos();
            if (!fotos.checkValidity()) fotos.reportValidity();
        });
    }

    var form = document.getElementById('pc_form_servicio');
    if (form) {
        form.addEventListener('submit', function (ev) {
            if (!revisarFotos()) { ev.preventDefault(); fotos.reportValidity(); return; }
            var b = document.getElementById('pc_enviar_servicio');
            b.disabled = true;
            b.innerHTML = 'Enviando…';
        });
    }

    if (window.GLightbox) GLightbox({ selector: '.glightbox', zoomable: true, touchNavigation: true, loop: false });
});
