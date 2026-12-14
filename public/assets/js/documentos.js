/** Documentos DDSR: visor de imágenes y el árbol plegado en pantallas chicas. */
document.addEventListener('DOMContentLoaded', function () {
    if (window.GLightbox) GLightbox({ selector: '.glightbox', zoomable: true, touchNavigation: true, loop: false });
    var arbol = document.querySelector('.pc-arbol');
    if (arbol && window.matchMedia('(max-width: 991px)').matches) arbol.open = false;
    // Al dar clic en el nombre de una carpeta del árbol se navega (no solo se despliega la rama)
    document.querySelectorAll('.pc-arbol summary .pc-arbol__link').forEach(function (a) {
        a.addEventListener('click', function (ev) { ev.stopPropagation(); });
    });
});
