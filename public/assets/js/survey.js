/* Encuesta pública de una sola página. Validación también en servidor. */
(function () {
    'use strict';

    const app = document.getElementById('survey-app');
    if (!app) return;

    const config = JSON.parse(app.dataset.config || '{}');
    const form = document.getElementById('survey-form');
    const submitBtn = document.getElementById('submit-button');
    const submitError = document.getElementById('submit-error');
    const live = document.getElementById('survey-live');
    const storageKey = 'alv_survey_' + config.slug + '_v' + config.versionId;
    let submitting = false;

    function newKey() {
        if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
        const a = new Uint8Array(16);
        crypto.getRandomValues(a);
        return Array.from(a, function (b) { return b.toString(16).padStart(2, '0'); }).join('');
    }

    function loadState() {
        try {
            const raw = sessionStorage.getItem(storageKey);
            const parsed = raw ? JSON.parse(raw) : null;
            if (parsed && parsed.key && parsed.answers) return parsed;
        } catch (e) { /* ignore */ }
        return { key: newKey(), answers: {} };
    }

    const state = loadState();

    function saveState() {
        if (config.preview) return;
        try { sessionStorage.setItem(storageKey, JSON.stringify(state)); } catch (e) { /* ignore */ }
    }

    function questionEls(scope) {
        return Array.from((scope || form).querySelectorAll('.question'));
    }

    function readAnswer(q) {
        const type = q.dataset.type;
        const other = q.querySelector('[data-role="other"]');
        if (type === 'single_choice' || type === 'yes_no') {
            const checked = q.querySelector('input[type="radio"]:checked');
            if (!checked) return null;
            const ans = { option: parseInt(checked.value, 10) };
            if (checked.dataset.other === '1' && other && other.value.trim()) ans.other = other.value.trim();
            return ans;
        }
        if (type === 'multiple_choice') {
            const checked = Array.from(q.querySelectorAll('input[type="checkbox"]:checked'));
            if (!checked.length) return null;
            const ans = { options: checked.map(function (c) { return parseInt(c.value, 10); }) };
            if (checked.some(function (c) { return c.dataset.other === '1'; }) && other && other.value.trim()) ans.other = other.value.trim();
            return ans;
        }
        if (type === 'likert') {
            const checked = q.querySelector('input[type="radio"]:checked');
            if (!checked) return null;
            return checked.value === 'na' ? { na: true } : { value: parseInt(checked.value, 10) };
        }
        if (type === 'short_text' || type === 'long_text') {
            const field = q.querySelector('input[type="text"], textarea');
            const text = field.value.trim();
            return text ? { text: text } : null;
        }
        return null;
    }

    function selectedOptions(q) {
        const ans = readAnswer(q);
        if (!ans) return [];
        if (ans.option) return [ans.option];
        if (ans.options) return ans.options;
        return [];
    }

    function writeAnswer(q, ans) {
        if (!ans) return;
        const type = q.dataset.type;
        const other = q.querySelector('[data-role="other"]');
        if (type === 'single_choice' || type === 'yes_no' || type === 'likert') {
            const value = ans.na ? 'na' : String(ans.option || ans.value);
            const input = q.querySelector('input[type="radio"][value="' + CSS.escape(value) + '"]');
            if (input) input.checked = true;
        } else if (type === 'multiple_choice') {
            (ans.options || []).forEach(function (id) {
                const input = q.querySelector('input[type="checkbox"][value="' + id + '"]');
                if (input) input.checked = true;
            });
        } else if (type === 'short_text' || type === 'long_text') {
            const field = q.querySelector('input[type="text"], textarea');
            field.value = ans.text || '';
            updateCounter(field);
        }
        if (other && ans.other) other.value = ans.other;
        toggleOther(q);
    }

    function toggleOther(q) {
        const wrapper = q.querySelector('.other-wrapper');
        if (!wrapper) return;
        let show = false;
        q.querySelectorAll('input[data-other="1"]').forEach(function (i) { if (i.checked) show = true; });
        wrapper.classList.toggle('d-none', !show);
    }

    function updateCounter(field) {
        const target = field.dataset.counter && document.querySelector(field.dataset.counter);
        if (target) target.textContent = String(field.value.length);
    }

    function persist(q) {
        const ans = readAnswer(q);
        if (ans) state.answers[q.dataset.questionId] = ans; else delete state.answers[q.dataset.questionId];
        saveState();
    }

    function passes(conditions, effective) {
        for (let i = 0; i < conditions.length; i++) {
            const c = conditions[i];
            const selected = (effective[c.q] || []).indexOf(c.o) !== -1;
            if (c.op === 'selected' && !selected) return false;
            if (c.op === 'not_selected' && selected) return false;
        }
        return true;
    }

    function applyVisibility() {
        const effective = {};
        form.querySelectorAll('.survey-section').forEach(function (section) {
            const sectionVisible = passes(JSON.parse(section.dataset.conditions || '[]'), effective);
            questionEls(section).forEach(function (q) {
                const visible = sectionVisible && passes(JSON.parse(q.dataset.conditions || '[]'), effective);
                q.hidden = !visible;
                q.dataset.visible = visible ? '1' : '0';
                if (!visible) {
                    clearError(q);
                } else {
                    effective[parseInt(q.dataset.questionId, 10)] = selectedOptions(q);
                }
            });
        });
    }

    function setError(q, message) {
        const box = q.querySelector('.question-error');
        box.textContent = message;
        q.classList.add('has-error');
        q.setAttribute('aria-invalid', 'true');
    }

    function clearError(q) {
        const box = q.querySelector('.question-error');
        if (box) box.textContent = '';
        q.classList.remove('has-error');
        q.removeAttribute('aria-invalid');
    }

    function validateQuestion(q) {
        clearError(q);
        if (q.dataset.visible !== '1') return true;
        const ans = readAnswer(q);
        const required = q.dataset.required === '1';
        if (required && !ans) {
            setError(q, 'Esta pregunta es obligatoria.');
            return false;
        }
        return true;
    }

    function validateAll() {
        applyVisibility();
        let ok = true;
        let first = null;
        questionEls().forEach(function (q) {
            if (!validateQuestion(q)) {
                ok = false;
                if (!first) first = q;
            }
        });
        if (first) {
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const focusable = first.querySelector('input, select, textarea, button');
            if (focusable) focusable.focus({ preventScroll: true });
        }
        return ok;
    }

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showSubmitError(message) {
        if (!submitError) return;
        submitError.textContent = message;
        submitError.classList.remove('d-none');
    }

    function clearSubmitError() {
        if (!submitError) return;
        submitError.textContent = '';
        submitError.classList.add('d-none');
    }

    form.addEventListener('change', function (ev) {
        const q = ev.target.closest('.question');
        if (!q) return;
        if (ev.target.type === 'checkbox' && ev.target.checked) {
            const boxes = q.querySelectorAll('input[type="checkbox"]');
            if (ev.target.dataset.exclusive === '1') {
                boxes.forEach(function (b) { if (b !== ev.target) b.checked = false; });
            } else {
                boxes.forEach(function (b) { if (b.dataset.exclusive === '1') b.checked = false; });
            }
        }
        toggleOther(q);
        clearError(q);
        persist(q);
        applyVisibility();
    });

    form.addEventListener('input', function (ev) {
        const q = ev.target.closest('.question');
        if (!q) return;
        if (ev.target.dataset.counter) updateCounter(ev.target);
        persist(q);
    });

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (config.preview || submitting) return;
        clearSubmitError();
        if (!validateAll()) {
            if (live) live.textContent = 'Revise las preguntas marcadas.';
            return;
        }

        const answers = {};
        questionEls().forEach(function (q) {
            if (q.dataset.visible !== '1') return;
            const ans = readAnswer(q);
            if (ans) answers[q.dataset.questionId] = ans;
        });

        submitting = true;
        submitBtn.disabled = true;
        submitBtn.classList.add('disabled');
        const original = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Enviando…';

        fetch(config.submitUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                form_token: config.formToken,
                idempotency_key: state.key,
                answers: answers
            })
        }).then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            }).catch(function () {
                return { ok: res.ok, status: res.status, data: {} };
            });
        }).then(function (result) {
            if (result.ok && result.data && result.data.redirect) {
                try { sessionStorage.removeItem(storageKey); } catch (e) { /* ignore */ }
                window.location.href = result.data.redirect;
                return;
            }
            const msg = (result.data && (result.data.message || result.data.error)) || 'No fue posible enviar la encuesta. Inténtelo nuevamente.';
            showSubmitError(msg);
            submitting = false;
            submitBtn.disabled = false;
            submitBtn.classList.remove('disabled');
            submitBtn.innerHTML = original;
        }).catch(function () {
            showSubmitError('Error de conexión. Verifique su red e inténtelo nuevamente.');
            submitting = false;
            submitBtn.disabled = false;
            submitBtn.classList.remove('disabled');
            submitBtn.innerHTML = original;
        });
    });

    // Restaurar respuestas temporales
    questionEls().forEach(function (q) {
        if (state.answers[q.dataset.questionId]) writeAnswer(q, state.answers[q.dataset.questionId]);
        const field = q.querySelector('[data-counter]');
        if (field) updateCounter(field);
        toggleOther(q);
    });
    applyVisibility();
})();
