/**
 * Wizard del registro de trámite (PASO 1).
 * - Muestra una sección a la vez con Siguiente / Anterior.
 * - Valida cada sección antes de avanzar (el servidor vuelve a validar todo).
 * - Muestra los requisitos y los campos que aplican según el tipo de trámite.
 */
jQuery(function ($) {
    var $form = $('#pc_form_registro');
    if (!$form.length) return;

    var actual = 1, total = 3;
    var $tipo = $('#tramite_tipo_id');

    // ---------------- Mostrar una sección ----------------
    function mostrar(n) {
        actual = n;
        $form.find('.pc-seccion-form').hide().filter('[data-seccion="' + n + '"]').show();
        $('#pc_subpasos .pc-subpaso').each(function () {
            var i = +$(this).data('ir');
            $(this).toggleClass('pc-subpaso--activo', i === n).toggleClass('pc-subpaso--hecho', i < n);
        });
        $('#pc_btn_anterior').toggle(n > 1);
        $('#pc_btn_siguiente').toggle(n < total);
        $('#pc_btn_registrar').toggle(n === total);
        $('#pc_error_seccion').text('');
    }

    // ---------------- Validación por sección ----------------
    function validar(n) {
        var v = function (id) { return $.trim($('#' + id).val() || ''); };
        if (n === 1 && !v('tramite_tipo_id')) return 'Elige el tipo de trámite.';
        if (n === 2) {
            if (!v('sol_nombre')) return 'Escribe el nombre del solicitante.';
            if (v('sol_tipo_persona') === 'moral' && !v('sol_razon_social')) return 'Escribe la razón social.';
            if (!/^\d{10}$/.test(v('sol_telefono'))) return 'El teléfono debe tener 10 dígitos.';
            if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v('sol_correo'))) return 'Escribe un correo electrónico válido.';
        }
        if (n === 3) {
            if (!v('nombre_evento_establecimiento')) return 'Escribe el nombre del evento o establecimiento.';
            if (!v('domicilio')) return 'Escribe el domicilio.';
            if (esEvento() && !v('fecha_evento')) return 'Indica la fecha del evento.';
        }
        return '';
    }

    $('#pc_btn_siguiente').on('click', function () {
        var err = validar(actual);
        if (err) { $('#pc_error_seccion').text(err); return; }
        mostrar(actual + 1);
        $('html, body').animate({ scrollTop: $form.offset().top - 120 }, 200);
    });
    $('#pc_btn_anterior').on('click', function () { mostrar(actual - 1); });

    // Clic en los encabezados: solo se puede ir hacia atrás o a una sección ya validada
    $('#pc_subpasos').on('click', '.pc-subpaso', function () {
        var destino = +$(this).data('ir');
        for (var i = 1; i < destino; i++) {
            var err = validar(i);
            if (err) { mostrar(i); $('#pc_error_seccion').text(err); return; }
        }
        mostrar(destino);
    });

    $form.on('submit', function (ev) {
        for (var i = 1; i <= total; i++) {
            var err = validar(i);
            if (err) { ev.preventDefault(); mostrar(i); $('#pc_error_seccion').text(err); return; }
        }
        $('#pc_btn_registrar').prop('disabled', true).html('<i class="la la-spinner"></i> Registrando…');
    });

    // ---------------- Según el tipo de trámite ----------------
    function opcion() { return $tipo.find('option:selected'); }
    function esEvento() { return opcion().data('anticipacion') !== '' && opcion().data('anticipacion') !== undefined; }

    function alCambiarTipo() {
        var id = $tipo.val(), $op = opcion();
        var $box = $('#pc_requisitos_box'), $lista = $('#pc_requisitos_lista').empty();

        if (!id) { $box.hide(); } else {
            var reqs = window.PC_REQUISITOS[id] || [];
            $.each(reqs, function (_, r) {
                var $li = $('<li>').append($('<strong>').text(r.nombre));
                if (r.descripcion) $li.append($('<small class="d-block text-muted">').text(r.descripcion));
                $lista.append($li);
            });
            $('#pc_requisitos_vacio').toggle(reqs.length === 0);
            $lista.toggle(reqs.length > 0);
            $('#pc_aviso_pago').html(+$op.data('pago') === 1
                ? '<i class="la la-money"></i> Este trámite <strong>requiere pago</strong>. Cuando sea autorizado recibirás los datos de tu orden de pago.'
                : '<i class="la la-check-circle"></i> Este trámite <strong>no requiere pago</strong>.');
            $box.show();
        }

        // Campos de evento (fecha y aforo) o de empresa (empleados)
        var evento = esEvento();
        $('.pc-solo-evento').toggle(evento);
        $('.pc-solo-empresa').toggle(!!id && !evento);
        if (evento) {
            var dias = +$op.data('anticipacion'), min = new Date();
            min.setDate(min.getDate() + dias);
            var iso = min.toISOString().slice(0, 10);
            $('#fecha_evento').attr('min', iso);
            $('#ayuda_fecha').text('Con al menos ' + dias + ' días de anticipación (a partir del ' + iso.split('-').reverse().join('/') + ').');
        }
    }
    $tipo.on('change', alCambiarTipo);

    // Persona física / moral
    function alCambiarPersona() {
        var moral = $('#sol_tipo_persona').val() === 'moral';
        $('#grupo_razon').toggle(moral);
        $('#lbl_nombre').text(moral ? 'Nombre del representante legal *' : 'Nombre completo *');
    }
    $('#sol_tipo_persona').on('change', alCambiarPersona);

    // Solo números en teléfono, aforo y empleados
    $('#sol_telefono, #aforo, #num_empleados').on('input', function () {
        this.value = this.value.replace(/\D/g, '');
    });

    // ---------------- Inicio ----------------
    alCambiarTipo();
    alCambiarPersona();
    if (window.PC_HAY_ERRORES) {
        // abrir en la primera sección con problemas (o la última si el error fue del servidor)
        for (var s = 1; s <= total; s++) { if (validar(s)) { mostrar(s); return; } }
        mostrar(total);
    } else {
        mostrar(1);
    }
});
