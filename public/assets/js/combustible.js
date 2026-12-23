/**
 * Formato de combustible: autollenado al elegir la unidad, agregar / quitar vehículos (hasta 8),
 * totales en vivo y aviso si los litros pasan la capacidad del tanque.
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('pc_form_comb');
    if (!form) return;
    var lista = document.getElementById('pc_comb_renglones');
    var plantilla = document.getElementById('pc_comb_plantilla');
    var agregar = document.getElementById('pc_comb_agregar');
    var max = parseInt(form.dataset.max, 10) || 8;
    var unidades = {};
    (window.PC_COMB_UNIDADES || []).forEach(function (u) { unidades[u.id] = u; });

    function num(v) {
        var n = parseFloat(String(v || '').replace(/[$,\s]/g, ''));
        return isNaN(n) ? 0 : n;
    }
    function dinero(n) {
        return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function litros(n) {
        return n.toLocaleString('es-MX', { maximumFractionDigits: 2 });
    }
    function tipoElegido() {
        var r = form.querySelector('input[name="combustible"]:checked');
        return r ? r.value : '';
    }

    function info(renglon) {
        var u = unidades[renglon.querySelector('.pc-comb-unidad').value];
        var span = renglon.querySelector('.pc-comb-info');
        if (!u) { span.textContent = ''; return; }
        var txt = [u.marca, u.modelo, u.placas].filter(Boolean).join(' · ');
        var tipo = tipoElegido();
        if (u.comb && tipo && u.comb !== tipo) txt += ' · ⚠ esta unidad usa ' + (u.comb === 'diesel' ? 'diésel' : 'gasolina');
        span.textContent = txt;
    }

    // Al elegir la unidad: datos del vehículo y sugerencias (solo en campos vacíos)
    function elegir(renglon) {
        var u = unidades[renglon.querySelector('.pc-comb-unidad').value];
        info(renglon);
        if (!u) return;
        var poner = function (sel, valor) {
            var i = renglon.querySelector(sel);
            if (i && i.value === '' && valor !== '' && valor !== null) i.value = valor;
        };
        poner('.pc-comb-nombre', u.nombre);
        poner('.pc-comb-cap', u.cap);
        poner('.pc-comb-serie', u.serie);
        poner('.pc-comb-kmi', u.km);
        revisar(renglon);
    }

    function revisar(renglon) {
        var cap = num(renglon.querySelector('.pc-comb-cap').value);
        ['.pc-comb-sol', '.pc-comb-aut'].forEach(function (sel) {
            var i = renglon.querySelector(sel);
            var pasa = cap > 0 && num(i.value) > cap;
            i.classList.toggle('is-invalid', pasa);
            i.title = pasa ? 'Pasa la capacidad del tanque (' + cap + ' L)' : '';
        });
    }

    function totales() {
        var s = 0, a = 0, m = 0;
        lista.querySelectorAll('.pc-comb-renglon').forEach(function (r) {
            s += num(r.querySelector('.pc-comb-sol').value);
            a += num(r.querySelector('.pc-comb-aut').value);
            m += num(r.querySelector('.pc-comb-imp').value);
        });
        document.getElementById('pc_comb_tsol').textContent = litros(s);
        document.getElementById('pc_comb_taut').textContent = litros(a);
        document.getElementById('pc_comb_timp').textContent = dinero(m);
    }

    function renumerar() {
        var filas = lista.querySelectorAll('.pc-comb-renglon');
        filas.forEach(function (f, i) {
            f.querySelector('.pc-comb-num').textContent = i + 1;
            f.querySelector('.pc-comb-quitar').hidden = filas.length === 1;
        });
        agregar.hidden = filas.length >= max;
    }

    agregar.addEventListener('click', function () {
        if (lista.querySelectorAll('.pc-comb-renglon').length >= max) return;
        lista.appendChild(plantilla.content.firstElementChild.cloneNode(true));
        renumerar();
        lista.lastElementChild.querySelector('select').focus();
    });

    lista.addEventListener('click', function (e) {
        var b = e.target.closest('.pc-comb-quitar');
        if (!b || lista.querySelectorAll('.pc-comb-renglon').length === 1) return;
        b.closest('.pc-comb-renglon').remove();
        renumerar();
        totales();
    });

    lista.addEventListener('change', function (e) {
        if (e.target.classList.contains('pc-comb-unidad')) elegir(e.target.closest('.pc-comb-renglon'));
    });
    lista.addEventListener('input', function (e) {
        var r = e.target.closest('.pc-comb-renglon');
        if (r) revisar(r);
        totales();
    });
    form.querySelectorAll('input[name="combustible"]').forEach(function (r) {
        r.addEventListener('change', function () { lista.querySelectorAll('.pc-comb-renglon').forEach(info); });
    });

    // Un solo envío
    form.addEventListener('submit', function () {
        form.querySelectorAll('button:not([type=button])').forEach(function (b) {
            setTimeout(function () { b.disabled = true; }, 0);
        });
    });

    lista.querySelectorAll('.pc-comb-renglon').forEach(function (r) { info(r); revisar(r); });
    // ?unidad=ID: renglón ya elegido pero sin datos sugeridos todavía
    lista.querySelectorAll('.pc-comb-renglon').forEach(function (r) {
        if (r.querySelector('.pc-comb-unidad').value && r.querySelector('.pc-comb-sol').value === '') elegir(r);
    });
    renumerar();
    totales();
});
