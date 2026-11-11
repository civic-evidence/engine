/**
 * ============================================================
 * PlasticPull — Logica Mappa Leaflet (v5)
 * CartoDB Voyager, zoom con tasti +/- e reset,
 * scroll wheel disabilitato, vista iniziale tutta Italia,
 * sidebar click → fly to marker, popup con "Apri segnalazione"
 * ============================================================
 */

(function () {
    'use strict';

    // Vista predefinita: tutta l'Italia
    var italyCenter = [42.0, 12.5];
    var italyZoom = 6;

    // --- Inizializza mappa (scroll wheel zoom disabilitato) ---
    var map = L.map('map', {
        scrollWheelZoom: false,
        zoomControl: false   // rimuove i default per metterli custom
    }).setView(italyCenter, italyZoom);

    // Tile CartoDB Voyager
    L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a> &copy; <a href="https://carto.com/">CARTO</a>',
        subdomains: 'abcd',
        maxZoom: 20
    }).addTo(map);

    // --- Controlli zoom custom (+, -, reset) ---
    var zoomControl = L.control({ position: 'topright' });
    zoomControl.onAdd = function () {
        var container = L.DomUtil.create('div', 'pp-zoom-controls');
        container.innerHTML =
            '<button class="pp-zoom-btn" id="zoomIn" title="Zoom avanti">+</button>' +
            '<button class="pp-zoom-btn" id="zoomOut" title="Zoom indietro">&minus;</button>' +
            '<button class="pp-zoom-btn pp-zoom-btn--reset" id="zoomReset" title="Tutta l\'Italia">&#8634;</button>';
        L.DomEvent.disableClickPropagation(container);
        return container;
    };
    zoomControl.addTo(map);

    document.getElementById('zoomIn').addEventListener('click', function () {
        map.zoomIn();
    });
    document.getElementById('zoomOut').addEventListener('click', function () {
        map.zoomOut();
    });
    document.getElementById('zoomReset').addEventListener('click', function () {
        map.flyTo(italyCenter, italyZoom, { duration: 0.6 });
    });

    // --- Icona marker blu (aqua PlasticPull) ---
    var blueIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png',
        shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    // Mappa token → marker per click dalla sidebar
    var markersByToken = {};

    // --- Carica marker ---
    fetch('api/get_markers.php')
        .then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        })
        .then(function (resp) {
            var data = resp.markers || resp;
            if (!data || data.length === 0) return;

            var tipiRifiuto = {
                plastica:    'Plastica',
                ingombranti: 'Ingombranti',
                edili:       'Edili/Inerti',
                organici:    'Organici',
                pericolosi:  'Pericolosi',
                misti:       'Misti',
                altro:       'Altro'
            };

            data.forEach(function (report) {
                var lat = parseFloat(report.lat);
                var lng = parseFloat(report.lng);
                if (isNaN(lat) || isNaN(lng)) return;

                var photoHtml = '';
                if (report.photo_paths && report.photo_paths.length > 0) {
                    photoHtml = '<div class="popup-photos">';
                    report.photo_paths.forEach(function (p) {
                        photoHtml += '<img src="' + escapeAttr(p) + '" alt="Foto" loading="lazy">';
                    });
                    photoHtml += '</div>';
                }

                var popupContent =
                    (report.token ? '<div class="popup-token">' + escapeHtml(report.token) + '</div>' : '') +
                    '<div class="popup-title">' + escapeHtml(tipiRifiuto[report.tipo_rifiuto] || report.tipo_rifiuto) + '</div>' +
                    '<div class="popup-info"><strong>Data:</strong> ' + escapeHtml(report.created_at) + '</div>' +
                    '<div class="popup-info"><strong>Indirizzo:</strong> ' + escapeHtml(report.indirizzo) + '</div>' +
                    (report.note ? '<div class="popup-info"><strong>Note:</strong> ' + escapeHtml(report.note) + '</div>' : '') +
                    photoHtml +
                    (report.token
                        ? '<a href="' + encodeURIComponent(report.token) + '" class="popup-link popup-link--btn">Apri segnalazione &rarr;</a>'
                        : '');

                var marker = L.marker([lat, lng], { icon: blueIcon })
                    .addTo(map)
                    .bindPopup(popupContent, { maxWidth: 280 });

                if (report.token) {
                    markersByToken[report.token] = marker;
                }
            });

            // NON facciamo fitBounds: la mappa resta centrata su tutta l'Italia
            inizializzaSidebar();
        })
        .catch(function (err) {
            console.error('Errore marker:', err);
        });

    // --- Sidebar interazione ---
    function inizializzaSidebar() {
        var items = document.querySelectorAll('.map-sidebar__item');
        if (!items.length) return;

        items.forEach(function (item) {
            item.addEventListener('click', function (e) {
                if (e.target.closest('.map-sidebar__open-btn')) return;

                var token = this.getAttribute('data-token');
                var lat = parseFloat(this.getAttribute('data-lat'));
                var lng = parseFloat(this.getAttribute('data-lng'));

                items.forEach(function (el) { el.classList.remove('map-sidebar__item--active'); });
                this.classList.add('map-sidebar__item--active');

                if (!isNaN(lat) && !isNaN(lng)) {
                    map.flyTo([lat, lng], 15, { duration: 0.8 });
                }
                if (markersByToken[token]) {
                    setTimeout(function () {
                        markersByToken[token].openPopup();
                    }, 900);
                }
            });
        });

        // --- Ricerca nella sidebar + mappa ---
        var searchInput = document.getElementById('mapSearch');
        if (!searchInput) return;

        var debounceTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                var query = searchInput.value.trim().toLowerCase();
                var visibleCount = 0;

                items.forEach(function (item) {
                    var address = (item.querySelector('.map-sidebar__address') || {}).textContent || '';
                    var tipo    = (item.querySelector('.map-sidebar__tipo') || {}).textContent || '';
                    var token   = item.getAttribute('data-token') || '';
                    var searchText = (address + ' ' + tipo + ' ' + token).toLowerCase();

                    var matches = !query || searchText.indexOf(query) !== -1;
                    item.style.display = matches ? '' : 'none';

                    // Mostra/nascondi marker sulla mappa
                    if (markersByToken[token]) {
                        if (matches) {
                            if (!map.hasLayer(markersByToken[token])) {
                                markersByToken[token].addTo(map);
                            }
                            visibleCount++;
                        } else {
                            map.removeLayer(markersByToken[token]);
                        }
                    } else if (matches) {
                        visibleCount++;
                    }
                });

                // Aggiorna contatore
                var countEl = document.querySelector('.map-sidebar__count');
                if (countEl) {
                    countEl.textContent = query ? visibleCount : items.length;
                }
            }, 200);
        });
    }

    // --- Utility ---
    function escapeHtml(str) {
        if (!str) return '';
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    function escapeAttr(str) {
        if (!str) return '';
        return str.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

})();
