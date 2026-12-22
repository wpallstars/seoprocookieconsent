/**
 * SEO Pro Cookie Consent: page-cache-safe front-end handler for the Personal
 * Data Request (DSAR) form. Reads optional consent ID from the visitor's own
 * spcc_consent cookie in the browser (never from server-rendered HTML) and
 * submits JSON to the same-origin REST endpoint.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 * SPDX-FileCopyrightText: 2026 Marcus Quinn
 * Additional terms (GPL-3.0 section 7(b)): ATTRIBUTION.txt
 * Provenance: wpas-647035161c3dc0ef. Copies, even of part, keep these lines.
 */
(function () {
    'use strict';

    var cfg = window.spccDataRequest || {};
    if (!cfg.endpoint) {
        return;
    }

    function readConsentId() {
        var name = cfg.cookie || 'spcc_consent';
        var pairs = document.cookie ? document.cookie.split(';') : [];
        for (var i = 0; i < pairs.length; i++) {
            var part = pairs[i].trim();
            if (part.indexOf(name + '=') === 0) {
                try {
                    var parsed = JSON.parse(decodeURIComponent(part.slice(name.length + 1)));
                    if (parsed && typeof parsed.id === 'string' && /^[a-f0-9]{32}$/.test(parsed.id)) {
                        return parsed.id;
                    }
                } catch (e) {
                    return '';
                }
            }
        }
        return '';
    }

    function setStatus(el, text, kind) {
        if (!el) {
            return;
        }
        el.textContent = text || '';
        el.className = 'spcc-dsar__status' + (kind ? ' spcc-dsar__status--' + kind : '');
        el.hidden = !text;
    }

    function initForm(form) {
        if (form.dataset.spccDsarInit === '1') {
            return;
        }
        form.dataset.spccDsarInit = '1';

        var loadedAt = Date.now();
        var status = form.querySelector('.spcc-dsar__status');
        var submit = form.querySelector('button[type="submit"]');
        var otherGroup = form.querySelector('.spcc-dsar__other');
        var subjectName = form.querySelector('input[name="subject_name"]');
        var subjectEmail = form.querySelector('input[name="subject_email"]');
        var consentWrap = form.querySelector('.spcc-dsar__consent-id');
        var consentInput = form.querySelector('input[name="consent_id"]');

        if (consentInput && cfg.records) {
            var existingId = readConsentId();
            if (existingId) {
                consentInput.value = existingId;
                if (consentWrap) {
                    consentWrap.hidden = false;
                }
            }
        }

        function syncBehalf() {
            var selected = form.querySelector('input[name="on_behalf_of"]:checked');
            var isOther = selected && selected.value === 'other';
            if (otherGroup) {
                otherGroup.hidden = !isOther;
            }
            if (subjectName) {
                subjectName.required = !!isOther;
            }
            if (subjectEmail) {
                subjectEmail.required = !!isOther;
            }
        }

        var radios = form.querySelectorAll('input[name="on_behalf_of"]');
        for (var r = 0; r < radios.length; r++) {
            radios[r].addEventListener('change', syncBehalf);
        }
        syncBehalf();

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            setStatus(status, '', '');

            var types = [];
            var typeBoxes = form.querySelectorAll('input[name="request_types[]"]:checked');
            for (var t = 0; t < typeBoxes.length; t++) {
                types.push(typeBoxes[t].value);
            }
            if (!types.length) {
                setStatus(status, cfg.i18n && cfg.i18n.needType ? cfg.i18n.needType : 'Please choose at least one request type.', 'error');
                return;
            }

            var rels = [];
            var relBoxes = form.querySelectorAll('input[name="relationships[]"]:checked');
            for (var k = 0; k < relBoxes.length; k++) {
                rels.push(relBoxes[k].value);
            }

            var confirmBox = form.querySelector('input[name="confirm"]');
            if (!confirmBox || !confirmBox.checked) {
                setStatus(status, cfg.i18n && cfg.i18n.needConfirm ? cfg.i18n.needConfirm : 'Please confirm the declaration before submitting.', 'error');
                return;
            }

            var behalfInput = form.querySelector('input[name="on_behalf_of"]:checked');
            var turnstileField = form.querySelector('input[name="cf-turnstile-response"]');
            var hpField = form.querySelector('input[name="website"]');

            var payload = {
                on_behalf_of: behalfInput ? behalfInput.value : 'self',
                request_types: types,
                relationships: rels,
                requester_name: (form.querySelector('input[name="requester_name"]') || {}).value || '',
                requester_email: (form.querySelector('input[name="requester_email"]') || {}).value || '',
                requester_phone: (form.querySelector('input[name="requester_phone"]') || {}).value || '',
                subject_name: subjectName ? subjectName.value : '',
                subject_email: subjectEmail ? subjectEmail.value : '',
                consent_id: consentInput ? consentInput.value : '',
                notes: (form.querySelector('textarea[name="notes"]') || {}).value || '',
                confirm: true,
                website: hpField ? hpField.value : '',
                elapsed_ms: Math.max(0, Date.now() - loadedAt),
                turnstile: turnstileField ? turnstileField.value : ''
            };

            if (submit) {
                submit.disabled = true;
            }
            setStatus(status, cfg.i18n && cfg.i18n.sending ? cfg.i18n.sending : 'Sending request…', 'info');

            fetch(cfg.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
                .then(function (response) {
                    return response.json().catch(function () {
                        return {};
                    }).then(function (body) {
                        return { ok: response.ok, body: body };
                    });
                })
                .then(function (res) {
                    if (res.ok && res.body && res.body.message) {
                        form.reset();
                        syncBehalf();
                        loadedAt = Date.now();
                        setStatus(status, res.body.message, 'success');
                    } else {
                        var errMsg = (res.body && res.body.message) || (cfg.i18n && cfg.i18n.failed) || 'Could not submit your request. Please check your details and try again.';
                        setStatus(status, errMsg, 'error');
                    }
                })
                .catch(function () {
                    setStatus(status, (cfg.i18n && cfg.i18n.failed) || 'Could not submit your request. Please try again later.', 'error');
                })
                .finally(function () {
                    if (submit) {
                        submit.disabled = false;
                    }
                    if (window.turnstile && typeof window.turnstile.reset === 'function') {
                        try {
                            window.turnstile.reset();
                        } catch (e) {
                            // Ignore reset errors if widget was not rendered.
                        }
                    }
                });
        });
    }

    function boot() {
        var forms = document.querySelectorAll('.spcc-dsar__form');
        for (var i = 0; i < forms.length; i++) {
            initForm(forms[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
}());
