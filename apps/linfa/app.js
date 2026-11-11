/**
 * ============================================================
 * LINFA — Logica Frontend (v4)
 * Form multi-step, preview foto, geolocalizzazione,
 * geocoding bidirezionale (GPS→indirizzo, indirizzo→coordinate),
 * ricerca PEC enti, validazione, token univoco,
 * download PDF da base64, email + termini
 * ============================================================
 */

(function () {
    'use strict';

    // --- Stato del form ---
    var currentStep = 1;
    var selectedFiles = [];
    var maxPhotos = 3;
    var maxFileSize = 5 * 1024 * 1024;
    var gpsOk = false; // true se GPS ha funzionato
    var geocodingInCorso = false;
    var indirizzoAutocompilato = ''; // indirizzo impostato dal reverse geocoding
    var utenteHaModificatoIndirizzo = false; // true se utente cambia indirizzo manualmente

    // --- Stato PEC ---
    var pecData = {
        comune: null,
        sovrintendenza: null,
        comuneNome: ''
    };

    // --- Elementi DOM ---

    // =====================================================
    // Eventi Google Analytics, 29/09/2026
    // Il consenso e gia gestito dal banner: al rifiuto viene impostato
    // window['ga-disable-G-...'] e gtag smette di inviare, quindi qui non
    // serve nessun altro controllo.
    // =====================================================
    function linfaEvento(nome, dati) {
        try {
            if (typeof window.gtag === 'function') { window.gtag('event', nome, dati || {}); }
        } catch (e) {}
    }

    var form = document.getElementById('reportForm');
    var stepper = document.getElementById('stepper');
    var formAlert = document.getElementById('formAlert');
    var loadingOverlay = document.getElementById('loadingOverlay');
    var photoInput = document.getElementById('photoInput');
    var photoDropArea = document.getElementById('photoDropArea');
    var photoPreviews = document.getElementById('photoPreviews');
    var errPhotos = document.getElementById('errPhotos');

    // Verifica che siamo sulla pagina segnala (con form)
    if (!form) return;

    // =====================================================
    // EMAIL + TERMINI
    // =====================================================
    var emailInput = document.getElementById('email');
    var termsWrapper = document.getElementById('termsWrapper');
    var accettoTermini = document.getElementById('accettoTermini');
    var termsModalLink = document.getElementById('termsModalLink');
    var termsModal = document.getElementById('termsModal');

    if (emailInput && termsWrapper) {
        emailInput.addEventListener('input', function () {
            var hasEmail = this.value.trim().length > 0;
            termsWrapper.style.display = hasEmail ? 'block' : 'none';
            if (!hasEmail && accettoTermini) {
                accettoTermini.checked = false;
            }
        });
    }

    if (termsModalLink) {
        termsModalLink.addEventListener('click', function (e) {
            e.preventDefault();
            apriModalTermini();
        });
    }

    window.apriModalTermini = function () {
        if (termsModal) termsModal.classList.add('active');
    };

    window.chiudiModalTermini = function () {
        if (termsModal) termsModal.classList.remove('active');
    };

    window.accettaTermini = function () {
        if (accettoTermini) accettoTermini.checked = true;
        chiudiModalTermini();
    };

    // =====================================================
    // GEOLOCALIZZAZIONE
    // =====================================================
    inizializzaGeolocalizzazione();

    function inizializzaGeolocalizzazione() {
        var geoStatus = document.getElementById('geoStatus');

        if (!navigator.geolocation) {
            geoStatus.className = 'geo-status geo-status--info';
            geoStatus.innerHTML = 'Digita l\'indirizzo del luogo dove si trova il danno. Le coordinate verranno calcolate automaticamente.';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function (position) {
                var lat = position.coords.latitude.toFixed(7);
                var lng = position.coords.longitude.toFixed(7);
                document.getElementById('lat').value = lat;
                document.getElementById('lng').value = lng;
                gpsOk = true;
                geoStatus.className = 'geo-status geo-status--success';
                geoStatus.innerHTML = '&#9989; Posizione rilevata. L\'indirizzo verr&agrave; compilato automaticamente.';
                reverseGeocode(lat, lng);
            },
            function () {
                geoStatus.className = 'geo-status geo-status--info';
                geoStatus.innerHTML = 'Digita l\'indirizzo del luogo dove si trova il danno. Le coordinate verranno calcolate automaticamente.';
            },
            { enableHighAccuracy: true, timeout: 30000 }
        );
    }

    // GPS → indirizzo (reverse geocoding)
    function reverseGeocode(lat, lng) {
        var url = 'https://nominatim.openstreetmap.org/reverse?format=json&lat=' +
                  encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng) +
                  '&zoom=10&addressdetails=1&accept-language=it';

        var controller = new AbortController();
        var timeoutId = setTimeout(function() { controller.abort(); }, 15000);

        fetch(url, {
            headers: { 'User-Agent': 'LINFA-CivicTech/1.0' },
            signal: controller.signal
        })
        .then(function (resp) { clearTimeout(timeoutId); return resp.json(); })
        .then(function (data) {
            if (data && data.address) {
                var comune = data.address.city ||
                             data.address.town ||
                             data.address.village ||
                             data.address.municipality ||
                             '';

                if (comune) {
                    pecData.comuneNome = comune;

                    var indirizzoEl = document.getElementById('indirizzo');
                    if (!indirizzoEl.value.trim() && data.display_name) {
                        var autoAddr = data.display_name.split(',').slice(0, 3).join(',').trim();
                        indirizzoEl.value = autoAddr;
                        indirizzoAutocompilato = autoAddr;
                        utenteHaModificatoIndirizzo = false;
                    }

                    cercaPecComune(comune);
                }
            }
        })
        .catch(function () { clearTimeout(timeoutId); });
    }

    // Indirizzo → coordinate (forward geocoding)
    function forwardGeocode(indirizzo, callback) {
        var geoHint = document.getElementById('geoHint');
        geocodingInCorso = true;

        if (geoHint) {
            geoHint.style.display = 'block';
            geoHint.innerHTML = '&#8987; Calcolo coordinate in corso...';
            geoHint.className = 'form-text text-muted';
        }

        // 29/09/2026: due fornitori in catena. Nominatim rifiuta le richieste a
        // intermittenza e in quel caso la risposta di errore non porta le
        // intestazioni CORS, quindi il browser la riporta come errore di rete e
        // l'utente restava bloccato senza coordinate. Se il primo non risponde
        // o non trova nulla, si prova con Photon, che e' anch'esso su dati
        // OpenStreetMap. L'intestazione User-Agent e' stata tolta: nel browser
        // e' vietata e veniva comunque ignorata.
        var urlNominatim = 'https://nominatim.openstreetmap.org/search?format=json&q=' +
                  encodeURIComponent(indirizzo) +
                  '&countrycodes=it&limit=1&addressdetails=1&accept-language=it';
        var urlPhoton = 'https://photon.komoot.io/api/?q=' +
                  encodeURIComponent(indirizzo) + '&limit=1&lang=default';

        var controller = new AbortController();
        var timeoutId = setTimeout(function() { controller.abort(); }, 15000);

        function conRiserva() {
            return fetch(urlNominatim, { signal: controller.signal })
                .then(function (resp) {
                    if (!resp.ok) { throw new Error('nominatim ' + resp.status); }
                    return resp.json();
                })
                .then(function (data) {
                    if (data && data.length > 0) { return data; }
                    throw new Error('nominatim vuoto');
                })
                .catch(function () {
                    // Riserva: Photon. Si normalizza la risposta nel formato di Nominatim.
                    return fetch(urlPhoton, { signal: controller.signal })
                        .then(function (r) { return r.json(); })
                        .then(function (g) {
                            if (!g || !g.features || !g.features.length) { return []; }
                            var p0 = g.features[0];
                            var pr = p0.properties || {};
                            return [{
                                lat: String(p0.geometry.coordinates[1]),
                                lon: String(p0.geometry.coordinates[0]),
                                address: {
                                    city: pr.city || '',
                                    town: pr.town || '',
                                    village: pr.village || '',
                                    municipality: pr.county || ''
                                }
                            }];
                        });
                });
        }

        conRiserva()
        .then(function (data) { clearTimeout(timeoutId); return data; })
        .then(function (data) {
            geocodingInCorso = false;

            if (data && data.length > 0) {
                var result = data[0];
                document.getElementById('lat').value = parseFloat(result.lat).toFixed(7);
                document.getElementById('lng').value = parseFloat(result.lon).toFixed(7);

                linfaEvento('geocodifica_ok', {});
                if (geoHint) {
                    geoHint.innerHTML = '&#9989; Coordinate trovate.';
                    geoHint.className = 'form-text text-success';
                }

                // Estrai comune per PEC
                if (result.address) {
                    var comune = result.address.city ||
                                 result.address.town ||
                                 result.address.village ||
                                 result.address.municipality ||
                                 '';
                    if (comune && !pecData.comuneNome) {
                        pecData.comuneNome = comune;
                        cercaPecComune(comune);
                    }
                }

                if (callback) callback(true);
            } else {
                if (geoHint) {
                    geoHint.innerHTML = '&#10060; Indirizzo non trovato. Prova a essere pi&ugrave; specifico (es. "Via Roma 1, Milano").';
                    geoHint.className = 'form-text text-danger';
                }
                if (callback) callback(false);
            }
        })
        .catch(function () { clearTimeout(timeoutId);
            geocodingInCorso = false;
            linfaEvento('geocodifica_fallita', {});
            if (geoHint) {
                geoHint.innerHTML = '&#10060; Non siamo riusciti a calcolare le coordinate. Riprova fra qualche secondo, oppure usa il pulsante della posizione GPS.';
                geoHint.className = 'form-text text-danger';
            }
            if (callback) callback(false);
        });
    }

    function cercaPecComune(nomeComune) {
        fetch('api/get_pec.php?comune=' + encodeURIComponent(nomeComune))
            .then(function (resp) { return resp.json(); })
            .then(function (data) {
                if (data.comune) pecData.comune = data.comune;
                if (data.sovrintendenza) pecData.sovrintendenza = data.sovrintendenza;
                aggiornaBadgePec();
            })
            .catch(function () {});
    }

    function aggiornaBadgePec() {
        var container = document.getElementById('pecBadge');
        if (!container) return;

        if (pecData.comune || pecData.sovrintendenza) {
            var html = '&#9989; PEC trovate per <strong>' + escapeHtml(pecData.comuneNome) + '</strong>';
            container.className = 'geo-status geo-status--success mt-3';
            container.innerHTML = html;
            container.style.display = '';
        }
    }

    // =====================================================
    // RILEVA MODIFICA MANUALE INDIRIZZO
    // =====================================================
    var indirizzoInput = document.getElementById('indirizzo');
    if (indirizzoInput) {
        indirizzoInput.addEventListener('input', function () {
            var val = this.value.trim();
            // Se l'utente ha modificato l'indirizzo rispetto a quello auto-compilato,
            // invalida le coordinate GPS in modo da forzare un nuovo forward geocode
            if (indirizzoAutocompilato && val !== indirizzoAutocompilato) {
                utenteHaModificatoIndirizzo = true;
                // Svuota le coordinate: verranno ricalcolate dal forward geocode
                document.getElementById('lat').value = '';
                document.getElementById('lng').value = '';
                // Reset PEC data — il comune potrebbe essere cambiato
                pecData.comune = null;
                pecData.sovrintendenza = null;
                pecData.comuneNome = '';
                var badge = document.getElementById('pecBadge');
                if (badge) badge.style.display = 'none';

                var geoHint = document.getElementById('geoHint');
                if (geoHint) {
                    geoHint.style.display = 'block';
                    geoHint.innerHTML = 'Le coordinate verranno ricalcolate in base al nuovo indirizzo.';
                    geoHint.className = 'form-text text-muted';
                }
            }
        });
    }

    // =====================================================
    // NAVIGAZIONE STEPPER
    // =====================================================
    window.goToStep = function (step) {
        if (step > currentStep) {
            if (!validaStep(currentStep)) return;
        }

        linfaEvento('segnala_passo', { passo: step, da: currentStep });

        // Se stiamo lasciando step 2, e non abbiamo coordinate, lanciamo forward geocoding
        if (currentStep === 2 && step === 3) {
            var lat = document.getElementById('lat').value.trim();
            var lng = document.getElementById('lng').value.trim();
            var indirizzo = document.getElementById('indirizzo').value.trim();

            if ((!lat || !lng) && indirizzo) {
                // Blocca navigazione, fai geocoding, poi prosegui
                forwardGeocode(indirizzo, function (ok) {
                    if (ok) {
                        effettuaCambioStep(3);
                    } else {
                        mostraAlertMsg('Non siamo riusciti a trovare le coordinate per questo indirizzo. Prova a essere pi\u00f9 specifico.', 'danger');
                    }
                });
                return;
            }
        }

        effettuaCambioStep(step);
    };

    function effettuaCambioStep(step) {
        currentStep = step;

        var stepElements = stepper.querySelectorAll('.stepper__step');
        stepElements.forEach(function (el) {
            var s = parseInt(el.getAttribute('data-step'));
            el.classList.remove('active', 'completed');
            if (s === currentStep) el.classList.add('active');
            else if (s < currentStep) el.classList.add('completed');
        });

        document.querySelectorAll('.form-step').forEach(function (el) {
            el.classList.remove('active');
        });
        document.getElementById('step' + step).classList.add('active');

        if (step === 3) aggiornaRiepilogo();

        // Se torniamo allo step 2 e non abbiamo PEC, prova a cercarle
        if (step === 2 && !pecData.comuneNome) {
            var lat = document.getElementById('lat').value.trim();
            var lng = document.getElementById('lng').value.trim();
            if (lat && lng && !isNaN(parseFloat(lat)) && !isNaN(parseFloat(lng))) {
                reverseGeocode(lat, lng);
            }
        }

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // =====================================================
    // VALIDAZIONE PER STEP
    // =====================================================
    function validaStep(step) {
        resetValidazione();

        if (step === 1) {
            var nome = document.getElementById('nome').value.trim();
            var cognome = document.getElementById('cognome').value.trim();
            var cf = document.getElementById('codice_fiscale').value.trim().toUpperCase();
            var email = emailInput ? emailInput.value.trim() : '';
            var valido = true;

            if (!nome) { mostraErroreCampo('nome'); valido = false; }
            if (!cognome) { mostraErroreCampo('cognome'); valido = false; }
            if (!validaCodiceFiscale(cf)) { mostraErroreCampo('codice_fiscale'); valido = false; }

            if (email && !validaEmail(email)) {
                mostraErroreCampo('email');
                valido = false;
            }

            if (email && accettoTermini && !accettoTermini.checked) {
                var errTerms = document.getElementById('errTerms');
                if (errTerms) errTerms.style.setProperty('display', 'block', 'important');
                valido = false;
            }

            return valido;
        }

        if (step === 2) {
            var indirizzo = document.getElementById('indirizzo').value.trim();
            var tipoDanno = document.getElementById('tipo_danno').value;
            var valido = true;

            if (!indirizzo) { mostraErroreCampo('indirizzo'); valido = false; }
            if (!tipoDanno) { mostraErroreCampo('tipo_danno'); valido = false; }

            return valido;
        }

        return true;
    }

    function validaCodiceFiscale(cf) {
        if (!cf || cf.length !== 16) return false;
        return /^[A-Z]{6}[0-9]{2}[A-Z][0-9]{2}[A-Z][0-9]{3}[A-Z]$/.test(cf);
    }

    function validaEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function mostraErroreCampo(inputId) {
        document.getElementById(inputId).classList.add('is-invalid');
    }

    function resetValidazione() {
        document.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
        });
        var errTerms = document.getElementById('errTerms');
        if (errTerms) errTerms.style.setProperty('display', 'none', 'important');
        nascondiAlert();
    }

    // =====================================================
    // UPLOAD FOTO CON PREVIEW
    // =====================================================
    photoDropArea.addEventListener('click', function () { photoInput.click(); });

    photoDropArea.addEventListener('dragover', function (e) {
        e.preventDefault();
        photoDropArea.style.borderColor = 'var(--bs-primary)';
    });

    photoDropArea.addEventListener('dragleave', function () {
        photoDropArea.style.borderColor = '';
    });

    photoDropArea.addEventListener('drop', function (e) {
        e.preventDefault();
        photoDropArea.style.borderColor = '';
        gestisciFiles(e.dataTransfer.files);
    });

    photoInput.addEventListener('change', function () {
        gestisciFiles(this.files);
        this.value = '';
    });

    function gestisciFiles(fileList) {
        for (var i = 0; i < fileList.length; i++) {
            var file = fileList[i];

            if (selectedFiles.length >= maxPhotos) {
                mostraAlertMsg('Puoi caricare al massimo ' + maxPhotos + ' foto.', 'warning');
                return;
            }

            // Accetta qualsiasi immagine (incluso HEIC/HEIF iPhone).
            // Se il tipo è vuoto (alcuni browser con HEIC) controlla l'estensione.
            var isImage = file.type && file.type.indexOf('image/') === 0;
            if (!isImage) {
                var nm = (file.name || '').toLowerCase();
                isImage = /\.(jpe?g|png|heic|heif|webp)$/.test(nm);
            }
            if (!isImage) {
                mostraAlertMsg('Formato non valido: ' + file.name + '. Carica un\'immagine.', 'danger');
                continue;
            }

            if (file.size > maxFileSize) {
                mostraAlertMsg('Il file ' + file.name + ' supera i 5 MB.', 'danger');
                continue;
            }

            selectedFiles.push(file);
        }

        aggiornaPreviewFoto();
        // Nascondi messaggio rosso (usa !important per sovrascrivere l'inline)
        if (selectedFiles.length > 0) {
            errPhotos.style.setProperty('display', 'none', 'important');
            photoDropArea.classList.add('photo-upload-area--success');
        } else {
            photoDropArea.classList.remove('photo-upload-area--success');
        }
    }

    function aggiornaPreviewFoto() {
        photoPreviews.innerHTML = '';

        selectedFiles.forEach(function (file, index) {
            var wrapper = document.createElement('div');
            wrapper.className = 'photo-preview';

            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = 'Anteprima foto ' + (index + 1);

            var btnRemove = document.createElement('button');
            btnRemove.type = 'button';
            btnRemove.className = 'photo-preview__remove';
            btnRemove.innerHTML = '&times;';
            btnRemove.setAttribute('data-index', index);
            btnRemove.addEventListener('click', function () {
                selectedFiles.splice(parseInt(this.getAttribute('data-index')), 1);
                aggiornaPreviewFoto();
            });

            wrapper.appendChild(img);
            wrapper.appendChild(btnRemove);
            photoPreviews.appendChild(wrapper);
        });
    }

    // =====================================================
    // RIEPILOGO (Step 3)
    // =====================================================
    function aggiornaRiepilogo() {
        var tipiDanno = { taglio: 'Taglio', capitozzatura: 'Capitozzatura', altro: 'Altro' };
        var emailVal = emailInput ? emailInput.value.trim() : '';

        var html =
            '<strong>Nome:</strong> ' + escapeHtml(document.getElementById('nome').value) + ' ' +
            escapeHtml(document.getElementById('cognome').value) + '<br>' +
            '<strong>Codice Fiscale:</strong> ' + escapeHtml(document.getElementById('codice_fiscale').value.toUpperCase()) + '<br>';

        if (emailVal) {
            html += '<strong>Email:</strong> ' + escapeHtml(emailVal) + '<br>';
        }

        html +=
            '<strong>Indirizzo:</strong> ' + escapeHtml(document.getElementById('indirizzo').value) + '<br>' +
            '<strong>Tipo di danno:</strong> ' + (tipiDanno[document.getElementById('tipo_danno').value] || '-') + '<br>' +
            '<strong>Foto caricate:</strong> ' + selectedFiles.length;

        document.getElementById('riepilogo').innerHTML = html;
    }

    // =====================================================
    // INVIO DEL FORM
    // =====================================================
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (!validaStep(1)) { window.goToStep(1); return; }
        if (!validaStep(2)) { window.goToStep(2); return; }

        // Verifica che abbiamo coordinate
        var lat = document.getElementById('lat').value.trim();
        var lng = document.getElementById('lng').value.trim();
        if (!lat || !lng) {
            mostraAlertMsg('Coordinate non disponibili. Torna indietro e verifica l\'indirizzo.', 'danger');
            return;
        }

        if (selectedFiles.length === 0) {
            errPhotos.style.display = 'block';
            errPhotos.style.setProperty('display', 'block', 'important');
            mostraAlertMsg('Carica almeno una foto.', 'danger');
            return;
        }

        // Verifica reCAPTCHA (se presente nella pagina)
        var recaptchaWidget = document.querySelector('.g-recaptcha');
        if (recaptchaWidget && typeof grecaptcha !== 'undefined') {
            var recaptchaResponse = grecaptcha.getResponse();
            if (!recaptchaResponse) {
                var errRc = document.getElementById('errRecaptcha');
                if (errRc) errRc.style.setProperty('display', 'block', 'important');
                mostraAlertMsg('Completa la verifica reCAPTCHA prima di inviare.', 'danger');
                return;
            }
        }

        var formData = new FormData();
        formData.append('nome', document.getElementById('nome').value.trim());
        formData.append('cognome', document.getElementById('cognome').value.trim());
        formData.append('codice_fiscale', document.getElementById('codice_fiscale').value.trim().toUpperCase());
        formData.append('lat', lat);
        formData.append('lng', lng);
        formData.append('indirizzo', document.getElementById('indirizzo').value.trim());
        formData.append('tipo_danno', document.getElementById('tipo_danno').value);
        formData.append('note', document.getElementById('note').value.trim());

        // Email opzionale + consenso
        var emailVal = emailInput ? emailInput.value.trim() : '';
        if (emailVal) {
            formData.append('email', emailVal);
            if (accettoTermini && accettoTermini.checked) {
                formData.append('accetta_email', '1');
            }
        }

        // reCAPTCHA token
        if (typeof grecaptcha !== 'undefined') {
            var rcResponse = grecaptcha.getResponse();
            if (rcResponse) {
                formData.append('g-recaptcha-response', rcResponse);
            }
        }

        selectedFiles.forEach(function (file) {
            formData.append('photos[]', file);
        });

        loadingOverlay.classList.add('active');
        var loadingText = loadingOverlay.querySelector('.loading-text') || loadingOverlay;
        if (loadingText) loadingText.textContent = 'Caricamento foto e generazione dossier...';
        document.getElementById('btnSubmit').disabled = true;

        linfaEvento('segnala_invio', {
            tipo_danno: document.getElementById('tipo_danno').value,
            numero_foto: selectedFiles.length
        });

        fetch('api/process_report.php', {
            method: 'POST',
            body: formData
        })
        .then(function (resp) { return resp.json(); })
        .then(function (data) {
            loadingOverlay.classList.remove('active');
            document.getElementById('btnSubmit').disabled = false;

            if (data.success) {
                // Scarica il PDF privato dal base64
                var byteChars = atob(data.pdf);
                var byteNumbers = new Array(byteChars.length);
                for (var i = 0; i < byteChars.length; i++) {
                    byteNumbers[i] = byteChars.charCodeAt(i);
                }
                var byteArray = new Uint8Array(byteNumbers);
                var blob = new Blob([byteArray], { type: 'application/pdf' });
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = data.pdf_filename || 'LINFA_dossier.pdf';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);

                linfaEvento('segnala_ok', {
                    tipo_danno: document.getElementById('tipo_danno').value,
                    email_inviata: data.email_sent ? 1 : 0
                });

                // Mostra successo con token
                mostraSuccessoConPec(data.token, data.public_url, data.email_sent);
            } else {
                // Questo e l'evento che avrebbe fatto accorgere del blocco di aprile.
                linfaEvento('segnala_errore', {
                    messaggio: (data.error || 'sconosciuto').substring(0, 100)
                });
                mostraAlertMsg('Errore: ' + (data.error || 'Errore sconosciuto.'), 'danger');
            }
        })
        .catch(function (err) {
            loadingOverlay.classList.remove('active');
            document.getElementById('btnSubmit').disabled = false;
            linfaEvento('segnala_errore', { messaggio: 'errore di rete' });
            mostraAlertMsg('Errore di rete. Controlla la connessione e riprova.', 'danger');
        });
    });

    // =====================================================
    // SCHERMATA SUCCESSO CON TOKEN + PEC
    // =====================================================
    function mostraSuccessoConPec(token, publicUrl, emailSent) {
        form.style.display = 'none';
        stepper.style.display = 'none';
        nascondiAlert();

        var successBox = document.getElementById('successBox');
        if (!successBox) return;

        // Dati utente dal form (per comporre email e PEC)
        var userNome = document.getElementById('nome').value.trim();
        var userCognome = document.getElementById('cognome').value.trim();
        var userCF = document.getElementById('codice_fiscale').value.trim().toUpperCase();
        var userEmail = emailInput ? emailInput.value.trim() : '';
        var indirizzo = document.getElementById('indirizzo').value.trim();
        var tipoDanno = document.getElementById('tipo_danno').value;
        var note = document.getElementById('note').value.trim();
        var tipiLabel = { taglio: 'Taglio abusivo', capitozzatura: 'Capitozzatura', altro: 'Altro danno' };
        var tipoLabel = tipiLabel[tipoDanno] || tipoDanno;
        var nomeCompleto = userNome + ' ' + userCognome;
        var oggi = new Date();
        var dataOggi = oggi.toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit', year: 'numeric' });

        // Token
        var tokenHtml = token
            ? '<div class="mb-4"><div class="token-badge">' + escapeHtml(token) + '</div></div>' +
              '<p class="text-muted" style="font-size: 0.8rem;">Conserva questo codice: identifica la tua segnalazione.</p>'
            : '';

        // Link pubblico
        var publicLinkHtml = '';
        if (publicUrl) {
            publicLinkHtml =
                '<div class="alert alert-light mb-4" style="font-size: 0.85rem; text-align: left;">' +
                '<strong>Link pubblico della segnalazione:</strong><br>' +
                '<a href="' + escapeHtml(publicUrl) + '" target="_blank">' + escapeHtml(publicUrl) + '</a><br>' +
                '<small class="text-muted">Condividi questo link per dare visibilit&agrave; alla segnalazione.</small>' +
                '</div>';
        }

        // Email conferma
        var emailHtml = '';
        if (emailSent) {
            emailHtml = '<p class="text-success mb-4" style="font-size: 0.85rem;">' +
                '&#9989; Il dossier PDF &egrave; stato inviato anche al tuo indirizzo email.</p>';
        }

        // ===== SEZIONE 1: INVIO EMAIL AL COMUNE =====
        var emailComuneHtml = '';
        if (pecData.comune && pecData.comune.email_ordinaria && userEmail) {
            emailComuneHtml =
                '<div class="success-action-card success-action-card--email">' +
                    '<div class="success-action-card__header success-action-card__header--teal">' +
                        '<span class="success-action-card__icon">&#9993;</span>' +
                        '<div>' +
                            '<h3 class="success-action-card__title">Invia email al Comune</h3>' +
                            '<p class="success-action-card__sub">' + escapeHtml(pecData.comune.nome_ente) + '</p>' +
                        '</div>' +
                    '</div>' +
                    '<div class="success-action-card__body">' +
                        '<p style="font-size:0.85rem;color:#555;margin-bottom:1rem;">' +
                            'Invia la segnalazione completa via email ordinaria al Comune. ' +
                            'Riceverai una <strong>copia in conoscenza</strong> al tuo indirizzo ' +
                            '<strong>' + escapeHtml(userEmail) + '</strong>.' +
                        '</p>' +
                        '<div class="success-action-card__details">' +
                            '<div class="success-action-card__detail"><span>Destinatario:</span><strong>' + escapeHtml(pecData.comune.email_ordinaria) + '</strong></div>' +
                            '<div class="success-action-card__detail"><span>CC:</span><strong>' + escapeHtml(userEmail) + '</strong></div>' +
                        '</div>' +
                        '<div class="success-action-card__warning">' +
                            '&#9888;&#65039; L\'email ordinaria non ha valore legale come la PEC. Per segnalazioni con valore di raccomandata, usa la PEC.' +
                        '</div>' +
                        '<button type="button" class="success-action-card__btn success-action-card__btn--send" id="btnSendEmailComune" ' +
                            'onclick="inviaEmailComune(\'' + escapeHtml(token) + '\', \'' + escapeHtml(userEmail) + '\', \'' + escapeHtml(pecData.comune.email_ordinaria) + '\', \'' + escapeHtml(pecData.comune.nome_ente) + '\')">' +
                            '&#9993; Invia email al Comune' +
                        '</button>' +
                        '<div id="emailComuneFeedback" style="display:none;"></div>' +
                    '</div>' +
                '</div>';
        }

        // ===== SEZIONE 2: COPIA PEC (pre-compilata) =====
        var pecOggetto = 'Segnalazione danno patrimonio arboreo — ' + token + ' — ' + indirizzo;
        var pecCorpo = 'Spett.le ' + (pecData.comune ? pecData.comune.nome_ente : '[Nome Comune]') + ',\n\n' +
            'Il/La sottoscritto/a ' + nomeCompleto + ', C.F. ' + userCF + ', ' +
            'con la presente segnala un danno al patrimonio arboreo urbano riscontrato in ' + indirizzo + '.\n\n' +
            'Tipo di danno: ' + tipoLabel + '\n' +
            'Token segnalazione: ' + token + '\n' +
            'Data: ' + dataOggi + '\n';
        if (note) pecCorpo += 'Descrizione: ' + note + '\n';
        pecCorpo += '\nSi fa presente che tale condotta potrebbe configurare una violazione di:\n' +
            '- Art. 635 C.P. (danneggiamento)\n' +
            '- D.Lgs. 42/2004, artt. 134 e 146 (Codice dei Beni Culturali)\n' +
            '- Legge 10/2013 (Norme per lo sviluppo degli spazi verdi urbani)\n' +
            '- D.M. 10 marzo 2020 — Criteri Ambientali Minimi (CAM)\n\n' +
            'Si chiede pertanto di voler disporre gli opportuni accertamenti e adottare i provvedimenti necessari ' +
            'ai sensi della normativa vigente e della L. 241/1990.\n\n' +
            'Il dossier completo con documentazione fotografica e geolocalizzazione è disponibile al seguente link:\n' +
            (publicUrl || '') + '\n\n' +
            'Si allega inoltre il dossier PDF a questa comunicazione.\n\n' +
            'In attesa di cortese riscontro, si porgono distinti saluti.\n\n' +
            nomeCompleto + '\n' +
            (userEmail || '');

        var pecCopiaHtml = '';
        if (pecData.comune || pecData.sovrintendenza) {
            pecCopiaHtml = '<div class="success-action-card success-action-card--pec">' +
                '<div class="success-action-card__header success-action-card__header--dark">' +
                    '<span class="success-action-card__icon">&#128274;</span>' +
                    '<div>' +
                        '<h3 class="success-action-card__title">Invia via PEC (valore legale)</h3>' +
                        '<p class="success-action-card__sub">La PEC equivale a una raccomandata A/R</p>' +
                    '</div>' +
                '</div>' +
                '<div class="success-action-card__body">' +
                    '<p style="font-size:0.85rem;color:#555;margin-bottom:1.25rem;">' +
                        'Copia i campi sottostanti e incollali nella tua casella PEC. Ricordati di <strong>allegare il dossier PDF</strong> che hai appena scaricato.' +
                    '</p>' +

                    '<div class="pec-copy-grid">';

            // Indirizzi PEC
            if (pecData.comune) {
                pecCopiaHtml += '<div class="pec-copy-field">' +
                    '<div class="pec-copy-field__label">PEC ' + escapeHtml(pecData.comune.nome_ente) + '</div>' +
                    '<div class="pec-copy-field__row">' +
                        '<code class="pec-copy-field__value">' + escapeHtml(pecData.comune.pec) + '</code>' +
                        '<button type="button" class="pec-copy-field__btn" onclick="copiaSuccesso(this, \'' + escapeHtml(pecData.comune.pec).replace(/'/g, "\\'") + '\')" title="Copia PEC">&#128203; Copia</button>' +
                    '</div>' +
                '</div>';
            }

            if (pecData.sovrintendenza) {
                pecCopiaHtml += '<div class="pec-copy-field">' +
                    '<div class="pec-copy-field__label">PEC ' + escapeHtml(pecData.sovrintendenza.nome_ente) + '</div>' +
                    '<div class="pec-copy-field__row">' +
                        '<code class="pec-copy-field__value">' + escapeHtml(pecData.sovrintendenza.pec) + '</code>' +
                        '<button type="button" class="pec-copy-field__btn" onclick="copiaSuccesso(this, \'' + escapeHtml(pecData.sovrintendenza.pec).replace(/'/g, "\\'") + '\')" title="Copia PEC">&#128203; Copia</button>' +
                    '</div>' +
                '</div>';
            }

            // Oggetto
            pecCopiaHtml += '<div class="pec-copy-field">' +
                '<div class="pec-copy-field__label">Oggetto</div>' +
                '<div class="pec-copy-field__row">' +
                    '<code class="pec-copy-field__value pec-copy-field__value--truncate">' + escapeHtml(pecOggetto) + '</code>' +
                    '<button type="button" class="pec-copy-field__btn" onclick="copiaSuccesso(this, pecOggettoGlobal)" title="Copia oggetto">&#128203; Copia</button>' +
                '</div>' +
            '</div>';

            // Corpo testo
            pecCopiaHtml += '<div class="pec-copy-field">' +
                '<div class="pec-copy-field__label">Testo della comunicazione</div>' +
                '<div class="pec-copy-field__row">' +
                    '<code class="pec-copy-field__value pec-copy-field__value--truncate">Spett.le ' + escapeHtml(pecData.comune ? pecData.comune.nome_ente : '...') + ', Il/La sottoscritto/a...</code>' +
                    '<button type="button" class="pec-copy-field__btn" onclick="copiaSuccesso(this, pecCorpoGlobal)" title="Copia testo">&#128203; Copia</button>' +
                '</div>' +
            '</div>';

            pecCopiaHtml += '</div>' + // pec-copy-grid
                '<div class="pec-copy-reminder">' +
                    '<strong>&#128206; Ricorda:</strong> allega il file <code>LINFA_dossier_' + escapeHtml(token) + '.pdf</code> che hai appena scaricato alla PEC.' +
                '</div>' +
                '</div>' + // body
            '</div>'; // card
        } else {
            pecCopiaHtml = '<div class="success-action-card">' +
                '<div class="success-action-card__body" style="text-align:center;padding:2rem;">' +
                    '<p style="color:#888;">Non abbiamo trovato automaticamente le PEC degli enti competenti per questa zona. ' +
                    'Visita <a href="cosa-scrivere">Cosa scrivere</a> per trovare i template e le istruzioni.</p>' +
                '</div>' +
            '</div>';
        }

        // Salva in variabili globali per i bottoni copia
        window.pecOggettoGlobal = pecOggetto;
        window.pecCorpoGlobal = pecCorpo;

        successBox.innerHTML =
            '<div class="card shadow-sm success-box-appear">' +
                '<div class="card-body p-6 text-center">' +
                    '<div class="success-icon">&#9989;</div>' +
                    '<h2 class="mb-3">Segnalazione inviata!</h2>' +
                    tokenHtml +
                    emailHtml +
                    '<p class="text-muted mb-4">Il dossier PDF privato &egrave; stato scaricato sul tuo dispositivo. ' +
                    'Conservalo come prova della segnalazione.</p>' +
                    publicLinkHtml +
                '</div>' +
            '</div>' +
            '<div class="success-actions-section">' +
                '<h3 class="success-actions-section__title">Ora invia la segnalazione alle autorit&agrave;</h3>' +
                '<p class="success-actions-section__desc">Scegli come contattare il Comune e la Sovrintendenza competente.</p>' +
                emailComuneHtml +
                pecCopiaHtml +
            '</div>' +
            '<div class="text-center mt-5 mb-5">' +
                '<p class="text-muted mb-2" style="font-size:0.8rem;">La segnalazione &egrave; ora visibile sulla <a href="mappa">mappa pubblica</a>.</p>' +
                '<button type="button" class="btn btn-primary btn-lg" onclick="location.href=\'segnala\'">' +
                'Nuova segnalazione' +
                '</button>' +
            '</div>';

        successBox.style.display = 'block';
        successBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Funzione globale per copiare dalla sezione successo
    window.copiaSuccesso = function(btn, testo) {
        navigator.clipboard.writeText(testo).then(function() {
            var orig = btn.innerHTML;
            btn.innerHTML = '&#9989; Copiato!';
            btn.classList.add('pec-copy-field__btn--success');
            setTimeout(function() {
                btn.innerHTML = orig;
                btn.classList.remove('pec-copy-field__btn--success');
            }, 2000);
        });
    };

    // Funzione globale per inviare email al comune
    window.inviaEmailComune = function(token, emailUtente, emailComune, nomeComune) {
        var btn = document.getElementById('btnSendEmailComune');
        var feedback = document.getElementById('emailComuneFeedback');

        if (!confirm('Stai per inviare un\'email formale a ' + nomeComune + ' (' + emailComune + ').\n\nRiceverai una copia in conoscenza a ' + emailUtente + '.\n\nConfermi l\'invio?')) {
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '&#8987; Invio in corso...';

        fetch('api/send_email_comune.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                token: token,
                email_utente: emailUtente,
                email_comune: emailComune,
                nome_comune: nomeComune
            })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            feedback.style.display = 'block';
            if (data.success) {
                btn.style.display = 'none';
                feedback.className = 'success-action-card__feedback success-action-card__feedback--ok';
                feedback.innerHTML = '&#9989; Email inviata con successo! Controlla la tua casella per la copia in conoscenza.';
            } else {
                btn.disabled = false;
                btn.innerHTML = '&#9993; Invia email al Comune';
                feedback.className = 'success-action-card__feedback success-action-card__feedback--err';
                feedback.innerHTML = '&#10060; ' + (data.error || 'Errore nell\'invio. Riprova.');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = '&#9993; Invia email al Comune';
            feedback.style.display = 'block';
            feedback.className = 'success-action-card__feedback success-action-card__feedback--err';
            feedback.innerHTML = '&#10060; Errore di connessione. Riprova.';
        });
    };

    // =====================================================
    // UTILITY
    // =====================================================
    function mostraAlertMsg(messaggio, tipo) {
        formAlert.className = 'alert alert-' + tipo;
        formAlert.classList.remove('d-none');
        formAlert.textContent = messaggio;
        formAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function nascondiAlert() {
        formAlert.classList.add('d-none');
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

})();

// Funzione globale: aggiunge testo preimpostato al campo note
function aggiungiNota(testo) {
    var nota = document.getElementById('note');
    if (!nota) return;
    if (nota.value.trim()) {
        nota.value = nota.value.trim() + ' ' + testo;
    } else {
        nota.value = testo;
    }
    nota.focus();
}
