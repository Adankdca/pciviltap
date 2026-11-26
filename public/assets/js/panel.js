/**
 * Panel: muestra el formulario de la acción elegida y oculta los botones.
 */
jQuery(function ($) {
    $('.pc-abrir-accion').on('click', function () {
        var accion = $(this).data('accion');
        $('.pc-acciones__botones').hide();
        $('.pc-form-accion').hide().filter('[data-accion="' + accion + '"]').show()
            .find('input:not([type=hidden]), textarea').first().trigger('focus');
    });
    $('.pc-cancelar-accion').on('click', function () {
        $('.pc-form-accion').hide();
        $('.pc-acciones__botones').show();
    });
    $('.pc-form-accion').on('submit', function () {
        $(this).find('button:not([type=button])').prop('disabled', true).text('Guardando…');
    });
});
