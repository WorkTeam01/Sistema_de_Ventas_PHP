/**
 * ============================================================================
 * GESTIÓN DE VENTAS - Paso Pago: forma de pago (único / mixto), suma en vivo
 * y validación antes de guardar la venta
 * ============================================================================
 */

// ---- Cobro: forma de pago (único / mixto), suma en vivo ----

let metodosActivos = $('#formVenta').data('metodos') || [];
if (typeof metodosActivos === 'string') {
    try {
        metodosActivos = JSON.parse(metodosActivos);
    } catch (e) {
        metodosActivos = [];
    }
}

let currentPaymentMode = 'unico';

function formatMoney(amount) {
    const currency = $('#formVenta').data('currency') || 'Bs.';
    return currency + ' ' + amount.toFixed(2);
}

function parseAmount(value) {
    const n = parseFloat(value);
    return isNaN(n) ? 0 : n;
}

function optionForMetodo(m) {
    return $('<option>').val(m.id_metodo_pago).attr('data-tipo', m.tipo).text(m.nombre);
}

function refillMethodSelect($select, excludedIds) {
    $select.empty().append($('<option>').val('').text('-- Seleccione método --'));
    metodosActivos.forEach(function (m) {
        if (excludedIds.indexOf(m.id_metodo_pago) !== -1) return;
        $select.append(optionForMetodo(m));
    });
}

function currentUsedMethodIds() {
    const used = [];
    $('#contenedor-pagos .pago-item').each(function () {
        const v = $(this).find('.select-metodo-pago').val();
        if (v) used.push(parseInt(v, 10));
    });
    return used;
}

function refillOtherSelects() {
    const ids = currentUsedMethodIds();
    $('#contenedor-pagos .pago-item').each(function () {
        const $sel = $(this).find('.select-metodo-pago');
        const propio = parseInt($sel.val(), 10) || 0;
        const others = $.grep(ids, function (id) { return id !== propio; });
        refillMethodSelect($sel, others);
        if (propio) $sel.val(propio);
    });
}

function agregarPagoMixto() {
    const $template = $('#template-pago-mixto')[0];
    const $row = $(document.importNode($template.content, true));
    refillMethodSelect($row.find('.select-metodo-pago'), currentUsedMethodIds());
    $('#contenedor-pagos').append($row);
    refillOtherSelects();
    syncPaymentNames();
    updatePaymentSummary();
}

function paymentLines() {
    const lines = [];
    if (currentPaymentMode === 'unico') {
        const id = parseInt($('#metodo-pago-unico').val(), 10);
        if (id) {
            lines.push({
                id_metodo_pago: id,
                tipo: $('#metodo-pago-unico option:selected').data('tipo') || '',
                monto: parseAmount($('#monto-unico').val())
            });
        }
    } else {
        $('#contenedor-pagos .pago-item').each(function () {
            const $sel = $(this).find('.select-metodo-pago');
            const id = parseInt($sel.val(), 10);
            if (!id) return;
            lines.push({
                id_metodo_pago: id,
                tipo: $sel.find('option:selected').data('tipo') || '',
                monto: parseAmount($(this).find('.pago-monto-mixto').val())
            });
        });
    }
    return lines;
}

function paymentSummary() {
    const total = parseAmount($('#formVenta').data('total'));
    let suma = 0;
    let hasCashAmount = false;

    paymentLines().forEach(function (line) {
        suma += line.monto;
        if (line.tipo === 'efectivo' && line.monto > 0) {
            hasCashAmount = true;
        }
    });

    suma = Math.round(suma * 100) / 100;
    const diff = Math.round((suma - total) * 100) / 100;
    const noMethods = metodosActivos.length === 0;
    const coverTotal = total > 0 && suma >= total;
    const excessOk = diff <= 0 || (diff > 0 && hasCashAmount);
    const canSubmit = !noMethods && coverTotal && excessOk;

    return { total, suma, diff, hasCashAmount, canSubmit, noMethods };
}

function updatePaymentSummary() {
    const s = paymentSummary();

    $('#cobro-faltante').addClass('d-none');
    $('#cobro-vuelto').addClass('d-none');
    $('#cobro-exceso-aviso').addClass('d-none');

    if (s.noMethods) {
        $('#btn_guardar_venta').prop('disabled', true);
        return;
    }

    if (s.suma < s.total) {
        $('#cobro-faltante')
            .text('Faltan ' + formatMoney(s.total - s.suma) + ' para completar el total.')
            .removeClass('d-none');
    } else if (s.diff > 0) {
        if (s.hasCashAmount) {
            $('#cobro-vuelto')
                .text('Vuelto: ' + formatMoney(s.diff))
                .removeClass('d-none');
        } else {
            $('#cobro-exceso-aviso')
                .text('El exceso sobre el total solo se admite en efectivo.')
                .removeClass('d-none');
        }
    }

    $('#btn_guardar_venta').prop('disabled', !s.canSubmit);
}

function syncPaymentNames() {
    $('#pane-pago input[name^="pagos["]').removeAttr('name');

    if (currentPaymentMode === 'unico') {
        const id = parseInt($('#metodo-pago-unico').val(), 10);
        if (id) {
            $('#monto-unico').attr('name', 'pagos[' + id + '][monto]');
        }
    } else {
        $('#contenedor-pagos .pago-item').each(function () {
            const id = parseInt($(this).find('.select-metodo-pago').val(), 10);
            if (!id) return;
            $(this).find('.pago-monto-mixto').attr('name', 'pagos[' + id + '][monto]');
        });
    }
}

function setPaymentMode(mode) {
    currentPaymentMode = mode;
    const isUnico = mode === 'unico';
    const $unico = $('#seccion-pago-unico');
    const $mixto = $('#seccion-pago-mixto');

    $('#btn-pago-unico').toggleClass('active', isUnico);
    $('#btn-pago-mixto').toggleClass('active', !isUnico);
    $('#forma_pago_unico').prop('checked', isUnico);
    $('#forma_pago_mixto').prop('checked', !isUnico);

    $unico.toggleClass('d-none', !isUnico);
    $mixto.toggleClass('d-none', isUnico);

    // La sección inactiva queda deshabilitada para que no envíe inputs al backend
    (isUnico ? $mixto : $unico).find('input, select, textarea').prop('disabled', true);
    (isUnico ? $unico : $mixto).find('input, select, textarea').prop('disabled', false);

    if (!isUnico && $('#contenedor-pagos .pago-item').length === 0) {
        agregarPagoMixto();
    }

    syncPaymentNames();
    updatePaymentSummary();
}

$(document).on('change', 'input[name="forma_pago"]', function () {
    const mode = $('input[name="forma_pago"]:checked').val() === 'mixto' ? 'mixto' : 'unico';
    setPaymentMode(mode);
    sessionStorage.setItem('pos_forma_pago', mode);
});

$('#metodo-pago-unico').on('change', function () {
    syncPaymentNames();
    updatePaymentSummary();
});

$(document).on('input', '#monto-unico', updatePaymentSummary);

$('#btn-agregar-pago').on('click', agregarPagoMixto);

$(document).on('change', '.select-metodo-pago', function () {
    refillOtherSelects();
    syncPaymentNames();
    updatePaymentSummary();
});

$(document).on('input', '.pago-monto-mixto', function () {
    syncPaymentNames();
    updatePaymentSummary();
});

$(document).on('click', '.btn-eliminar-pago', function () {
    $(this).closest('.pago-item').remove();
    refillOtherSelects();
    syncPaymentNames();
    updatePaymentSummary();
    if ($('#contenedor-pagos .pago-item').length === 0) {
        agregarPagoMixto();
    }
});

$(function () {
    const savedMode = sessionStorage.getItem('pos_forma_pago');
    setPaymentMode(savedMode === 'mixto' ? 'mixto' : 'unico');
});

// ---- Validar antes de guardar la venta ----

$('#formVenta').on('submit', function (e) {
    syncPaymentNames();

    const s = paymentSummary();
    if (!s.canSubmit) {
        e.preventDefault();
        AlertUtils.warning(
            'Atención',
            s.noMethods
                ? 'No hay métodos de pago activos. Configure al menos un método para poder cobrar.'
                : 'La suma de los pagos debe cubrir el total de la venta.'
        );
        goToStep(2);
        return;
    }

    // Limpiar sesión al confirmar la venta
    sessionStorage.removeItem('pos_client');
    sessionStorage.removeItem('pos_step');
    sessionStorage.removeItem('pos_forma_pago');
});
