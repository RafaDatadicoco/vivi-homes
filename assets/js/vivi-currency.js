/**
 * ViVi Homes · selector de moneda (solo para mostrar)
 *
 * Los precios de Guesty llegan en euros. Aquí se convierten a la moneda elegida
 * únicamente para que el visitante se oriente: el importe real siempre es en EUR.
 * Si no hay tasas de cambio fiables, no se hace nada y todo queda en euros.
 */
jQuery(function ($) {

    var rates  = (typeof viviAjax !== 'undefined' && viviAjax.rates && !$.isArray(viviAjax.rates)) ? viviAjax.rates : {};
    var locale = (document.documentElement.lang || 'en').replace('_', '-');
    var KEY    = 'vivi_currency';

    function stored() {
        try { return localStorage.getItem(KEY); } catch (e) { return null; }
    }

    function rate(code) {
        if (code === 'EUR') return 1;
        var r = parseFloat(rates[code]);
        return r > 0 ? r : 0;
    }

    // Moneda activa: la elegida, si tenemos su tasa; si no, euros
    function get() {
        var c = stored() || 'EUR';
        return rate(c) ? c : 'EUR';
    }

    function convert(eur, code) {
        return eur * rate(code || get());
    }

    function format(eur, opts) {
        opts = opts || {};
        var code     = opts.currency || get();
        var decimals = opts.decimals == null ? 0 : opts.decimals;
        var value    = convert(eur, code);
        try {
            return new Intl.NumberFormat(locale, {
                style: 'currency', currency: code,
                minimumFractionDigits: decimals, maximumFractionDigits: decimals
            }).format(value);
        } catch (e) {
            return code + ' ' + value.toFixed(decimals);
        }
    }

    // API para otros scripts (por ejemplo, el desglose del formulario de reserva)
    window.ViviCurrency = { get: get, rate: rate, convert: convert, format: format };

    // Precios de tarjetas y fichas: llevan el importe en euros en data-eur
    function apply() {
        var code = get();
        $('[data-eur]').each(function () {
            var $el = $(this);
            if ($el.data('viviOrig') === undefined) $el.data('viviOrig', $el.text());

            var eur = parseFloat($el.attr('data-eur'));
            if (code === 'EUR' || isNaN(eur)) {
                $el.text($el.data('viviOrig'));
            } else {
                $el.text('≈ ' + format(eur, { currency: code, decimals: 0 }));
            }
        });
        $('.vivi-currency-select').val(code);
    }

    // Sin tasas no se ofrece el selector
    if (!Object.keys(rates).length) {
        $('.vivi-currency-wrap').hide();
    }

    function updateEurNotice() {
        var isEur = (get() === 'EUR');
        // Paso 1: aviso bajo "You won't be charged"
        $('#vivi-eur-notice').prop('hidden', isEur);
    }

    $(document).on('change', '.vivi-currency-select', function () {
        try { localStorage.setItem(KEY, $(this).val()); } catch (e) {}
        apply();
        updateEurNotice();
        $(document).trigger('vivi:currency');
    });

    apply();
    updateEurNotice();
});