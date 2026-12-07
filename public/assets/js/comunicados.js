/** Portal · Comunicado: la imagen de cada comunicado se abre en grande con zoom. */
document.addEventListener('DOMContentLoaded', function () {
    if (window.GLightbox && document.querySelector('.pc-com__img.glightbox')) {
        GLightbox({ selector: '.pc-com__img.glightbox', zoomable: true, draggable: true, touchNavigation: true, loop: false });
    }
    document.querySelectorAll('.pc-com-nav a.disabled').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); });
    });
});
