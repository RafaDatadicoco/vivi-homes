jQuery(function($) {

    // ── BUSCADOR — redirige a property_new con parámetros ────────────────
    $('#vivi-search-trigger').on('click', function() {
        var city     = $('#vivi-city').val();
        var checkIn  = $('#vivi-checkin').val();
        var checkOut = $('#vivi-checkout').val();
        var guests   = $('#vivi-guests').val();
        var name     = $.trim($('#vivi-name').val() || '');
        var stay     = $('#vivi-stay').val() || '';
        var pool     = $('#vivi-pool').is(':checked');

        // Validación básica de fechas
        if (checkIn && checkOut && checkIn >= checkOut) {
            alert('La fecha de salida debe ser posterior a la llegada.');
            return;
        }

        // Media estancia: esas propiedades exigen meses, así que unas fechas de pocas noches
        // dejarían los resultados vacíos. Si el rango es corto, no se envían las fechas.
        if (stay === 'mid' && checkIn && checkOut) {
            var nights = Math.round((new Date(checkOut) - new Date(checkIn)) / 86400000);
            if (!(nights >= (parseInt(viviAjax.midMinNights, 10) || 28))) { checkIn = ''; checkOut = ''; }
        }

        // Construir URL de destino con parámetros
        var baseUrl = viviAjax.resultsUrl;
        var params  = [];
        if (name)  params.push('q='    + encodeURIComponent(name));
        if (stay)  params.push('stay=' + encodeURIComponent(stay));
        if (pool)  params.push('pool=1');
        if (city)     params.push('city='     + encodeURIComponent(city));
        if (checkIn)  params.push('checkIn='  + encodeURIComponent(checkIn));
        if (checkOut) params.push('checkOut=' + encodeURIComponent(checkOut));
        if (guests)   params.push('guests='   + encodeURIComponent(guests));

        var url = baseUrl + (params.length ? '?' + params.join('&') : '');
        window.location.href = url;
    });

    // Enter en el campo de nombre = buscar
    $('#vivi-name').on('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) { e.preventDefault(); $('#vivi-search-trigger').trigger('click'); }
    });

    // ── SINCRONIZAR FECHAS ENTRE BUSCADOR Y FICHA ─────────────────────────
    $('#vivi-checkin').on('change', function() {
        var val = $(this).val();
        $('#vivi-book-checkin').val(val);
        // La salida mínima es el día siguiente a la llegada
        if (val) {
            var nextDay = new Date(val);
            nextDay.setDate(nextDay.getDate() + 1);
            var nextStr = nextDay.toISOString().split('T')[0];
            $('#vivi-checkout').attr('min', nextStr);
            $('#vivi-book-checkout').attr('min', nextStr);
        }
    });

    $('#vivi-checkout').on('change', function() {
        $('#vivi-book-checkout').val($(this).val());
    });

    $('#vivi-guests').on('change', function() {
        $('#vivi-book-guests').val($(this).val());
    });

    // ── CONTADOR DE HUÉSPEDES ESTILO GUESTY (Adults / Kids / Infants / Pets) ─
    var viviCounts = { adults: 1, kids: 0, infants: 0, pets: 0 };

    function viviUpdateGuestsSummary() {
        var total = viviCounts.adults + viviCounts.kids;
        var parts = [];
        parts.push(total + (total === 1 ? ' guest' : ' guests'));
        if (viviCounts.infants) parts.push(viviCounts.infants + ' infant' + (viviCounts.infants > 1 ? 's' : ''));
        if (viviCounts.pets)    parts.push(viviCounts.pets + ' pet' + (viviCounts.pets > 1 ? 's' : ''));
        $('#vivi-guests-summary').text(parts.join(', '));

        $('#vivi-book-guests').val(total);
        $('#vivi-book-adults').val(viviCounts.adults);
        $('#vivi-book-kids').val(viviCounts.kids);
        $('#vivi-book-infants').val(viviCounts.infants);
        $('#vivi-book-pets').val(viviCounts.pets);
    }

    $('#vivi-guests-trigger').on('click', function(e) {
        e.stopPropagation();
        $('#vivi-guests-panel').toggleClass('open');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.vivi-guests-field').length) {
            $('#vivi-guests-panel').removeClass('open');
        }
    });

    $('.vivi-count-btn').on('click', function() {
        var target = $(this).data('target');
        var op     = $(this).data('op');
        var min    = (target === 'adults') ? 1 : 0;

        if (op === '+') {
            viviCounts[target]++;
        } else if (viviCounts[target] > min) {
            viviCounts[target]--;
        }

        $('#vivi-count-' + target).text(viviCounts[target]);
        viviUpdateGuestsSummary();
    });

    viviUpdateGuestsSummary();


    // ── BOTÓN RESERVAR ────────────────────────────────────────────────────
    $('#vivi-book-btn').on('click', function() {
        var checkIn  = $('#vivi-book-checkin').val();
        var checkOut = $('#vivi-book-checkout').val();
        var adults   = $('#vivi-book-adults').val()  || 1;
        var kids     = $('#vivi-book-kids').val()    || 0;
        var infants  = $('#vivi-book-infants').val() || 0;
        var pets     = $('#vivi-book-pets').val()    || 0;
        var id       = $(this).data('id');

        if (!checkIn || !checkOut) {
            alert('Please select check-in and check-out dates.');
            return;
        }
        if (checkIn >= checkOut) {
            alert('Check-out date must be after check-in.');
            return;
        }

        // En producción aquí irá la llamada al Reservation Quote de Guesty
        // Por ahora redirige al Booking Engine de Guesty con los parámetros
        // Idioma del sitio según el prefijo de la URL (TranslatePress): /nl/, /es/, /de/
        var supportedLangs = ['en', 'es', 'nl', 'de'];
        var langMatch = window.location.pathname.match(/^\/(es|nl|de|en)(\/|$)/);
        var lang = (langMatch && supportedLangs.indexOf(langMatch[1]) !== -1) ? langMatch[1] : 'en';

        var bookingUrl = 'https://viviholidayhomes.guestybookings.com/' + lang + '/properties/' + id
            + '?checkIn=' + checkIn
            + '&checkOut=' + checkOut
            + '&adults=' + adults
            + '&kids=' + kids
            + '&infants=' + infants
            + '&pets=' + pets;

        window.open(bookingUrl, '_blank');
    });

    // ── RESEÑAS DE GOOGLE ([vivi_google_reviews]): "Read more" solo en las que no caben ─────────────
    function viviGcardMore() {
        $('.vivi-gcard').each(function() {
            var t = this.querySelector('.vivi-gcard-text'), b = this.querySelector('.vivi-gcard-more');
            if (!t || !b || $(this).hasClass('is-open')) return;
            b.hidden = !(t.scrollHeight > t.clientHeight + 2);
        });
    }
    viviGcardMore();
    $(window).on('load resize', viviGcardMore);
    $(document).on('click', '.vivi-gcard-more', function() {
        var $c = $(this).closest('.vivi-gcard'), open = !$c.hasClass('is-open');
        $c.toggleClass('is-open', open);
        $(this).text(open ? $(this).attr('data-less') : $(this).attr('data-more'));
        if (!open) viviGcardMore();
    });

    // ── SLIDER ([vivi_slider]) ────────────────────────────────────────────────
    // Flechas: avanzan una tarjeta. Con autoplay (por defecto) el carrusel avanza solo, una tarjeta cada
    // pocos segundos, y vuelve al principio sin saltos: se añaden copias de las primeras tarjetas al final
    // y, al llegar a ellas, se salta sin que se note al principio de verdad. Se para al pasar el ratón,
    // al tocarlo, al usar el teclado, cuando no se ve en pantalla y si la persona tiene activado
    // "reducir movimiento". Sin autoplay (autoplay="0") se comporta como siempre.
    $('.vivi-slider').each(function() {
        var $s = $(this), track = $s.find('.vivi-slider-track')[0];
        var $prev = $s.find('.vivi-slider-prev'), $next = $s.find('.vivi-slider-next');
        if (!track) return;

        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var auto   = String($s.attr('data-autoplay')) !== '0' && !reduce;
        var delay  = Math.max(1500, (parseFloat($s.attr('data-speed')) || 4) * 1000);
        var items  = [].slice.call(track.querySelectorAll('.vivi-slider-item'));
        var clones = [], loopW = 0, timer = null, paused = false, touching = false, inView = true;

        function gap() { return parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 0; }
        function step() {
            var item = track.querySelector('.vivi-slider-item');
            if (!item) return track.clientWidth;
            return item.getBoundingClientRect().width + gap();
        }
        function visible() { return Math.max(1, track.clientWidth / step()); }

        // Copias de las primeras tarjetas al final (solo si hay más tarjetas de las que caben)
        function buildLoop() {
            clones.forEach(function(c) { if (c.parentNode) c.parentNode.removeChild(c); });
            clones = []; loopW = 0;
            if (!auto || items.length < 2 || items.length <= Math.floor(visible() + 0.01)) return;
            var n = Math.min(items.length, Math.ceil(visible()) + 1);
            for (var i = 0; i < n; i++) {
                var k = items[i].cloneNode(true);
                k.setAttribute('aria-hidden', 'true');
                k.setAttribute('inert', '');
                k.classList.add('is-clone');
                track.appendChild(k);
                clones.push(k);
            }
            loopW = clones[0].getBoundingClientRect().left - items[0].getBoundingClientRect().left;
        }

        // Mover sin animación y sin "imán" durante un instante (el salto no se ve: las tarjetas son iguales)
        function jump(fn, after) {
            track.style.scrollSnapType = 'none'; track.style.scrollBehavior = 'auto';
            fn();
            requestAnimationFrame(function() { requestAnimationFrame(function() {
                track.style.scrollSnapType = ''; track.style.scrollBehavior = '';
                if (after) after();
            }); });
        }
        function normalize() {
            if (loopW && !touching && track.scrollLeft >= loopW - 1) jump(function() { track.scrollLeft -= loopW; });
        }
        function go(dir) {
            if (loopW && dir < 0 && track.scrollLeft <= 2) {
                jump(function() { track.scrollLeft = loopW; }, function() { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
                return;
            }
            track.scrollBy({ left: dir * step(), behavior: 'smooth' });
        }
        function update() {
            if (loopW) { $prev.prop('hidden', false); $next.prop('hidden', false); return; }
            var max = track.scrollWidth - track.clientWidth - 2;
            $prev.prop('hidden', track.scrollLeft <= 2);
            $next.prop('hidden', track.scrollLeft >= max);
        }

        function stop()  { if (timer) { clearInterval(timer); timer = null; } }
        function start() {
            stop();
            if (auto && loopW) timer = setInterval(function() { if (!paused && !touching && inView && !document.hidden) go(1); }, delay);
        }

        $prev.on('click', function() { go(-1); start(); });
        $next.on('click', function() { go(1);  start(); });

        // Pausas: ratón encima, teclado, dedo
        $s.on('mouseenter', function() { paused = true; })
          .on('mouseleave', function() { paused = false; start(); })
          .on('focusin', function(e) { try { if (e.target.matches(':focus-visible')) paused = true; } catch (x) {} })
          .on('focusout', function() { paused = false; start(); });
        var tt;
        track.addEventListener('touchstart', function() { touching = true; clearTimeout(tt); }, { passive: true });
        track.addEventListener('touchend', function() { clearTimeout(tt); tt = setTimeout(function() { touching = false; normalize(); start(); }, 1200); }, { passive: true });
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function(en) { inView = en[0].isIntersecting; }, { threshold: 0.15 }).observe(track);
        }

        var t; $(track).on('scroll', function() { clearTimeout(t); t = setTimeout(function() { normalize(); update(); }, 120); });
        var rt; $(window).on('resize', function() {
            clearTimeout(rt);
            rt = setTimeout(function() { buildLoop(); normalize(); update(); start(); }, 200);
        });

        buildLoop();
        update();
        start();
    });

});