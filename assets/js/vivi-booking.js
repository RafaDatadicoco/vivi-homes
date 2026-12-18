/**
 * ViVi Homes · flujo de reserva dentro de la ficha
 *   Paso 1: fechas y huéspedes  →  vivi_quote   (presupuesto en Guesty)
 *   Paso 2: desglose + formulario →  vivi_inquiry (solicitud en Guesty)
 *   Paso 3: gracias
 * Los textos viven en el HTML (.vivi-msgs) para que TranslatePress los traduzca.
 */
jQuery(function ($) {

    // ── Parámetros de campaña (utm_* y gclid) ─────────────────────────────
    // Se guardan al aterrizar en cualquier página y viajan con la solicitud.
    var CAMPAIGN_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid'];

    function captureCampaign() {
        var stored = {};
        try { stored = JSON.parse(sessionStorage.getItem('vivi_campaign') || '{}') || {}; } catch (e) {}
        try {
            var params = new URLSearchParams(window.location.search);
            var changed = false;
            CAMPAIGN_KEYS.forEach(function (k) {
                var v = params.get(k);
                if (v) { stored[k] = String(v).substring(0, 200); changed = true; }
            });
            if (changed) sessionStorage.setItem('vivi_campaign', JSON.stringify(stored));
        } catch (e) {}
        return stored;
    }
    var campaign = captureCampaign();

    // ── Página de gracias: lanzar aquí el evento de conversión ─────────────
    // Se guarda antes de cambiar de página y se envía al llegar, para que no se pierda.
    try {
        var doneRaw = sessionStorage.getItem('vivi_booking_done');
        if (doneRaw) {
            sessionStorage.removeItem('vivi_booking_done');
            var done = JSON.parse(doneRaw);
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({
                event:      'vivi_booking_request',
                listing_id: done.listing_id,
                value:      done.value,
                currency:   done.currency
            });
        }
    } catch (e) {}

    // ── Servicios: botón "Show all" ───────────────────────────────────────
    $(document).on('click', '.vivi-amenities-toggle', function () {
        $(this).closest('.vivi-section-amenities').toggleClass('is-expanded');
    });

    // ── Reseñas: botón "Show all reviews" ─────────────────────────────────
    $(document).on('click', '.vivi-reviews-toggle', function () {
        $(this).closest('.vivi-section-reviews').toggleClass('is-expanded');
    });

    var $box = $('#vivi-booking-box');
    if (!$box.length) return;

    // Cambio de página (aparte para poder probarlo)
    window.viviNavigate = window.viviNavigate || function (url) { window.location.href = url; };

    // Si la ficha está en /es/, /nl/ o /de/, la página de gracias también
    function localizedUrl(url) {
        var m = window.location.pathname.match(/^\/(es|nl|de)(\/|$)/);
        if (!m) return url;
        try {
            var u = new URL(url, window.location.origin);
            if (!/^\/(es|nl|de)(\/|$)/.test(u.pathname)) u.pathname = '/' + m[1] + u.pathname;
            return u.toString();
        } catch (e) { return url; }
    }

    var state = null;   // presupuesto activo

    // ── Utilidades ────────────────────────────────────────────────────────
    function msg(key) {
        return $.trim($box.find('.vivi-msgs [data-key="' + key + '"]').text());
    }

    var locale = (document.documentElement.lang || 'en').replace('_', '-');

    function money(value, currency) {
        try {
            return new Intl.NumberFormat(locale, { style: 'currency', currency: currency || 'EUR' }).format(value);
        } catch (e) {
            return (currency || 'EUR') + ' ' + Number(value).toFixed(2);
        }
    }

    function fmtDate(iso) {
        try {
            return new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric' })
                .format(new Date(iso + 'T00:00:00'));
        } catch (e) {
            return iso;
        }
    }

    function showStep(n) {
        $box.find('.vivi-step').removeClass('active');
        $box.find('.vivi-step-' + n).addClass('active');
        hideError();
        if (window.innerWidth < 960 && $box[0].scrollIntoView) {
            $box[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function hideError() {
        $('#vivi-booking-error').prop('hidden', true).empty();
    }

    function setBusy($btn, key, on) {
        if (on) {
            $btn.data('label', $btn.text()).text(msg(key)).prop('disabled', true);
        } else {
            $btn.text($btn.data('label') || $btn.text()).prop('disabled', false);
        }
    }

    function getSearch() {
        return {
            checkIn:  $('#vivi-book-checkin').val() || '',
            checkOut: $('#vivi-book-checkout').val() || '',
            adults:   parseInt($('#vivi-book-adults').val(), 10) || 1,
            kids:     parseInt($('#vivi-book-kids').val(), 10) || 0,
            infants:  parseInt($('#vivi-book-infants').val(), 10) || 0,
            pets:     parseInt($('#vivi-book-pets').val(), 10) || 0
        };
    }

    // Enlace de emergencia al motor de reservas de Guesty (si algo falla)
    function fallbackUrl() {
        var m = window.location.pathname.match(/^\/(es|nl|de|en)(\/|$)/);
        var lang = m ? m[1] : 'en';
        var s = getSearch();
        return $box.data('fallback') + lang + '/properties/' + $box.data('listing')
            + '?checkIn=' + encodeURIComponent(s.checkIn)
            + '&checkOut=' + encodeURIComponent(s.checkOut)
            + '&adults=' + s.adults + '&kids=' + s.kids + '&infants=' + s.infants + '&pets=' + s.pets;
    }

    function showError(code, detail) {
        var $err = $('#vivi-booking-error').empty().text(msg(code) || msg('quote_failed'));
        if (['quote_failed', 'network', 'inquiry_failed'].indexOf(code) !== -1) {
            $('<div/>').append(
                $('<a/>', {
                    href: fallbackUrl(), target: '_blank', rel: 'noopener',
                    'class': 'vivi-fallback-link', text: msg('fallback')
                })
            ).appendTo($err);
        }
        $err.prop('hidden', false);
        if (detail && window.console) console.error('ViVi booking:', detail);
    }

    // ── Pintar el desglose ────────────────────────────────────────────────
    function renderSummary(data, s) {
        var p = data.plan;
        var c = data.coupon && data.coupon.applied ? { code: data.coupon.code, discount: data.coupon.discount } : null;
        state = {
            quoteId:    data.quoteId,
            ratePlanId: p.ratePlanId,
            expiresAt:  data.expiresAt ? Date.parse(data.expiresAt) : 0,
            total:      p.total,
            currency:   p.currency,
            plan:       p,
            search:     s,
            coupon:     c
        };
        paintSummary();
        paintCoupon();
    }

    // ── Código de descuento ───────────────────────────────────────────────
    function couponMsg(text, kind) {
        $('#vivi-coupon-msg').text(text || '').attr('data-kind', kind || '').prop('hidden', !text);
    }

    function paintCoupon() {
        var c = state && state.coupon;
        $('#vivi-coupon-toggle').prop('hidden', !!c);
        $('#vivi-coupon-form').prop('hidden', true);
        if (c) {
            $('#vivi-coupon-msg').empty()
                .append($('<span/>').text(msg('coupon_applied') + ' '))
                .append($('<strong/>').text(c.code))
                .append(' ')
                .append($('<button type="button" class="vivi-coupon-remove"/>').text(msg('coupon_remove')))
                .attr('data-kind', 'ok').prop('hidden', false);
        } else {
            $('#vivi-coupon-input').val('');
        }
    }

    // Pide un presupuesto nuevo, con o sin código. Devuelve la respuesta ya procesada.
    function requestQuote(code, $btn, busyKey, onDone) {
        var s = state.search;
        setBusy($btn, busyKey, true);
        $.post(viviAjax.ajaxurl, $.extend({ action: 'vivi_quote', listing: $box.data('listing'), coupon: code || '' }, s))
            .done(function (res) {
                if (res && res.success) { onDone(res.data, s); }
                else {
                    var d = (res && res.data) || {};
                    showError(d.code || 'quote_failed', d.detail);
                }
            })
            .fail(function () { showError('network'); })
            .always(function () { setBusy($btn, busyKey, false); });
    }

    $('#vivi-coupon-toggle').on('click', function () {
        couponMsg('');
        $('#vivi-coupon-form').prop('hidden', false);
        $('#vivi-coupon-input').trigger('focus');
    });

    $('#vivi-coupon-input').on('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); $('#vivi-coupon-apply').trigger('click'); }
    });

    $('#vivi-coupon-apply').on('click', function () {
        if (!state) return;
        hideError();
        var code = $.trim($('#vivi-coupon-input').val()).toUpperCase();
        if (!code) return couponMsg(msg('coupon_enter'), 'err');
        requestQuote(code, $(this), 'checking', function (data, s) {
            if (data.coupon && data.coupon.applied) {
                renderSummary(data, s);
            } else {
                couponMsg(msg('coupon_invalid'), 'err');   // el presupuesto de antes sigue valiendo
            }
        });
    });

    // Quitar el código: se vuelve a pedir el presupuesto normal
    $(document).on('click', '.vivi-coupon-remove', function () {
        if (!state) return;
        hideError();
        requestQuote('', $(this), 'checking', function (data, s) { renderSummary(data, s); couponMsg(''); });
    });

    // ¿Hay que enseñar los importes en otra moneda? Solo si el presupuesto está en
    // euros y el huésped eligió otra. El importe real siempre es el de Guesty, en EUR.
    function displayCurrency(p) {
        if (p.currency === 'EUR' && window.ViviCurrency) {
            var c = window.ViviCurrency.get();
            if (c !== 'EUR') return c;
        }
        return null;
    }

    function paintSummary() {
        if (!state || !state.plan) return;
        var p = state.plan, s = state.search;
        var conv = displayCurrency(p);

        function show(amount) {
            return conv ? window.ViviCurrency.format(amount, { currency: conv, decimals: 2 })
                        : money(amount, p.currency);
        }

        $('#vivi-sum-checkin').text(fmtDate(s.checkIn));
        $('#vivi-sum-checkout').text(fmtDate(s.checkOut));
        $('#vivi-sum-nights').text(p.nights + ' ' + msg(p.nights === 1 ? 'night' : 'nights'));
        $('#vivi-sum-guests').text(s.adults + s.kids);

        $('#vivi-sum-accommodation').text(show(p.accommodation));

        var $items = $('#vivi-sum-items').empty();
        if (p.items && p.items.length) {
            p.items.forEach(function (it) {
                $('<div class="vivi-sum-row vivi-sum-sub"/>')
                    .append($('<span/>').text(it.title))
                    .append($('<span/>').text(show(it.amount)))
                    .appendTo($items);
            });
        } else if (p.fees > 0) {
            $('<div class="vivi-sum-row vivi-sum-sub"/>')
                .append($('<span/>').text(msg('fees')))
                .append($('<span/>').text(show(p.fees)))
                .appendTo($items);
        }

        $('#vivi-sum-taxes-row').toggle(p.taxes > 0);
        $('#vivi-sum-taxes').text(show(p.taxes));
        $('#vivi-sum-total').text((conv ? '≈ ' : '') + show(p.total));

        var c = state.coupon;
        $('#vivi-sum-saving').prop('hidden', !c);
        if (c) {
            $('#vivi-sum-saving-label').text(msg('coupon_save') + ' (' + c.code + ')');
            $('#vivi-sum-saving-amount').text((conv ? '≈ ' : '') + show(c.discount));
        }

        // Importe real en euros y aviso, solo cuando se muestra otra moneda
        $('#vivi-sum-eur').prop('hidden', !conv);
        $('#vivi-sum-eur-total').text(money(p.total, p.currency));

        var policy = p.cancellation ? p.cancellation.charAt(0).toUpperCase() + p.cancellation.slice(1) : '';
        $('#vivi-sum-cancel').text(policy);
        $('#vivi-sum-cancel-wrap').prop('hidden', !policy);
    }

    // Si el huésped cambia de moneda con el desglose abierto, se repinta al momento
    $(document).on('vivi:currency', function () { paintSummary(); });

    // ── Paso 1 → pedir presupuesto ────────────────────────────────────────
    $('#vivi-quote-btn').on('click', function () {
        hideError();
        var s = getSearch();
        if (!s.checkIn || !s.checkOut) return showError('dates_required');
        if (s.checkOut <= s.checkIn)   return showError('dates');

        var $btn = $(this);
        setBusy($btn, 'checking', true);

        // Si ya había un código aplicado y se cambian las fechas, se intenta mantener
        var keep = state && state.coupon ? state.coupon.code : '';

        $.post(viviAjax.ajaxurl, $.extend({ action: 'vivi_quote', listing: $box.data('listing'), coupon: keep }, s))
            .done(function (res) {
                if (res && res.success) {
                    renderSummary(res.data, s);
                    showStep(2);
                    if (keep && !(res.data.coupon && res.data.coupon.applied)) couponMsg(msg('coupon_invalid'), 'err');
                } else {
                    var d = (res && res.data) || {};
                    showError(d.code || 'quote_failed', d.detail);
                }
            })
            .fail(function () { showError('network'); })
            .always(function () { setBusy($btn, 'checking', false); });
    });

    $('#vivi-back-btn').on('click', function () { showStep(1); });

    // ── Paso 2 → enviar la solicitud ──────────────────────────────────────
    $box.on('submit', '#vivi-inquiry-form', function (e) {
        e.preventDefault();
        hideError();
        if (!state) return showStep(1);

        if (state.expiresAt && Date.now() > state.expiresAt) {
            showStep(1);
            return showError('expired');
        }

        var $f = $(this);
        var first = $.trim($f.find('[name=firstName]').val());
        var last  = $.trim($f.find('[name=lastName]').val());
        var email = $.trim($f.find('[name=email]').val());
        var phone = $.trim($f.find('[name=phone]').val()).replace(/[^\d+]/g, '');
        if (phone.indexOf('00') === 0) phone = '+' + phone.slice(2);

        if (!first || !last)                         return showError('required');
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showError('email');
        if (!/^\+\d{7,15}$/.test(phone))             return showError('phone');
        if (!$f.find('[name=privacy]').is(':checked')) return showError('privacy');

        var s = state.search;
        var payload = $.extend({
            action:       'vivi_inquiry',
            quoteId:      state.quoteId,
            ratePlanId:   state.ratePlanId,
            firstName:    first,
            lastName:     last,
            email:        email,
            phone:        phone,
            message:      $f.find('[name=message]').val(),
            privacy:      '1',
            promo:        $f.find('[name=promo]').is(':checked') ? '1' : '',
            coupon:       state.coupon ? state.coupon.code : '',
            website:      $f.find('[name=website]').val(),
            listingTitle: $box.data('title'),
            checkIn:      s.checkIn,
            checkOut:     s.checkOut,
            adults:       s.adults,
            kids:         s.kids,
            infants:      s.infants
        }, campaign);

        // Qué vio el huésped, para que el equipo sepa qué expectativa tiene (solo informativo)
        var seen = displayCurrency(state.plan);
        if (seen) {
            payload.displayCurrency = seen;
            payload.displayTotal    = Math.round(window.ViviCurrency.convert(state.plan.total, seen) * 100) / 100;
        }

        var $btn = $('#vivi-submit-btn');
        setBusy($btn, 'sending', true);

        $.post(viviAjax.ajaxurl, payload)
            .done(function (res) {
                if (res && res.success) {
                    var conversion = {
                        listing_id: $box.data('listing'),
                        value:      state.total,
                        currency:   state.currency
                    };
                    var thanksUrl = $box.data('thanks');
                    state = null;
                    $f[0].reset();

                    if (thanksUrl) {
                        // Página de gracias propia: el evento se envía allí
                        try { sessionStorage.setItem('vivi_booking_done', JSON.stringify(conversion)); } catch (e) {}
                        window.viviNavigate(localizedUrl(String(thanksUrl)));
                    } else {
                        // Sin página de gracias: se muestra dentro de la ficha
                        window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push($.extend({ event: 'vivi_booking_request' }, conversion));
                        showStep(3);
                    }
                } else {
                    var d = (res && res.data) || {};
                    showError(d.code || 'inquiry_failed', d.detail);
                }
            })
            .fail(function () { showError('network'); })
            .always(function () { setBusy($btn, 'sending', false); });
    });
});