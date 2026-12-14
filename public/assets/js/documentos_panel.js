/**
 * Panel · Documentos DDSR: lista de archivos elegidos, revisión de tamaños antes de enviar
 * y barra de avance mientras se suben (archivos grandes tardan).
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('pc_subir_docs');
    if (!form) return;
    var input = document.getElementById('pc_archivos_docs'), lista = document.getElementById('pc_docs_lista');
    var aviso = document.getElementById('pc_docs_aviso'), avance = document.getElementById('pc_docs_avance'), boton = document.getElementById('pc_docs_enviar');
    var maxArch = +form.dataset.maxArchivo, maxEnvio = +form.dataset.maxEnvio, maxCant = +form.dataset.maxCantidad;
    var mb = function (b) { return b < 1048576 ? Math.max(1, Math.round(b / 1024)) + ' KB' : (b / 1048576).toFixed(1) + ' MB'; };

    var revisar = function () {
        var archivos = Array.prototype.slice.call(input.files), total = 0, errores = [];
        lista.innerHTML = '';
        archivos.forEach(function (f) {
            total += f.size;
            var fila = document.createElement('div');
            var grande = f.size > maxArch * 1048576;
            fila.className = grande ? 'text-danger' : '';
            fila.textContent = f.name + ' · ' + mb(f.size) + (grande ? ' (rebasa ' + maxArch + ' MB)' : '');
            lista.appendChild(fila);
            if (grande) errores.push(f.name);
        });
        var msg = '';
        if (errores.length) msg = 'Hay archivos que rebasan el tamaño permitido.';
        else if (archivos.length > maxCant) msg = 'Elige como máximo ' + maxCant + ' archivos por envío.';
        else if (total > maxEnvio * 1048576) msg = 'Juntos pesan ' + mb(total) + '; el servidor acepta hasta ' + maxEnvio + ' MB por envío. Súbelos en partes.';
        aviso.textContent = msg;
        boton.disabled = !!msg;
        return !msg;
    };
    input.addEventListener('change', revisar);

    // Arrastrar y soltar sobre el recuadro
    var zona = form.querySelector('.pc-doc-drop');
    ['dragenter', 'dragover'].forEach(function (t) { zona.addEventListener(t, function (e) { e.preventDefault(); zona.classList.add('pc-doc-drop--sobre'); }); });
    ['dragleave', 'drop'].forEach(function (t) { zona.addEventListener(t, function (e) { e.preventDefault(); zona.classList.remove('pc-doc-drop--sobre'); }); });
    zona.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; revisar(); } });

    // Envío con barra de avance; al terminar se sigue la redirección del servidor
    form.addEventListener('submit', function (ev) {
        if (!revisar() || !window.FormData) return;
        ev.preventDefault();
        var xhr = new XMLHttpRequest(), barra = avance.querySelector('span');
        avance.hidden = false;
        boton.disabled = true;
        boton.textContent = 'Subiendo… 0%';
        xhr.upload.addEventListener('progress', function (e) {
            if (!e.lengthComputable) return;
            var p = Math.round(e.loaded * 100 / e.total);
            barra.style.width = p + '%';
            boton.textContent = p < 100 ? 'Subiendo… ' + p + '%' : 'Guardando…';
        });
        xhr.addEventListener('load', function () {
            var destino = null;
            try { destino = JSON.parse(xhr.responseText).url; } catch (e) { /* respuesta HTML: p. ej. sesión vencida */ }
            window.location.href = destino || xhr.responseURL || window.location.href;
        });
        xhr.addEventListener('error', function () { aviso.textContent = 'Se perdió la conexión al subir. Intenta de nuevo.'; boton.disabled = false; boton.textContent = 'Subir a esta carpeta'; });
        xhr.open('POST', form.action);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.send(new FormData(form));
    });
});
