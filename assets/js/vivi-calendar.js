/**
 * ViVi Homes · calendario de disponibilidad de la ficha
 *
 * Calendario de rango (flatpickr, alojado en el propio plugin) que tacha los días
 * ocupados, como el motor de reservas de Guesty. Reglas:
 *  - Llegada: la noche de ese día debe estar libre y no estar cerrado a llegadas.
 *  - Salida: puede ser el primer día ocupado (el huésped se va por la mañana),
 *    respetando la estancia mínima y los días cerrados a salidas.
 * Un aviso bajo el calendario dice siempre qué toca hacer y cuál es la estancia mínima.
 * Si la disponibilidad no carga, el calendario sigue funcionando sin tachados;
 * el presupuesto vuelve a comprobar todo con Guesty.
 */
jQuery(function ($) {

    var $input = $('#vivi-dates');
    if (!$input.length) return;

    var $in  = $('#vivi-book-checkin');
    var $out = $('#vivi-book-checkout');
    var $box = $('#vivi-booking-box');

    // Si el calendario no carga, se usan fechas normales del navegador
    if (typeof window.flatpickr === 'undefined') {
        $input.hide();
        $in.add($out).attr('type', 'date');
        return;
    }

    // ── Textos (viven en el HTML para que TranslatePress los traduzca) ────
    var FALLBACK = {
        min_stay: 'Minimum stay', night: 'night', nights: 'nights',
        select_checkin: 'Select your check-in date', select_checkout: 'Select your check-out date',
        earliest_checkout: 'Earliest check-out', too_short: 'Minimum stay for this arrival date:',
        range_blocked: 'That stay includes days that are already booked.',
        no_checkout_day: 'Check-out is not possible on that day.',
        no_checkin_day: 'Check-in is not possible on that day.', clear_dates: 'Clear dates'
    };
    function msg(key) {
        var t = $.trim($box.find('.vivi-msgs [data-key="' + key + '"]').text());
        return t || FALLBACK[key] || '';
    }
    function nightsWord(n) { return n + ' ' + msg(n === 1 ? 'night' : 'nights'); }

    // ── Fechas ────────────────────────────────────────────────────────────
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function fromIso(s) { var p = String(s).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
    function addDays(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }

    var now   = new Date();
    var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());

    // ── Disponibilidad (llega por AJAX) ───────────────────────────────────
    var cal = { blocked: {}, cta: {}, ctd: {}, min: {}, last: null };
    var limitCache = {};

    // Estancia mínima de la propiedad (la que se ve en Guesty). Es solo el punto de partida: el
    // calendario la sustituye día a día (estrategia de precios, fechas especiales...), así que en
    // cuanto llegan sus datos manda el que usa el calendario ("habitual").
    var baseMin  = parseInt($box.data('minNights'), 10) || 0;
    var habitual = baseMin;

    function nightFree(d) { return !cal.blocked[iso(d)]; }

    // Mínimo de noches si se llega ese día
    function minFor(d) {
        var n = cal.min[iso(d)];
        return n ? n : (habitual || 1);
    }

    // Para una llegada s: primera salida posible y última (el primer día ocupado)
    function limits(s) {
        var key = iso(s);
        if (limitCache[key]) return limitCache[key];

        var horizon = cal.last ? addDays(cal.last, 1) : addDays(s, 365);
        var maxEnd  = null;

        for (var d = addDays(s, 1); d <= horizon; d = addDays(d, 1)) {
            if (!nightFree(d)) { maxEnd = d; break; }
        }
        limitCache[key] = { minEnd: addDays(s, Math.max(1, minFor(s))), maxEnd: maxEnd || horizon };
        return limitCache[key];
    }

    function validStart(d) {
        if (d < today) return false;
        if (cal.last && d > cal.last) return false;
        if (!nightFree(d) || cal.cta[iso(d)]) return false;
        var lim = limits(d);
        return lim.minEnd <= lim.maxEnd;   // cabe al menos la estancia mínima
    }

    function validEnd(s, d) {
        var lim = limits(s);
        return d >= lim.minEnd && d <= lim.maxEnd && !cal.ctd[iso(d)];
    }

    // ── Estado de la selección ────────────────────────────────────────────
    var phase = 'start';   // 'start' | 'end' | 'done'
    var start = null;
    var fp    = null;
    var $hint = $('<div class="vivi-cal-hint" aria-live="polite"/>');

    // Qué días no se pueden pulsar. En la fase de salida, los días entre la
    // llegada y la salida elegida deben estar libres: flatpickr no deja
    // seleccionar rangos que contengan días deshabilitados.
    function isDisabled(date) {
        if (phase === 'end' && start) {
            if (date < start)  return !validStart(date);
            if (+date === +start) return false;
            return !nightFree(date) && +date !== +limits(start).maxEnd;
        }
        return !validStart(date);
    }

    function setHidden(a, b) { $in.val(a); $out.val(b); }

    // ── Nota fija bajo el campo de fechas ─────────────────────────────────
    // La plantilla la pinta con el mínimo de la propiedad; al llegar los datos del calendario se
    // corrige (o se crea si la propiedad no tenía mínimo pero el calendario sí lo pide).
    function updateNote() {
        var $note = $box.find('.vivi-min-note');
        if (habitual > 1) {
            if (!$note.length) $note = $('<p class="vivi-min-note"/>').insertAfter($out);
            $note.empty()
                 .append(document.createTextNode(msg('min_stay') + ': '))
                 .append($('<strong/>').text(habitual))
                 .append(document.createTextNode(' ' + msg('nights')));
        } else {
            $note.remove();
        }
    }

    // ── Aviso bajo el calendario ──────────────────────────────────────────
    function showHint(text, isError) {
        $hint.text(text || '').toggleClass('is-error', !!isError);
    }

    function refreshHint(inst) {
        var parts = [];
        if (phase === 'end' && start) {
            var n = minFor(start);
            parts.push(msg('select_checkout'));
            if (n > 1) {
                parts.push(msg('min_stay') + ': ' + nightsWord(n));
                parts.push(msg('earliest_checkout') + ': ' + inst.formatDate(limits(start).minEnd, 'j M Y'));
            }
        } else if (phase === 'done') {
            return showHint('');
        } else {
            parts.push(msg('select_checkin'));
            if (habitual > 1) parts.push(msg('min_stay') + ': ' + nightsWord(habitual));
        }
        showHint(parts.join(' · '));
    }

    // Llegada elegida: solo cambia de fase. No se vuelve a colocar la selección porque
    // flatpickr ya la tiene, y colocarla de nuevo (setDate) movía la vista al mes de esa
    // fecha: pulsabas un día del mes de la derecha y el calendario avanzaba un mes.
    function arrivalChosen(inst, date) {
        start = date;
        phase = 'end';
        setHidden('', '');
        inst.redraw();
        refreshHint(inst);
    }

    // Dejar solo una llegada cuando había dos fechas, sin mover la vista
    function reselect(inst, date) {
        var y = inst.currentYear, m = inst.currentMonth;
        start = date;
        phase = 'end';
        setHidden('', '');
        inst.setDate([date], false);
        inst.jumpToDate(new Date(y, m, 1));   // setDate lleva la vista a la fecha: se devuelve donde estaba
        refreshHint(inst);
    }

    // Por qué no vale esa salida (para explicarlo en vez de ignorarla en silencio)
    function whyNotEnd(s, c) {
        var lim = limits(s);
        if (c > s && c < lim.minEnd) return msg('too_short') + ' ' + nightsWord(minFor(s));
        if (c > lim.maxEnd)          return msg('range_blocked');
        if (cal.ctd[iso(c)])         return msg('no_checkout_day');
        return msg('select_checkout');
    }

    function onChange(sel, str, inst) {
        if (sel.length === 0) {
            phase = 'start'; start = null; setHidden('', ''); inst.redraw(); refreshHint(inst);
            return;
        }
        if (sel.length === 1) {
            arrivalChosen(inst, sel[0]);
            return;
        }

        // Dos fechas: la recién pulsada es la que no es la llegada actual
        var c = (start && iso(sel[0]) === iso(start)) ? sel[1] : sel[0];

        if (start && validEnd(start, c)) {
            phase = 'done';
            setHidden(iso(start), iso(c));
            refreshHint(inst);
            inst.close();
        } else if (start && iso(c) === iso(start)) {
            reselect(inst, start);
        } else if (c < start && validStart(c)) {
            reselect(inst, c);
        } else {
            // Día no válido como salida: se mantiene la llegada y se explica por qué
            var why = whyNotEnd(start, c);
            reselect(inst, start);
            showHint(why, true);
        }
    }

    function onDayCreate(dObj, dStr, inst, el) {
        var d = el.dateObj;
        if (!d || d < today) return;

        var key      = iso(d);
        var disabled = el.classList.contains('flatpickr-disabled');

        // Tachado: día ocupado que no se puede pulsar
        if (disabled && cal.blocked[key]) {
            el.classList.add('vivi-blocked');
        }

        // Gris: día pulsable por flatpickr pero que no sirve como salida
        if (phase === 'end' && start && !disabled && d > start && !validEnd(start, d)) {
            el.classList.add('vivi-nopick');
            if (d < limits(start).minEnd)  el.title = msg('min_stay') + ': ' + nightsWord(minFor(start));
            else if (cal.ctd[key])         el.title = msg('no_checkout_day');
        }

        // Llegada imposible: se explica al pasar el ratón
        if (disabled && phase !== 'end' && !cal.blocked[key]) {
            if (cal.cta[key])        el.title = msg('no_checkin_day');
            else if (nightFree(d))   el.title = msg('min_stay') + ': ' + nightsWord(minFor(d));
        }
    }

    // ── Idioma según la URL (/es/, /nl/, /de/) ────────────────────────────
    var m = window.location.pathname.match(/^\/(es|nl|de)(\/|$)/);
    var base = (m && window.flatpickr.l10ns[m[1]]) || window.flatpickr.l10ns.default;
    var locale = $.extend({}, base, { rangeSeparator: ' → ' });

    // ── Calendario ────────────────────────────────────────────────────────
    fp = window.flatpickr($input[0], {
        mode:          'range',
        dateFormat:    'j M Y',
        minDate:       today,
        locale:        locale,
        showMonths:    window.innerWidth >= 720 ? 2 : 1,
        disableMobile: true,
        position:      'below right',
        disable:       [ isDisabled ],
        onDayCreate:   onDayCreate,
        onChange:      onChange,
        onReady: function (sel, str, inst) {
            var $footer = $('<div class="vivi-cal-footer"/>').append($hint);
            $('<button type="button" class="vivi-cal-clear"/>').text(msg('clear_dates')).on('click', function () {
                phase = 'start'; start = null;
                setHidden('', '');
                inst.clear();
                inst.redraw();
                refreshHint(inst);
            }).appendTo($footer);
            inst.calendarContainer.appendChild($footer[0]);
            refreshHint(inst);
        }
    });

    // ── Cargar disponibilidad ─────────────────────────────────────────────
    var listing = $box.data('listing');

    if (listing && typeof viviAjax !== 'undefined') {
        $.post(viviAjax.ajaxurl, { action: 'vivi_calendar', listing: listing })
            .done(function (res) {
                if (!res || !res.success) return;
                var data = res.data || {};
                $.each(data.blocked || [], function (i, d) { cal.blocked[d] = true; });
                $.each(data.cta     || [], function (i, d) { cal.cta[d]     = true; });
                $.each(data.ctd     || [], function (i, d) { cal.ctd[d]     = true; });
                $.each(data.min     || {}, function (d, n) { cal.min[d]     = n; });
                cal.last = data.to ? fromIso(data.to) : null;
                if (data.base_min > 0) habitual = parseInt(data.base_min, 10);   // manda el calendario
                limitCache = {};
                if (cal.last) fp.set('maxDate', addDays(cal.last, 1));
                fp.redraw();
                updateNote();
                refreshHint(fp);
            })
            .fail(function () { /* sin tachados: el presupuesto comprueba todo igualmente */ });
    }
});