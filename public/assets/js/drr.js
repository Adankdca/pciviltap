/**
 * Panel DRR: al autorizar una capacitación, el total se recalcula con el precio por persona
 * (se puede escribir otro total a mano).
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.pc-drr-pago').forEach(function (caja) {
        var personas = parseInt(caja.dataset.personas, 10) || 0;
        var precio = caja.querySelector('.pc-drr-precio');
        var monto = caja.querySelector('.pc-drr-monto');
        precio.addEventListener('input', function () {
            var p = parseFloat(precio.value.replace(/[$,\s]/g, ''));
            if (!isNaN(p)) monto.value = (p * personas).toFixed(2);
        });
    });
});
