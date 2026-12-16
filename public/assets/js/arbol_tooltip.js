/**
 * Árbol de carpetas (Documentos): al pasar el mouse sobre una carpeta cuyo nombre
 * no cabe, muestra una tarjetita a la derecha con el nombre completo.
 * Se usa en el panel y en el portal.
 */
document.addEventListener('DOMContentLoaded', function () {
    var arbol = document.querySelector('.pc-arbol');
    if (!arbol || !window.matchMedia('(hover: hover)').matches) return;

    var tip = document.createElement('div');
    tip.className = 'pc-arbol-tip';
    tip.setAttribute('role', 'tooltip');
    tip.hidden = true;
    document.body.appendChild(tip);

    var timer = null;
    function ocultar() { clearTimeout(timer); tip.hidden = true; }

    function mostrar(link) {
        var span = link.querySelector('span');
        if (!span || span.scrollWidth <= span.clientWidth) return; // el nombre se ve completo
        tip.innerHTML = '';
        var nombre = document.createElement('strong');
        nombre.textContent = span.textContent;
        tip.appendChild(nombre);
        var cuenta = link.querySelector('small');
        if (cuenta) {
            var n = parseInt(cuenta.textContent, 10);
            var linea = document.createElement('small');
            linea.textContent = n + (n === 1 ? ' archivo' : ' archivos');
            tip.appendChild(linea);
        }
        tip.hidden = false;
        var r = link.getBoundingClientRect();
        var left = r.right + 10;
        if (left + tip.offsetWidth > window.innerWidth - 8) left = Math.max(8, window.innerWidth - tip.offsetWidth - 8);
        var top = r.top + r.height / 2 - tip.offsetHeight / 2;
        tip.style.left = left + 'px';
        tip.style.top = Math.max(8, top) + 'px';
    }

    arbol.addEventListener('mouseover', function (e) {
        var link = e.target.closest('.pc-arbol__link');
        if (!link) return;
        clearTimeout(timer);
        timer = setTimeout(function () { mostrar(link); }, 250);
    });
    arbol.addEventListener('mouseout', function (e) {
        var link = e.target.closest('.pc-arbol__link');
        if (link && !link.contains(e.relatedTarget)) ocultar();
    });
    arbol.addEventListener('scroll', ocultar, { passive: true });
    window.addEventListener('scroll', ocultar, { passive: true });
});
