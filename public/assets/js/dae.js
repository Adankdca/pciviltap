/**
 * Panel DAE:
 *  - Resultado de la verificación: pide el PDF de la opinión técnica solo cuando se requiere.
 *  - Agenda: avisa que las unidades marcadas como ocupadas corresponden a otra fecha.
 *  - Galerías de fotos (GLightbox) y confirmación en dos pasos (.pc-quitar).
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.pc-resultado-verif input[name=resultado]').forEach(function (r) {
        r.addEventListener('change', function () {
            var form = r.closest('form'), op = form.querySelector('.pc-solo-opinion');
            var pide = form.querySelector('input[name=resultado]:checked').value === 'requiere_opinion';
            op.hidden = !pide;
            op.querySelector('input[type=file]').required = pide;
            form.querySelector('textarea[name=comentario]').required = form.querySelector('input[name=resultado]:checked').value === 'no_procede';
        });
    });

    document.querySelectorAll('.pc-fecha-unidad').forEach(function (f) {
        var aviso = f.closest('form').querySelector('.pc-aviso-unidad');
        f.addEventListener('change', function () {
            aviso.classList.toggle('text-warning', f.value !== f.dataset.revisada);
            aviso.classList.toggle('text-muted', f.value === f.dataset.revisada);
        });
    });

    if (window.GLightbox) GLightbox({ selector: '.glightbox', zoomable: true, touchNavigation: true, loop: false });

    document.querySelectorAll('.pc-quitar').forEach(function (f) {
        var pedir = f.querySelector('.pc-quitar__pedir'), conf = f.querySelector('.pc-quitar__confirmar'), no = f.querySelector('.pc-quitar__no');
        if (!pedir) return;
        pedir.addEventListener('click', function () { pedir.hidden = true; conf.hidden = false; });
        no.addEventListener('click', function () { conf.hidden = true; pedir.hidden = false; });
    });
});
