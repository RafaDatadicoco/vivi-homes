// Mapa de propiedades ([vivi_map]).
// Está en un archivo propio (y no dentro de la página) para que la capa de cookies no lo confunda con un
// script de terceros y lo bloquee: así el mapa sale siempre, igual que antes de instalar Complianz.
// Los datos de los pines llegan en un bloque <script type="application/json"> junto al contenedor.
(function () {
    'use strict';

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // Textos del popup según el idioma de la página (/es/, /nl/, /de/; inglés por defecto)
    function text() {
        var l = window.location.pathname.match(/^\/(es|nl|de)(\/|$)/);
        return ({
            en: { from: 'from',  night: 'night', view: 'View property' },
            es: { from: 'desde', night: 'noche', view: 'Ver propiedad' },
            nl: { from: 'vanaf', night: 'nacht', view: 'Bekijk accommodatie' },
            de: { from: 'ab',    night: 'Nacht', view: 'Unterkunft ansehen' }
        })[l ? l[1] : 'en'];
    }

    function init(container) {
        if (!container || container._leaflet_id || typeof L === 'undefined') return;

        var dataEl = document.getElementById(container.id + '-data');
        var markers = [];
        try { markers = JSON.parse(dataEl ? dataEl.textContent : '[]') || []; } catch (e) { markers = []; }
        if (!markers.length) return;

        var avgLat = markers.reduce(function (s, m) { return s + m.lat; }, 0) / markers.length;
        var avgLng = markers.reduce(function (s, m) { return s + m.lng; }, 0) / markers.length;

        var map = L.map(container).setView([avgLat, avgLng], 11);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // Pin pequeño y fino, con un punto blanco (el color y el tamaño están en vivi.css)
        var icon = L.divIcon({
            className: 'vivi-marker',
            html: '<div class="vivi-marker-pin"><svg viewBox="0 0 24 32" width="20" height="27" aria-hidden="true">'
                + '<path d="M12 31C12 31 3 19.5 3 12a9 9 0 0 1 18 0c0 7.5-9 19-9 19z"/>'
                + '<circle cx="12" cy="12" r="3.3"/></svg></div>',
            iconSize: [20, 27],
            iconAnchor: [10, 27],
            popupAnchor: [0, -25]
        });

        var tx = text();
        markers.forEach(function (m) {
            var marker = L.marker([m.lat, m.lng], { icon: icon }).addTo(map);
            var popup = '<div class="vivi-map-card">'
                + (m.img ? '<img src="' + esc(m.img) + '" alt="' + esc(m.title) + '" />' : '')
                + '<div class="vivi-map-card-body">'
                + '<strong>' + esc(m.title) + '</strong>'
                + '<span>' + esc(m.city) + '</span>'
                + (m.price ? '<em>' + tx.from + ' €' + esc(m.price) + ' / ' + tx.night + '</em>' : '')
                + '<a href="' + esc(m.url) + '">' + tx.view + ' →</a>'
                + '</div></div>';
            marker.bindPopup(popup, { maxWidth: 260 });
        });
    }

    function initAll() {
        var list = document.querySelectorAll('.vivi-map-container[data-vivi-map]');
        for (var i = 0; i < list.length; i++) init(list[i]);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
    // Por si Elementor pinta el mapa después de cargar la página
    window.addEventListener('load', initAll);
})();
