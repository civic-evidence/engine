// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

// Declarative event handlers. The pages carry no inline JavaScript, so the
// Content-Security-Policy can refuse inline scripts and event attributes.
//   data-call="name" data-args='[...]'   click: calls a function of the page
//   data-call-submit="name"              submit: calls it with the event
//   data-confirm="question"              asks before a click or a submit
//   data-prevent                         cancels the default action of the click
// In data-args the string "$this" stands for the element and "$data-x" for
// its attribute data-x. Only the functions listed below can be called.
(function () {
    'use strict';
    if (window.__actionsReady) { return; }
    window.__actionsReady = true;

    var builtin = {
        submitOnce: function (label) {
            this.disabled = true;
            if (label) { this.textContent = label; }
            this.form.submit();
        },
        fillField: function (selector, value) {
            var field = document.querySelector(selector);
            if (field) { field.value = value; }
        },
        closeWelcome: function (id, key) {
            var box = document.getElementById(id);
            if (box) { box.classList.remove('active'); }
            try { sessionStorage.setItem(key, '1'); } catch (e) { /* storage not available */ }
        },
        goTo: function (url) { window.location.href = url; }
    };
    var allowed = ['accettaCookie', 'accettaTermini', 'aggiungiNota', 'chiudiModalTermini', 'copiaLink', 'copiaSuccesso', 'copiaTemplate', 'copiaTestoBtn', 'goToStep', 'inviaEmailComune', 'inviaEmailVisitatore', 'rifiutaCookie'];

    function resolve(name) {
        if (Object.prototype.hasOwnProperty.call(builtin, name)) { return builtin[name]; }
        if (allowed.indexOf(name) !== -1 && typeof window[name] === 'function') { return window[name]; }
        return null;
    }

    function argsOf(el) {
        var list = [];
        try { list = el.dataset.args ? JSON.parse(el.dataset.args) : []; } catch (e) { list = []; }
        return list.map(function (a) {
            if (a === '$this') { return el; }
            if (typeof a === 'string' && a.indexOf('$data-') === 0) { return el.getAttribute(a.slice(1)); }
            return a;
        });
    }

    document.addEventListener('click', function (event) {
        var el = event.target.closest ? event.target.closest('[data-call], [data-confirm]') : null;
        if (!el || el.tagName === 'FORM') { return; }
        if (el.dataset.confirm && !window.confirm(el.dataset.confirm)) { event.preventDefault(); return; }
        if (!el.dataset.call) { return; }
        var fn = resolve(el.dataset.call);
        if (!fn) { return; }
        var result = fn.apply(el, argsOf(el));
        if (result === false || el.hasAttribute('data-prevent')) { event.preventDefault(); }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.dataset) { return; }
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
        if (form.dataset.callSubmit) {
            var fn = resolve(form.dataset.callSubmit);
            if (fn && fn.call(form, event) === false) { event.preventDefault(); }
        }
    });
})();
