/**
 * Cursos (panel):
 *  - Editor de preguntas: agregar/quitar opciones (de 2 a 6) y marcar la correcta.
 *  - Confirmación en dos pasos (quitar pregunta, habilitar nueva oportunidad).
 */
document.addEventListener('DOMContentLoaded', function () {
    var cont = document.getElementById('pc_opciones');
    var agregar = document.getElementById('pc_agregar_opcion');
    if (cont && agregar) {
        var max = +agregar.getAttribute('data-max');
        var letras = 'ABCDEFGHIJ';
        var renumerar = function () {
            var filas = cont.querySelectorAll('.pc-opcion');
            filas.forEach(function (f, i) {
                f.querySelector('input[type=radio]').value = i;
                f.querySelector('.pc-opcion__letra').textContent = letras[i];
                f.querySelector('input[name="opciones[]"]').placeholder = 'Opción ' + letras[i];
                f.querySelector('.pc-opcion__quitar').hidden = filas.length <= 2;
            });
            agregar.hidden = filas.length >= max;
        };
        agregar.addEventListener('click', function () {
            var nueva = cont.querySelector('.pc-opcion').cloneNode(true);
            nueva.querySelector('input[type=radio]').checked = false;
            nueva.querySelector('input[name="opciones[]"]').value = '';
            cont.appendChild(nueva);
            renumerar();
            nueva.querySelector('input[name="opciones[]"]').focus();
        });
        cont.addEventListener('click', function (ev) {
            var b = ev.target.closest('.pc-opcion__quitar');
            if (b && cont.querySelectorAll('.pc-opcion').length > 2) { b.closest('.pc-opcion').remove(); renumerar(); }
        });
        // La opción marcada como correcta no puede quedar vacía
        document.getElementById('pc_form_pregunta').addEventListener('submit', function (ev) {
            var marcada = cont.querySelector('input[type=radio]:checked');
            var aviso = document.getElementById('pc_aviso_opcion');
            if (marcada && !marcada.closest('.pc-opcion').querySelector('input[name="opciones[]"]').value.trim()) {
                ev.preventDefault();
                if (!aviso) {
                    aviso = document.createElement('div');
                    aviso.id = 'pc_aviso_opcion';
                    aviso.className = 'text-danger small mt-1';
                    cont.after(aviso);
                }
                aviso.textContent = 'La opción marcada como correcta está vacía: escríbela o marca otra.';
            } else if (aviso) {
                aviso.remove();
            }
        });
        renumerar();
    }

    document.querySelectorAll('.pc-quitar').forEach(function (f) {
        var pedir = f.querySelector('.pc-quitar__pedir'), conf = f.querySelector('.pc-quitar__confirmar'), no = f.querySelector('.pc-quitar__no');
        if (!pedir) return;
        pedir.addEventListener('click', function () { pedir.hidden = true; conf.hidden = false; });
        no.addEventListener('click', function () { conf.hidden = true; pedir.hidden = false; });
    });
});
