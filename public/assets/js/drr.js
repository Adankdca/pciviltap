/**
 * Panel DRR:
 *  - Al autorizar una capacitación, el total se recalcula con el precio por persona (se puede escribir otro a mano).
 *  - Visor de fotos (GLightbox) para evidencias, documentos del solicitante y constancias firmadas.
 *  - Constancia firmada por persona: al elegir el archivo se sube sola.
 *  - Entregar constancias: el campo "dónde y cuándo" aparece al marcar "Avisar que pasen a recoger".
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.pc-drr-pago').forEach(function (caja) {
        var personas = parseInt(caja.dataset.personas, 10) || 0;
        var precio = caja.querySelector('.pc-drr-precio');
        var monto = caja.querySelector('.pc-drr-monto');
        precio.addEventListener('input', function () {
            var p = parseFloat(precio.value.replace(/[$,\s]/g, ''));
            if (!isNaN(p)) monto.value = (p * personas).toFixed(2);
        });
    });

    if (window.GLightbox && document.querySelector('.glightbox')) {
        GLightbox({ selector: '.glightbox', zoomable: true, draggable: true, touchNavigation: true, loop: false });
    }

    document.querySelectorAll('.pc-drr-subir__input').forEach(function (input) {
        input.addEventListener('change', function () {
            if (!input.files.length) return;
            var label = input.closest('.pc-drr-ico');
            label.classList.add('pc-drr-ico--subiendo');
            label.querySelector('i').className = 'la la-spinner';
            input.form.submit();
        });
    });

    document.querySelectorAll('.pc-drr-avisar').forEach(function (chk) {
        var caja = chk.closest('form').querySelector('.pc-drr-recoger');
        var txt = caja.querySelector('textarea');
        var aplicar = function () {
            caja.style.display = chk.checked ? '' : 'none';
            txt.required = chk.checked;
        };
        chk.addEventListener('change', aplicar);
        aplicar();
    });
});
