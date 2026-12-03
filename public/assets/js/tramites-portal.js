/**
 * Página pública "Trámites y servicios": visor de requisitos y buscador de trámites.
 * Filtra las tarjetas por nombre y descripción, oculta las categorías sin resultados
 * y abre las que sí tienen.
 */
document.addEventListener('DOMContentLoaded', function () {
    // Visor de requisitos: la ficha oficial con zoom, o la lista del sistema
    if (window.GLightbox) {
        GLightbox({ selector: '.glightbox', zoomable: true, draggable: true, touchNavigation: true,
                    loop: false, descPosition: 'bottom', moreLength: 0, skin: 'clean pc-visor-req' });
    }

    var input = document.getElementById('pc_tram_buscar');
    if (!input) return;
    var sin = document.getElementById('pc_tram_sin');
    var normalizar = function (t) { return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };

    input.addEventListener('input', function () {
        var q = normalizar(input.value.trim());
        var hayAlguno = false;

        document.querySelectorAll('.pc-tram-cat').forEach(function (cat) {
            var visibles = 0;
            cat.querySelectorAll('.pc-tram-item').forEach(function (item) {
                var ok = q === '' || normalizar(item.dataset.buscar).indexOf(q) !== -1;
                item.hidden = !ok;
                if (ok) visibles++;
            });
            cat.hidden = visibles === 0;
            cat.querySelector('.pc-tram-cat__cuenta').textContent = visibles;
            if (visibles > 0) hayAlguno = true;
            if (q !== '' && visibles > 0) $(cat.querySelector('.collapse')).collapse('show');
        });
        sin.hidden = hayAlguno;
    });
});
