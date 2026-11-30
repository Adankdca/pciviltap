/**
 * Mapas del Atlas: visor con zoom (GLightbox) y buscador.
 *  - Cada categoría es una galería: dentro del visor se avanza con las flechas.
 *  - zoomable: al dar clic sobre el mapa se amplía a su tamaño real y se arrastra para recorrerlo.
 */
document.addEventListener('DOMContentLoaded', function () {
    var visor = GLightbox({
        selector: '.glightbox',
        zoomable: true,
        draggable: true,
        touchNavigation: true,
        loop: false,
        descPosition: 'bottom',
        moreLength: 0              // muestra el pie completo (botones de PDF) sin "ver más"
    });

    // El botón "Ver" de cada tarjeta abre el mismo mapa que la miniatura
    document.querySelectorAll('.pc-mapa__ver').forEach(function (btn) {
        btn.addEventListener('click', function (ev) {
            ev.preventDefault();
            btn.closest('.pc-mapa').querySelector('.glightbox').click();
        });
    });

    // Buscador: filtra las tarjetas por título y abre las categorías con resultados
    var input = document.getElementById('pc_atlas_buscar');
    var sin = document.getElementById('pc_atlas_sin');
    var quitarAcentos = function (t) { return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };

    input.addEventListener('input', function () {
        var q = quitarAcentos(input.value.trim());
        var hayAlguno = false;

        document.querySelectorAll('.pc-atlas-cat').forEach(function (cat) {
            var visibles = 0;
            cat.querySelectorAll('.pc-atlas-item').forEach(function (item) {
                var ok = q === '' || quitarAcentos(item.dataset.buscar).indexOf(q) !== -1;
                item.hidden = !ok;
                if (ok) visibles++;
            });
            // subtítulos (Geológicos, ...) sin resultados se ocultan
            cat.querySelectorAll('.pc-atlas-grid').forEach(function (grid) {
                var tiene = grid.querySelector('.pc-atlas-item:not([hidden])') !== null;
                grid.hidden = !tiene;
                var h = grid.previousElementSibling;
                if (h && h.classList.contains('pc-atlas-grupo')) h.hidden = !tiene;
            });
            cat.hidden = visibles === 0;
            cat.querySelector('.pc-atlas-cat__cuenta').textContent = visibles;
            if (visibles > 0) hayAlguno = true;
            if (q !== '' && visibles > 0) $(cat.querySelector('.collapse')).collapse('show');
        });
        sin.hidden = hayAlguno;
    });
});
