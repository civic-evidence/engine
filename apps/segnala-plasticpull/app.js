/**
 * ============================================================
 * PlasticPull — Logica Frontend (v4)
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
    var gpsOk = false;
    var geocodingInCorso = false;
    var indirizzoAutocompilato = '';
    var utenteHaModificatoIndirizzo = false;

    // --- Stato PEC ---
    var pecData = {
        comune: null,
        comuneNome: ''
    };

    // --- Labels tipo rifiuto ---
    var tipiRifiuto = {
        plastica:    'Rifiuti in plastica',
        ingombranti: 'Rifiuti ingombranti',
        edili:       'Rifiuti edili/inerti',
        organici:    'Rifiuti organici',
        pericolosi:  'Rifiuti pericolosi',
        misti:       'Rifiuti misti',
        altro:       'Altro'
    };

    // --- Elementi DOM ---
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
            geoStatus.innerHTML = 'Digita l\'indirizzo del luogo dove si trovano i rifiuti. Le coordinate verranno calcolate automaticamente.';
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
                geoStatus.innerHTML = 'Digita l\'indirizzo del luogo dove si trovano i rifiuti. Le coordinate verranno calcolate automaticamente.';
            },
            { enableHighAccuracy: true, timeout: 30000 }
        );
    }

    // GPS → indirizzo (reverse geocoding)
    function reverseGeocode(lat, lng) {
        var url = window.APP_CONFIG.geocoderUrl + '/reverse?format=json&lat=' +
                  encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng) +
                  '&zoom=10&addressdetails=1&accept-language=it';

        var controller = new AbortController();
        var timeoutId = setTimeout(function() { controller.abort(); }, 15000);

        fetch(url, {
            headers: { 'User-Agent': 'PlasticPull/1.0' },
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

                    cercaPecComune(comune, siglaProvincia(data.address));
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

        var url = window.APP_CONFIG.geocoderUrl + '/search?format=json&q=' +
                  encodeURIComponent(indirizzo) +
                  '&countrycodes=it&limit=1&addressdetails=1&accept-language=it';

        var controller = new AbortController();
        var timeoutId = setTimeout(function() { controller.abort(); }, 15000);

        fetch(url, {
            headers: { 'User-Agent': 'PlasticPull/1.0' },
            signal: controller.signal
        })
        .then(function (resp) { clearTimeout(timeoutId); return resp.json(); })
        .then(function (data) {
            geocodingInCorso = false;

            if (data && data.length > 0) {
                var result = data[0];
                document.getElementById('lat').value = parseFloat(result.lat).toFixed(7);
                document.getElementById('lng').value = parseFloat(result.lon).toFixed(7);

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
                        cercaPecComune(comune, siglaProvincia(result.address));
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
            if (geoHint) {
                geoHint.innerHTML = '&#10060; Errore nel calcolo coordinate. Riprova.';
                geoHint.className = 'form-text text-danger';
            }
            if (callback) callback(false);
        });
    }

    // Province code (two letters) from a geocoder address, when present
    function siglaProvincia(address) {
        var code = (address && address['ISO3166-2-lvl6']) || '';
        return /^IT-[A-Z]{2}$/.test(code) ? code.slice(3) : '';
    }

    function cercaPecComune(nomeComune, sigla) {
        fetch('api/get_pec.php?nome_ente=' + encodeURIComponent(nomeComune) + (sigla ? '&provincia=' + encodeURIComponent(sigla) : ''))
            .then(function (resp) { return resp.json(); })
            .then(function (data) {
                if (data.comune) pecData.comune = data.comune;
                aggiornaBadgePec();
            })
            .catch(function () {});
    }

    function aggiornaBadgePec() {
        var container = document.getElementById('pecBadge');
        if (!container) return;

        if (pecData.comune) {
            var html = '&#9989; PEC trovata per <strong>' + escapeHtml(pecData.comuneNome) + '</strong>';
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
            if (indirizzoAutocompilato && val !== indirizzoAutocompilato) {
                utenteHaModificatoIndirizzo = true;
                document.getElementById('lat').value = '';
                document.getElementById('lng').value = '';
                pecData.comune = null;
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

        // Se stiamo lasciando step 2, e non abbiamo coordinate, lanciamo forward geocoding
        if (currentStep === 2 && step === 3) {
            var lat = document.getElementById('lat').value.trim();
            var lng = document.getElementById('lng').value.trim();
            var indirizzo = document.getElementById('indirizzo').value.trim();

            if ((!lat || !lng) && indirizzo) {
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
            var tipoRifiuto = document.getElementById('tipo_rifiuto').value;
            var valido = true;

            if (!indirizzo) { mostraErroreCampo('indirizzo'); valido = false; }
            if (!tipoRifiuto) { mostraErroreCampo('tipo_rifiuto'); valido = false; }

            return valido;
        }

        return true;
    }

    function validaCodiceFiscale(cf) {
        if (!cf || cf.length !== 16) return false;
        return /^[A-Z]{6}[0-9LMNPQRSTUV]{2}[ABCDEHLMPRST][0-9LMNPQRSTUV]{2}[A-Z][0-9LMNPQRSTUV]{3}[A-Z]$/.test(cf);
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

            if (file.type !== 'image/jpeg' && file.type !== 'image/png') {
                mostraAlertMsg('Formato non valido: ' + file.name + '. Solo JPG e PNG.', 'danger');
                continue;
            }

            if (file.size > maxFileSize) {
                mostraAlertMsg('Il file ' + file.name + ' supera i 5 MB.', 'danger');
                continue;
            }

            selectedFiles.push(file);
        }

        aggiornaPreviewFoto();
        errPhotos.style.display = 'none';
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
            '<strong>Tipo di rifiuto:</strong> ' + (tipiRifiuto[document.getElementById('tipo_rifiuto').value] || '-') + '<br>' +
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

        // Verifica anti-spam ALTCHA (se presente nella pagina)
        var altchaWidget = document.querySelector('altcha-widget');
        var altchaField = document.querySelector('input[name="altcha"]');
        if (altchaWidget) {
            if (!altchaField || !altchaField.value) {
                var errRc = document.getElementById('errCaptcha');
                if (errRc) errRc.style.setProperty('display', 'block', 'important');
                mostraAlertMsg('Completa la verifica anti-spam prima di inviare.', 'danger');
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
        formData.append('tipo_rifiuto', document.getElementById('tipo_rifiuto').value);
        formData.append('note', document.getElementById('note').value.trim());

        // Email opzionale + consenso
        var emailVal = emailInput ? emailInput.value.trim() : '';
        if (emailVal) {
            formData.append('email', emailVal);
            if (accettoTermini && accettoTermini.checked) {
                formData.append('accetta_email', '1');
            }
        }

        // Token anti-spam ALTCHA
        if (altchaField && altchaField.value) {
            formData.append('altcha', altchaField.value);
        }

        selectedFiles.forEach(function (file) {
            formData.append('photos[]', file);
        });

        loadingOverlay.classList.add('active');
        var loadingText = loadingOverlay.querySelector('.loading-text') || loadingOverlay;
        if (loadingText) loadingText.textContent = 'Caricamento foto e generazione dossier...';
        document.getElementById('btnSubmit').disabled = true;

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
                if (data.pdf) {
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
                    a.download = data.pdf_filename || 'PlasticPull_dossier.pdf';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                }

                // Mostra successo con token
                // The server reads the municipality from the coordinates: its answer
                // replaces the one found from the address typed in the form
                pecData.inAttesa = data.status === 'pending';
                if (data.luogo_trovato) {
                    pecData.comune = data.ente || null;
                }
                mostraSuccessoConPec(data.token, data.public_url, data.email_sent, data.manage_key);
            } else {
                mostraAlertMsg('Errore: ' + (data.error || 'Errore sconosciuto.'), 'danger');
            }
        })
        .catch(function (err) {
            loadingOverlay.classList.remove('active');
            document.getElementById('btnSubmit').disabled = false;
            mostraAlertMsg('Errore di rete. Controlla la connessione e riprova.', 'danger');
        });
    });

    // =====================================================
    // SCHERMATA SUCCESSO CON TOKEN + PEC
    // =====================================================
    function mostraSuccessoConPec(token, publicUrl, emailSent, manageKey) {
        form.style.display = 'none';
        stepper.style.display = 'none';
        nascondiAlert();

        var successBox = document.getElementById('successBox');
        if (!successBox) return;

        // Dati utente dal form
        var userNome = document.getElementById('nome').value.trim();
        var userCognome = document.getElementById('cognome').value.trim();
        var userCF = document.getElementById('codice_fiscale').value.trim().toUpperCase();
        var userEmail = emailInput ? emailInput.value.trim() : '';
        var indirizzo = document.getElementById('indirizzo').value.trim();
        var tipoRifiuto = document.getElementById('tipo_rifiuto').value;
        var note = document.getElementById('note').value.trim();
        var tipoLabel = tipiRifiuto[tipoRifiuto] || tipoRifiuto;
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
        // A report waiting for approval cannot be sent to the municipality yet
        if (pecData.comune && pecData.comune.email_ordinaria && userEmail && !pecData.inAttesa) {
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
                            'data-call="inviaEmailComune" data-args="' + escapeAttr(JSON.stringify([token, manageKey || '', userEmail, pecData.comune.email_ordinaria, pecData.comune.nome_ente])) + '">' +
                            '&#9993; Invia email al Comune' +
                        '</button>' +
                        '<div id="emailComuneFeedback" style="display:none;"></div>' +
                    '</div>' +
                '</div>';
        }

        // ===== SEZIONE 2: COPIA PEC (pre-compilata) =====
        var pecOggetto = 'Segnalazione rifiuti abbandonati — ' + token + ' — ' + indirizzo;
        var pecCorpo = 'Spett.le ' + (pecData.comune ? pecData.comune.nome_ente : '[Nome Comune]') + ',\n\n' +
            'Il/La sottoscritto/a ' + nomeCompleto + ', C.F. ' + userCF + ', ' +
            'con la presente segnala la presenza di rifiuti abbandonati riscontrati in ' + indirizzo + '.\n\n' +
            'Tipo di rifiuto: ' + tipoLabel + '\n' +
            'Token segnalazione: ' + token + '\n' +
            'Data: ' + dataOggi + '\n';
        if (note) pecCorpo += 'Descrizione: ' + note + '\n';
        pecCorpo += '\nSi fa presente che tale situazione potrebbe configurare una violazione di:\n' +
            '- D.Lgs. 152/2006, Art. 192 (obblighi di gestione rifiuti)\n' +
            '- D.Lgs. 152/2006, Art. 255-256 (abbandono rifiuti, bonifica)\n' +
            '- L. 68/2015 (delitti contro l\'ambiente — ecoreati)\n\n' +
            'Si chiede pertanto di voler disporre gli opportuni accertamenti e adottare i provvedimenti necessari ' +
            'per la rimozione e lo smaltimento dei rifiuti ai sensi della normativa vigente.\n\n' +
            'Il dossier completo con documentazione fotografica e geolocalizzazione è disponibile al seguente link:\n' +
            (publicUrl || '') + '\n\n' +
            'Si allega inoltre il dossier PDF a questa comunicazione.\n\n' +
            'In attesa di cortese riscontro, si porgono distinti saluti.\n\n' +
            nomeCompleto + '\n' +
            (userEmail || '');

        var pecCopiaHtml = '';
        if (pecData.comune) {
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

            // PEC Comune
            if (pecData.comune.pec) {
                pecCopiaHtml += '<div class="pec-copy-field">' +
                    '<div class="pec-copy-field__label">PEC ' + escapeHtml(pecData.comune.nome_ente) + '</div>' +
                    '<div class="pec-copy-field__row">' +
                        '<code class="pec-copy-field__value">' + escapeHtml(pecData.comune.pec) + '</code>' +
                        '<button type="button" class="pec-copy-field__btn" data-call="copiaSuccesso" data-args="' + escapeAttr(JSON.stringify(['$this', pecData.comune.pec])) + '" title="Copia PEC">&#128203; Copia</button>' +
                    '</div>' +
                '</div>';
            }

            // Oggetto
            pecCopiaHtml += '<div class="pec-copy-field">' +
                '<div class="pec-copy-field__label">Oggetto</div>' +
                '<div class="pec-copy-field__row">' +
                    '<code class="pec-copy-field__value pec-copy-field__value--truncate">' + escapeHtml(pecOggetto) + '</code>' +
                    '<button type="button" class="pec-copy-field__btn" data-call="copiaSuccesso" data-args="' + escapeAttr(JSON.stringify(['$this', pecOggettoGlobal])) + '" title="Copia oggetto">&#128203; Copia</button>' +
                '</div>' +
            '</div>';

            // Corpo testo
            pecCopiaHtml += '<div class="pec-copy-field">' +
                '<div class="pec-copy-field__label">Testo della comunicazione</div>' +
                '<div class="pec-copy-field__row">' +
                    '<code class="pec-copy-field__value pec-copy-field__value--truncate">Spett.le ' + escapeHtml(pecData.comune ? pecData.comune.nome_ente : '...') + ', Il/La sottoscritto/a...</code>' +
                    '<button type="button" class="pec-copy-field__btn" data-call="copiaSuccesso" data-args="' + escapeAttr(JSON.stringify(['$this', pecCorpoGlobal])) + '" title="Copia testo">&#128203; Copia</button>' +
                '</div>' +
            '</div>';

            pecCopiaHtml += '</div>' +
                '<div class="pec-copy-reminder">' +
                    '<strong>&#128206; Ricorda:</strong> allega il file <code>PlasticPull_dossier_' + escapeHtml(token) + '.pdf</code> che hai appena scaricato alla PEC.' +
                '</div>' +
                '</div>' +
            '</div>';
        } else {
            pecCopiaHtml = '<div class="success-action-card">' +
                '<div class="success-action-card__body" style="text-align:center;padding:2rem;">' +
                    '<p style="color:#888;">Non abbiamo trovato automaticamente la PEC del Comune competente per questa zona. ' +
                    'Puoi cercarla su <a href="https://www.indicepa.gov.it/" target="_blank">IndicePA</a>.</p>' +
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
                '<h3 class="success-actions-section__title">Ora invia la segnalazione al Comune</h3>' +
                '<p class="success-actions-section__desc">Scegli come contattare il Comune competente.</p>' +
                emailComuneHtml +
                pecCopiaHtml +
            '</div>' +
            '<div class="text-center mt-5 mb-5">' +
                '<p class="text-muted mb-2" style="font-size:0.8rem;">' + (pecData.inAttesa ? 'La segnalazione sar&agrave; pubblicata dopo la verifica del gestore.' : 'La segnalazione &egrave; ora visibile sulla <a href="mappa">mappa pubblica</a>.') + '</p>' +
                '<button type="button" class="btn btn-primary btn-lg" data-call="goTo" data-args="' + escapeAttr(JSON.stringify(['segnala'])) + '">' +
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
    window.inviaEmailComune = function(token, manageKey, emailUtente, emailComune, nomeComune) {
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
                manage_key: manageKey,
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

    // For values placed inside a double-quoted attribute
    function escapeAttr(str) {
        return escapeHtml(str).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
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
