/**
 * Scripts propios del portal público PCIVILTAP
 * (Metronic ya inicializa el menú, el header fijo y el botón "volver arriba")
 */
jQuery(function ($) {

    // Carrusel del banner principal
    $('#pc_hero_carousel').owlCarousel({
        items: 1,
        loop: true,
        autoplay: true,
        autoplayTimeout: 6000,
        autoplayHoverPause: true,
        animateOut: 'fadeOut',
        dots: true,
        nav: false
    });

});
