/** Examen del cursante: contador de avance, aviso de preguntas sin contestar y envío en dos pasos. */
document.addEventListener('DOMContentLoaded', function () {
    var f = document.getElementById('pc_examen');
    if (!f) return;
    var grupos = f.querySelectorAll('.pc-pregunta'), total = grupos.length;
    var cuenta = document.getElementById('pc_contestadas'), barra = document.getElementById('pc_avance');
    var falta = document.getElementById('pc_falta'), terminar = document.getElementById('pc_terminar');
    var conf = document.getElementById('pc_confirmar'), enviando = false;

    var pendientes = function () {
        var p = [];
        grupos.forEach(function (g, i) {
            var ok = !!g.querySelector('input:checked');
            g.classList.toggle('pc-pregunta--hecha', ok);
            if (!ok) p.push(i + 1);
        });
        return p;
    };
    var actualizar = function () {
        var p = pendientes();
        cuenta.textContent = total - p.length;
        barra.style.width = Math.round((total - p.length) * 100 / total) + '%';
        if (!p.length) falta.hidden = true;
    };
    f.addEventListener('change', actualizar);

    terminar.addEventListener('click', function () {
        var p = pendientes();
        if (p.length) {
            falta.textContent = 'Te falta contestar: ' + p.join(', ') + '. Puedes enviar así, pero contarán como incorrectas.';
            falta.hidden = false;
        }
        terminar.hidden = true;
        conf.hidden = false;
    });
    document.getElementById('pc_no').addEventListener('click', function () { conf.hidden = true; terminar.hidden = false; });
    f.addEventListener('submit', function (ev) {
        if (enviando) { ev.preventDefault(); return; }
        enviando = true;
        var b = document.getElementById('pc_enviar');
        b.disabled = true;
        b.textContent = 'Enviando…';
    });
    // Evita perder respuestas por salir de la página sin querer
    window.addEventListener('beforeunload', function (ev) {
        if (!enviando && f.querySelector('input:checked')) { ev.preventDefault(); ev.returnValue = ''; }
    });
    actualizar();
});
