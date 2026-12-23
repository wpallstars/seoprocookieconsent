/**
 * SEO Pro Cookie Consent: front-end Personal Data Request (DSAR) form handler.
 * Works on cached pages with zero nonces or user-specific HTML.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 * SPDX-FileCopyrightText: 2026 Marcus Quinn
 * Additional terms (GPL-3.0 section 7(b)): ATTRIBUTION.txt
 * Provenance: wpas-647035161c3dc0ef. Copies, even of part, keep these lines.
 */
(function () {
    'use strict';

    var cfg = window.spccDataRequest || {};

    function readCookie(name) {
        if (!name || !document.cookie) {
            return '';
        }
        var prefix = name + '=';
        var parts = document.cookie.split(';');
        for (var i = 0; i < parts.length; i++) {
            var part = parts[i].trim();
            if (part.indexOf(prefix) === 0) {
                return part.slice(prefix.length);
            }
        }
        return '';
    }

    function readConsentId() {
        var raw = readCookie(cfg.cookie || 'spcc_consent');
        if (!raw) {
            return '';
        }
        try {
            var parsed = JSON.parse(decodeURIComponent(raw));
            if (parsed && typeof parsed.id === 'string' && /^[a-f0-9]{32}$/.test(parsed.id)) {
                return parsed.id;
            }
        } catch (e) {
            return '';
        }
        return '';
    }

    function i18n(key, fallback) {
        return cfg.i18n && cfg.i18n[key] ? cfg.i18n[key] : fallback;
    }

    function setStatus(box, text, kind) {
        if (!box) {
            return;
        }
        box.textContent = text;
        box.className = 'spcc-dsar__status' + (kind ? ' spcc-dsar__status--' + kind : '');
        box.hidden = !text;
    }

    function checkedValues(form, name) {
        var out = [];
        var boxes = form.querySelectorAll('input[name="' + name + '"]:checked');
        for (var i = 0; i < boxes.length; i++) {
            out.push(boxes[i].value);
        }
        return out;
    }

    function fieldValue(form, selector) {
        var el = form.querySelector(selector);
        return el && typeof el.value === 'string' ? el.value : '';
    }

    function collectPayload(form, loadedAt) {
        var behalf = form.querySelector('input[name="on_behalf_of"]:checked');
        return {
            on_behalf_of: behalf ? behalf.value : 'self',
            request_types: checkedValues(form, 'request_types[]'),
            relationships: checkedValues(form, 'relationships[]'),
            relationship_other: fieldValue(form, 'input[name="relationship_other"]'),
            requester_name: fieldValue(form, 'input[name="requester_name"]'),
            requester_email: fieldValue(form, 'input[name="requester_email"]'),
            requester_phone: fieldValue(form, 'input[name="requester_phone"]'),
            subject_name: fieldValue(form, 'input[name="subject_name"]'),
            subject_email: fieldValue(form, 'input[name="subject_email"]'),
            consent_id: fieldValue(form, 'input[name="consent_id"]'),
            notes: fieldValue(form, 'textarea[name="notes"]'),
            confirm: true,
            website: fieldValue(form, 'input[name="website"]'),
            elapsed_ms: Math.max(0, Date.now() - loadedAt),
            turnstile: fieldValue(form, 'input[name="cf-turnstile-response"]')
        };
    }

    function resetTurnstile() {
        if (window.turnstile && typeof window.turnstile.reset === 'function') {
            try {
                window.turnstile.reset();
            } catch (e) {
                // Ignore reset errors if widget was not rendered.
            }
        }
    }

    function prefillConsent(form) {
        var consentWrap = form.querySelector('.spcc-dsar__consent-id');
        var consentInput = form.querySelector('input[name="consent_id"]');
        if (!consentWrap || !consentInput || !cfg.records) {
            return;
        }
        var id = readConsentId();
        if (id) {
            consentInput.value = id;
            consentWrap.hidden = false;
        }
    }

    function toggleBehalf(form) {
        var otherGroup = form.querySelector('.spcc-dsar__other');
        var subjectName = form.querySelector('input[name="subject_name"]');
        var subjectEmail = form.querySelector('input[name="subject_email"]');
        var selected = form.querySelector('input[name="on_behalf_of"]:checked');
        var isOther = !!(selected && selected.value === 'other');
        if (otherGroup) {
            otherGroup.hidden = !isOther;
        }
        if (subjectName) {
            subjectName.required = isOther;
        }
        if (subjectEmail) {
            subjectEmail.required = isOther;
        }
    }

    function toggleRelationshipOther(form) {
        var box = form.querySelector('input[name="relationships[]"][value="other"]');
        var wrap = form.querySelector('.spcc-dsar__relationship-other');
        var input = form.querySelector('input[name="relationship_other"]');
        var checked = !!(box && box.checked);
        if (wrap) {
            wrap.hidden = !checked;
        }
        if (input) {
            input.required = checked;
            if (!checked) {
                input.value = '';
            }
        }
    }

    function initTurnstile(form) {
        var widget = form.querySelector('.cf-turnstile');
        if (!widget) {
            return;
        }
        if (cfg.turnstileSuffix) {
            window.cfturnstileQueue = window.cfturnstileQueue || [];
            if (window.cfturnstileQueue.indexOf(cfg.turnstileSuffix) === -1) {
                window.cfturnstileQueue.push(cfg.turnstileSuffix);
            }
            if (typeof window.cfturnstileRender === 'function') {
                window.cfturnstileRender();
                return;
            }
        }
        var attempts = 0;
        var timer = window.setInterval(function () {
            attempts += 1;
            if (widget.querySelector('iframe, input[name="cf-turnstile-response"]')) {
                window.clearInterval(timer);
                return;
            }
            if (window.turnstile && typeof window.turnstile.render === 'function') {
                window.clearInterval(timer);
                try {
                    window.turnstile.render(widget, {
                        sitekey: widget.getAttribute('data-sitekey') || '',
                        theme: widget.getAttribute('data-theme') || 'auto',
                        action: widget.getAttribute('data-action') || 'spcc_data_request'
                    });
                } catch (e) {
                    // Ignore duplicate explicit render attempts.
                }
            } else if (attempts >= 40) {
                window.clearInterval(timer);
            }
        }, 250);
    }

    function sendRequest(form, status, submit, state) {
        var payload = collectPayload(form, state.loadedAt);
        if (!payload.request_types.length) {
            setStatus(status, i18n('needType', 'Please choose at least one request type.'), 'error');
            return;
        }
        if (payload.relationships.indexOf('other') !== -1 && !payload.relationship_other.trim()) {
            setStatus(status, i18n('needOtherRel', 'Please specify your relationship when selecting "Other".'), 'error');
            return;
        }
        var confirmBox = form.querySelector('input[name="confirm"]');
        if (!confirmBox || !confirmBox.checked) {
            setStatus(status, i18n('needConfirm', 'Please confirm the declaration before submitting.'), 'error');
            return;
        }
        if (submit) {
            submit.disabled = true;
        }
        setStatus(status, i18n('sending', 'Sending request…'), 'info');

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
                    toggleBehalf(form);
                    toggleRelationshipOther(form);
                    state.loadedAt = Date.now();
                    setStatus(status, res.body.message, 'success');
                } else {
                    var msg = (res.body && res.body.message) || i18n('failed', 'Could not submit your request. Please check your details and try again.');
                    setStatus(status, msg, 'error');
                }
            })
            .catch(function () {
                setStatus(status, i18n('failed', 'Could not submit your request. Please try again later.'), 'error');
            })
            .finally(function () {
                if (submit) {
                    submit.disabled = false;
                }
                resetTurnstile();
            });
    }

    function initForm(form) {
        if (!cfg.endpoint) {
            return;
        }
        var state = { loadedAt: Date.now() };
        var status = form.querySelector('.spcc-dsar__status');
        var submit = form.querySelector('button[type="submit"]');
        prefillConsent(form);

        var radios = form.querySelectorAll('input[name="on_behalf_of"]');
        for (var r = 0; r < radios.length; r++) {
            radios[r].addEventListener('change', function () {
                toggleBehalf(form);
            });
        }
        toggleBehalf(form);

        var otherRel = form.querySelector('input[name="relationships[]"][value="other"]');
        if (otherRel) {
            otherRel.addEventListener('change', function () {
                toggleRelationshipOther(form);
            });
        }
        toggleRelationshipOther(form);
        initTurnstile(form);

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            setStatus(status, '', '');
            sendRequest(form, status, submit, state);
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
})();
