/**
 * DAT · Inventario tecnológico
 *  - "Historial": abre la ventana y carga la línea de tiempo (dat/historial).
 *  - "Dar de baja / Reactivar / Cambiar estatus": abre la ventana del movimiento con el estatus sugerido.
 *  - Resguardo: muestra sitio, sitio nuevo o unidad según el tipo de asignación.
 */
(function ($) {
    $(document).on('click', '.pc-dat-historial', function () {
        var $m = $('#datHistorial');
        $m.find('.pc-dat-modal-titulo').text($(this).data('titulo'));
        $m.find('.pc-dat-historial-cuerpo').html('<p class="text-muted">Cargando…</p>');
        $m.modal('show');
        $.get($m.data('url'), { id: $(this).data('id') })
            .done(function (html) { $m.find('.pc-dat-historial-cuerpo').html(html); })
            .fail(function () { $m.find('.pc-dat-historial-cuerpo').html('<p class="text-danger">No se pudo cargar el historial.</p>'); });
    });

    $(document).on('click', '.pc-dat-estatus', function () {
        var $m = $('#datEstatus'), accion = $(this).data('accion'), actual = $(this).data('actual') || '';
        var $sel = $m.find('select[name=estatus]');
        $m.find('input[name=id]').val($(this).data('id'));
        $m.find('.pc-dat-modal-titulo').text($(this).data('titulo'));
        $m.find('textarea[name=motivo]').val('');
        $sel.find('option').prop('disabled', false).show();
        if (accion === 'baja') {
            $m.find('.pc-dat-estatus-accion').text('Dar de baja');
            $sel.val('baja_definitiva');
        } else if (accion === 'reactivar') {
            $m.find('.pc-dat-estatus-accion').text('Reactivar');
            $sel.find('option[value=baja_definitiva]').prop('disabled', true).hide();
            $sel.val('en_stock');
        } else {
            $m.find('.pc-dat-estatus-accion').text('Cambiar estatus');
            $sel.find('option[value="' + actual + '"]').prop('disabled', true).hide();
            $sel.val($sel.find('option:not(:disabled)').first().val());
        }
        $sel.trigger('change');
        $m.modal('show');
    });

    $(document).on('change', '#datEstatus select[name=estatus]', function () {
        $('#datEstatus .pc-dat-aviso-baja').prop('hidden', this.value !== 'baja_definitiva');
    });

    function resguardo() {
        var $f = $('.pc-dat-resguardo');
        if (!$f.length) return;
        var tipo = $f.find('select[name=tipo_asignacion]').val(), sitio = $f.find('select[name=sitio_id]').val();
        var conSitio = tipo === 'sitio_fijo' || tipo === 'bodega';
        $f.find('.pc-dat-si-sitio').toggle(conSitio);
        $f.find('.pc-dat-si-unidad').toggle(tipo === 'unidad_movil');
        $f.find('.pc-dat-sitio-nuevo').toggle(conSitio && sitio === 'nuevo');
        $f.find('.pc-dat-req').toggle(tipo !== 'bodega');
    }
    $(document).on('change', '.pc-dat-resguardo select', resguardo);

    $(function () {
        resguardo();
        if (window.GLightbox) GLightbox({ selector: '.glightbox' });
        // Al volver con errores, desplaza al formulario abierto
        var abierto = document.querySelector('details.pc-mtto-nuevo[open]');
        if (abierto) abierto.scrollIntoView({ block: 'start' });
    });
})(jQuery);
