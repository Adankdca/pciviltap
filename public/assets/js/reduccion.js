/**
 * Portal DRR: costo estimado de la capacitación, etiqueta según tipo de persona,
 * integrantes del comité (agregar / quitar hasta el máximo) y doble envío.
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('pc_form_drr');
    if (!form) return;

    // Costo estimado = precio por persona × personas
    var personas = document.getElementById('pc_drr_personas');
    var costo = document.getElementById('pc_drr_costo');
    function estimar() {
        if (!personas || !costo) return;
        var elegido = form.querySelector('input[name="capacitacion_tipo_id"]:checked');
        var n = parseInt(personas.value, 10) || 0;
        var max = elegido ? parseInt(elegido.dataset.max, 10) || 0 : 0;
        personas.max = max || '';
        var precio = elegido ? parseFloat(elegido.dataset.precio) || 0 : 0;
        if (!elegido || !n || !precio) { costo.hidden = true; return; }
        costo.hidden = false;
        costo.querySelector('strong').textContent = '$' + (precio * n).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    form.addEventListener('change', estimar);
    if (personas) personas.addEventListener('input', estimar);
    estimar();

    // Razón social / nombre completo según el tipo de persona
    var etiqueta = document.getElementById('pc_drr_nombre_lbl');
    function etiquetar() {
        var p = form.querySelector('input[name="sol_persona"]:checked');
        if (etiqueta && p) etiqueta.textContent = p.value === 'fisica' ? 'Nombre completo *' : 'Razón social *';
    }
    form.addEventListener('change', etiquetar);
    etiquetar();

    // Integrantes del comité
    var lista = document.getElementById('pc_drr_integrantes');
    var agregar = document.getElementById('pc_drr_agregar');
    function renumerar() {
        var filas = lista.querySelectorAll('.pc-drr-int');
        filas.forEach(function (f, i) {
            f.querySelector('.pc-drr-int__num').textContent = i + 1;
            f.querySelector('.pc-drr-int__quitar').hidden = filas.length === 1;
        });
        agregar.hidden = filas.length >= (parseInt(lista.dataset.max, 10) || 10);
    }
    if (lista && agregar) {
        agregar.addEventListener('click', function () {
            var nueva = lista.querySelector('.pc-drr-int').cloneNode(true);
            nueva.querySelectorAll('input').forEach(function (i) { i.value = ''; });
            nueva.querySelectorAll('.pc-drr-adjunto').forEach(function (x) { x.remove(); });
            nueva.querySelector('input[type=file]').required = true;
            lista.appendChild(nueva);
            renumerar();
            nueva.querySelector('input').focus();
        });
        lista.addEventListener('click', function (e) {
            var b = e.target.closest('.pc-drr-int__quitar');
            if (!b || lista.querySelectorAll('.pc-drr-int').length === 1) return;
            b.closest('.pc-drr-int').remove();
            renumerar();
        });
        renumerar();
    }

    // Si se elige un archivo nuevo donde ya había uno adjunto, el aviso cambia
    form.addEventListener('change', function (e) {
        if (e.target.type !== 'file' || !e.target.files.length) return;
        var aviso = e.target.parentNode.querySelector('.pc-drr-adjunto');
        if (aviso) aviso.innerHTML = '<i class="la la-refresh"></i> Se cambiará por el archivo que elegiste';
    });

    // Evitar doble envío (los archivos pueden tardar en subir)
    form.addEventListener('submit', function () {
        var b = document.getElementById('pc_drr_enviar');
        if (b) { b.disabled = true; b.innerHTML = '<i class="la la-spinner la-spin"></i> Enviando…'; }
    });
});
