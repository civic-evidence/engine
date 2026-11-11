/**
 * ============================================================
 * LINFA — Logica Mappa Leaflet (v5)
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

    // Esponi la mappa per il toggle mobile
    window.__linfaMap = map;

    // Tile CartoDB Voyager
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19
    }).addTo(map);

    // --- Controlli zoom custom (+, -, reset) ---
    var zoomControl = L.control({ position: 'topright' });
    zoomControl.onAdd = function () {
        var container = L.DomUtil.create('div', 'linfa-zoom-controls');
        container.innerHTML =
            '<button class="linfa-zoom-btn" id="zoomIn" title="Zoom avanti">+</button>' +
            '<button class="linfa-zoom-btn" id="zoomOut" title="Zoom indietro">&minus;</button>' +
            '<button class="linfa-zoom-btn linfa-zoom-btn--reset" id="zoomReset" title="Tutta l\'Italia">&#8634;</button>';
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

    // --- Icona marker verde ---
    var greenIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-green.png',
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
        .then(function (data) {
            if (!data || data.length === 0) return;

            var tipiDanno = { taglio: 'Taglio', capitozzatura: 'Capitozzatura', altro: 'Altro' };

            data.forEach(function (report) {
                var lat = parseFloat(report.lat);
                var lng = parseFloat(report.lng);
                if (isNaN(lat) || isNaN(lng)) return;

                var photoHtml = '';
                if (report.photos && report.photos.length > 0) {
                    photoHtml = '<div class="popup-photos">';
                    report.photos.forEach(function (p) {
                        photoHtml += '<img src="' + escapeAttr(p) + '" alt="Foto" loading="lazy">';
                    });
                    photoHtml += '</div>';
                }

                var popupContent =
                    (report.token ? '<div class="popup-token">' + escapeHtml(report.token) + '</div>' : '') +
                    '<div class="popup-title">' + escapeHtml(tipiDanno[report.tipo_danno] || report.tipo_danno) + '</div>' +
                    '<div class="popup-info"><strong>Data:</strong> ' + escapeHtml(report.created_at) + '</div>' +
                    '<div class="popup-info"><strong>Indirizzo:</strong> ' + escapeHtml(report.indirizzo) + '</div>' +
                    (report.note ? '<div class="popup-info"><strong>Note:</strong> ' + escapeHtml(report.note) + '</div>' : '') +
                    photoHtml +
                    (report.token
                        ? '<a href="' + encodeURIComponent(report.token) + '" class="popup-link popup-link--btn">Apri segnalazione &rarr;</a>'
                        : '');

                var marker = L.marker([lat, lng], { icon: greenIcon })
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

    // --- Sidebar / Card interazione ---
    function inizializzaSidebar() {
        var items = document.querySelectorAll('.map-card');
        if (!items.length) return;

        items.forEach(function (item) {
            item.addEventListener('click', function (e) {
                if (e.target.closest('.map-card__link')) return;

                var token = this.getAttribute('data-token');
                var lat = parseFloat(this.getAttribute('data-lat'));
                var lng = parseFloat(this.getAttribute('data-lng'));

                items.forEach(function (el) { el.classList.remove('map-card--active'); });
                this.classList.add('map-card--active');

                // Su mobile: passa automaticamente alla vista mappa
                if (window.innerWidth < 768) {
                    var mapBtn = document.querySelector('.map-mobile-toggle__btn[data-view="map"]');
                    if (mapBtn) mapBtn.click();
                }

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
                    var address = (item.querySelector('.map-card__address') || {}).textContent || '';
                    var tipo    = (item.querySelector('.map-card__tipo') || {}).textContent || '';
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

                // Aggiorna contatori
                var countEl = document.querySelector('.map-list__badge');
                if (countEl) {
                    countEl.textContent = query ? visibleCount : items.length;
                }
                var mobileCount = document.querySelector('.map-mobile-toggle__count');
                if (mobileCount) {
                    mobileCount.textContent = query ? visibleCount : items.length;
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
