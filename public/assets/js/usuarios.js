/**
 * Pantalla de usuarios (administrador):
 *  - El administrador no lleva dirección: se ocultan dirección y "consultar todas".
 *  - Texto de ayuda con lo que hace el rol; aviso si el revisor no es de la DIAR.
 *  - Botón para copiar la contraseña temporal.
 *  - Confirmación en dos pasos de "Restablecer contraseña".
 */
document.addEventListener('DOMContentLoaded', function () {
    var ayuda = {
        admin: 'Todo el sistema, incluida la administración de usuarios. No pertenece a una dirección.',
        director: 'Todo en su dirección: eventos, tipos de evento y eliminar; en la DIAR también autoriza y concluye trámites.',
        revisor: 'Solo para la DIAR: revisa, observa y autoriza trámites; también captura eventos.',
        capturista: 'Solo registra eventos y edita los que él capturó.'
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
        if (clave === 'revisor' && dop && dop.value && dop.getAttribute('data-siglas') !== 'DIAR') {
            texto = 'El revisor es solo para la DIAR. Para otra dirección usa Director o Capturista.';
        }
        document.getElementById('pc_rol_ayuda').textContent = texto;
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
