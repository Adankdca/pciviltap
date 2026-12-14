/**
 * Pantalla de usuarios (administrador):
 *  - El administrador no lleva dirección: se ocultan dirección y "consultar todas".
 *  - Texto de ayuda con lo que hace el rol; aviso si el revisor no es de una dirección con trámites o servicios.
 *  - "También atiende": solo para revisor y director, sin su propia dirección.
 *  - "Captura en la Bitácora de emergencias": solo para capturista.
 *  - Botón para copiar la contraseña temporal.
 *  - Confirmación en dos pasos de "Restablecer contraseña".
 */
document.addEventListener('DOMContentLoaded', function () {
    var ayuda = {
        admin: 'Todo el sistema, incluida la administración de usuarios. No pertenece a una dirección.',
        director: 'Todo en su dirección: eventos, tipos de evento y eliminar; en la DIAR autoriza y concluye trámites; en la DAE atiende servicios y unidades; en la DDSR administra sus documentos.',
        revisor: 'Para la DIAR, la DAE o la DDSR: atiende sus trámites, servicios o documentos y captura eventos.',
        capturista: 'Solo registra comunicados y edita los que él capturó. Con permiso, también registra en la Bitácora de emergencias.'
    };
    var rol = document.getElementById('pc_rol');
    var dir = document.getElementById('pc_dir');
    function actualizar() {
        var op = rol.options[rol.selectedIndex];
        var clave = op ? op.getAttribute('data-clave') : '';
        document.querySelectorAll('.pc-solo-dir').forEach(function (el) { el.hidden = clave === 'admin'; });
        dir.required = clave !== 'admin' && clave !== '';
        var texto = ayuda[clave] || '';
        var dop = dir.options[dir.selectedIndex];
        var siglas = dop && dop.value ? dop.getAttribute('data-siglas') : '';
        var atiende = document.getElementById('pc_atiende');
        var conAtencion = atiende ? Array.prototype.map.call(atiende.querySelectorAll('[data-siglas]'), function (l) { return l.getAttribute('data-siglas'); }) : [];
        if (clave === 'revisor' && siglas && conAtencion.indexOf(siglas) < 0) {
            var lista = conAtencion.length > 1 ? conAtencion.slice(0, -1).join(', ') + ' y ' + conAtencion[conAtencion.length - 1] : conAtencion.join('');
            texto = 'El revisor es solo para ' + lista + '. Para otra dirección usa Director o Capturista.';
        }
        document.getElementById('pc_rol_ayuda').textContent = texto;
        var capBit = document.getElementById('pc_cap_bitacora');
        if (capBit) {
            capBit.hidden = clave !== 'capturista';
            if (clave !== 'capturista') capBit.querySelector('input').checked = false;
        }
        if (atiende) {
            var aplica = clave === 'revisor' || clave === 'director';
            atiende.hidden = !aplica;
            atiende.querySelectorAll('[data-siglas]').forEach(function (l) {
                var propia = l.getAttribute('data-siglas') === siglas;
                if (propia) l.style.setProperty('display', 'none', 'important');   // .d-block de Bootstrap usa !important
                else l.style.removeProperty('display');
                if (propia || !aplica) l.querySelector('input').checked = false;
            });
        }
    }
    if (rol && dir) {
        rol.addEventListener('change', actualizar);
        dir.addEventListener('change', actualizar);
        actualizar();
    }

    var copiar = document.getElementById('pc_copiar');
    if (copiar) {
        copiar.addEventListener('click', function () {
            var t = document.getElementById('pc_temporal').textContent;
            (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () {
                copiar.innerHTML = '<i class="la la-check"></i> Copiada';
            }, function () {
                var r = document.createRange(); r.selectNode(document.getElementById('pc_temporal'));
                getSelection().removeAllRanges(); getSelection().addRange(r);
            });
        });
    }

    document.querySelectorAll('.pc-quitar').forEach(function (f) {
        f.querySelector('.pc-quitar__pedir').addEventListener('click', function () {
            this.hidden = true; f.querySelector('.pc-quitar__confirmar').hidden = false;
        });
        f.querySelector('.pc-quitar__no').addEventListener('click', function () {
            f.querySelector('.pc-quitar__confirmar').hidden = true; f.querySelector('.pc-quitar__pedir').hidden = false;
        });
    });
});
