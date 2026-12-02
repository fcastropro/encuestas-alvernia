/* Formulario público por pasos. La validación se repite en el servidor; aquí solo mejora la experiencia. */
(function () {
    'use strict';

    const app = document.getElementById('survey-app');
    if (!app) return;

    const config = JSON.parse(app.dataset.config || '{}');
    const form = document.getElementById('survey-form');
    const steps = Array.from(form.querySelectorAll('.survey-step'));
    const nav = document.getElementById('survey-nav');
    const prevBtn = nav.querySelector('[data-action="prev"]');
    const nextBtn = nav.querySelector('[data-action="next"]');
    const submitBtn = document.getElementById('submit-button');
    const progressCard = document.getElementById('survey-progress-card');
    const progress = document.getElementById('survey-progress');
    const progressBar = document.getElementById('survey-progress-bar');
    const stepLabel = document.getElementById('survey-step-label');
    const stepCount = document.getElementById('survey-step-count');
    const live = document.getElementById('survey-live');
    const submitError = document.getElementById('submit-error');
    const storageKey = 'alv_survey_' + config.slug + '_v' + config.versionId;
    const coursesById = {};
    (config.courses || []).forEach(function (c) { coursesById[String(c.id)] = c; });

    let current = 0;
    let submitting = false;

    // ------------------------------------------------------------ Persistencia temporal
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
        } catch (e) { /* almacenamiento no disponible */ }
        return { key: newKey(), answers: {}, step: 0 };
    }

    const state = loadState();

    function saveState() {
        if (config.preview) return;
        try { sessionStorage.setItem(storageKey, JSON.stringify(state)); } catch (e) { /* ignorar */ }
    }

    // ------------------------------------------------------------ Lectura y escritura de respuestas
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
        if (type === 'dropdown') {
            const sel = q.querySelector('select');
            if (!sel.value) return null;
            const ans = { option: parseInt(sel.value, 10) };
            const opt = sel.selectedOptions[0];
            if (opt && opt.dataset.other === '1' && other && other.value.trim()) ans.other = other.value.trim();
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
        if (type === 'course_section') {
            const course = q.querySelector('[data-role="course"]');
            const section = q.querySelector('[data-role="section"]');
            if (!course || !course.value) return null;
            const ans = { course: parseInt(course.value, 10) };
            if (section && section.value) ans.section = parseInt(section.value, 10);
            return ans;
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
        } else if (type === 'dropdown') {
            q.querySelector('select').value = String(ans.option);
        } else if (type === 'multiple_choice') {
            (ans.options || []).forEach(function (id) {
                const input = q.querySelector('input[type="checkbox"][value="' + id + '"]');
                if (input) input.checked = true;
            });
        } else if (type === 'short_text' || type === 'long_text') {
            const field = q.querySelector('input[type="text"], textarea');
            field.value = ans.text || '';
            updateCounter(field);
        } else if (type === 'course_section') {
            const course = q.querySelector('[data-role="course"]');
            if (course) {
                course.value = String(ans.course || '');
                fillSections(q);
                const section = q.querySelector('[data-role="section"]');
                if (section && ans.section) section.value = String(ans.section);
            }
        }
        if (other && ans.other) other.value = ans.other;
        toggleOther(q);
    }

    // ------------------------------------------------------------ Comportamientos de campos
    function toggleOther(q) {
        const wrapper = q.querySelector('.other-wrapper');
        if (!wrapper) return;
        let show = false;
        q.querySelectorAll('input[data-other="1"]').forEach(function (i) { if (i.checked) show = true; });
        const sel = q.querySelector('select');
        if (sel && sel.selectedOptions[0] && sel.selectedOptions[0].dataset.other === '1') show = true;
        wrapper.classList.toggle('d-none', !show);
    }

    function fillSections(q) {
        const course = q.querySelector('[data-role="course"]');
        const section = q.querySelector('[data-role="section"]');
        if (!course || !section) return;
        const data = coursesById[course.value];
        section.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        if (!data) {
            placeholder.textContent = 'Selecciona el curso primero';
            section.appendChild(placeholder);
            section.disabled = true;
            return;
        }
        if (!data.sections.length) {
            placeholder.textContent = 'Sin paralelos registrados';
            section.appendChild(placeholder);
            section.disabled = true;
            return;
        }
        placeholder.textContent = 'Selecciona tu paralelo';
        section.appendChild(placeholder);
        data.sections.forEach(function (s) {
            const opt = document.createElement('option');
            opt.value = String(s.id);
            opt.textContent = s.name;
            section.appendChild(opt);
        });
        section.disabled = false;
    }

    function updateCounter(field) {
        const target = field.dataset.counter && document.querySelector(field.dataset.counter);
        if (target) target.textContent = String(field.value.length);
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
        if (ev.target.dataset.role === 'course') fillSections(q);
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

    function persist(q) {
        const ans = readAnswer(q);
        if (ans) state.answers[q.dataset.questionId] = ans; else delete state.answers[q.dataset.questionId];
        saveState();
    }

    // ------------------------------------------------------------ Condiciones de visualización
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
        steps.forEach(function (step) {
            if (step.dataset.step !== 'section') return;
            const sectionVisible = passes(JSON.parse(step.dataset.conditions || '[]'), effective);
            step.dataset.visible = sectionVisible ? '1' : '0';
            let anyVisible = false;
            questionEls(step).forEach(function (q) {
                const visible = sectionVisible && passes(JSON.parse(q.dataset.conditions || '[]'), effective);
                q.hidden = !visible;
                q.dataset.visible = visible ? '1' : '0';
                if (visible) {
                    anyVisible = true;
                    effective[parseInt(q.dataset.questionId, 10)] = selectedOptions(q);
                }
            });
            if (!anyVisible) step.dataset.visible = '0';
        });
        updateProgress();
    }

    function visibleSteps() {
        return steps.filter(function (s) { return s.dataset.step !== 'section' || s.dataset.visible === '1'; });
    }

    // ------------------------------------------------------------ Validación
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
        const ans = readAnswer(q);
        const type = q.dataset.type;
        const required = q.dataset.required === '1';
        if (type === 'course_section') {
            const course = q.querySelector('[data-role="course"]');
            if (!course) return true;
            if (required && !course.value) { setError(q, 'Selecciona tu curso.'); return false; }
            const section = q.querySelector('[data-role="section"]');
            if (required && course.value && section && !section.disabled && !section.value) { setError(q, 'Selecciona tu paralelo.'); return false; }
            return true;
        }
        if (required && !ans) {
            const msg = type === 'multiple_choice' ? 'Selecciona al menos una opción.'
                : type === 'likert' ? 'Selecciona una calificación o "No aplica".'
                : (type === 'short_text' || type === 'long_text') ? 'Esta pregunta es obligatoria.' : 'Selecciona una opción.';
            setError(q, msg);
            return false;
        }
        const field = q.querySelector('input[type="text"]:not([data-role]), textarea');
        if (field && field.maxLength > 0 && field.value.length > field.maxLength) {
            setError(q, 'El texto supera el máximo permitido.');
            return false;
        }
        return true;
    }

    function validateStep(step) {
        let firstInvalid = null;
        questionEls(step).forEach(function (q) {
            if (q.hidden) { clearError(q); return; }
            if (!validateQuestion(q) && !firstInvalid) firstInvalid = q;
        });
        if (firstInvalid) {
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const focusable = firstInvalid.querySelector('input:not([type="hidden"]), select, textarea');
            if (focusable) focusable.focus({ preventScroll: true });
            announce('Hay preguntas pendientes en esta sección.');
            return false;
        }
        return true;
    }

    // ------------------------------------------------------------ Navegación
    function announce(text) {
        live.textContent = '';
        setTimeout(function () { live.textContent = text; }, 50);
    }

    function showStep(index, focus) {
        const list = visibleSteps();
        current = Math.max(0, Math.min(index, list.length - 1));
        steps.forEach(function (s) { s.classList.add('d-none'); });
        const step = list[current];
        step.classList.remove('d-none');
        const isWelcome = step.dataset.step === 'welcome';
        const isReview = step.dataset.step === 'review';
        nav.classList.toggle('d-none', isWelcome);
        progressCard.classList.toggle('d-none', isWelcome);
        nextBtn.classList.toggle('d-none', isReview);
        prevBtn.disabled = current === 0;
        if (isReview) updateReview();
        updateProgress();
        state.step = current;
        saveState();
        if (focus !== false) {
            const heading = step.querySelector('h1, h2');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            if (heading) heading.focus({ preventScroll: true });
        }
    }

    function updateProgress() {
        const list = visibleSteps();
        const sections = list.filter(function (s) { return s.dataset.step === 'section'; });
        const step = list[current];
        if (!step) return;
        const total = sections.length;
        let pos = sections.indexOf(step) + 1;
        if (step.dataset.step === 'review') pos = total;
        const pct = step.dataset.step === 'review' ? 100 : Math.round(((pos - 1) / Math.max(total, 1)) * 100);
        progressBar.style.width = pct + '%';
        progress.setAttribute('aria-valuenow', String(pct));
        stepLabel.textContent = step.dataset.step === 'review' ? 'Revisión y envío' : (step.dataset.title || '');
        stepCount.textContent = step.dataset.step === 'review' ? 'Listo para enviar' : 'Sección ' + pos + ' de ' + total;
    }

    function updateReview() {
        const visible = questionEls().filter(function (q) { return !q.hidden; });
        const answered = visible.filter(function (q) { return readAnswer(q) !== null; }).length;
        document.getElementById('review-summary').textContent = 'Respondiste ' + answered + ' de ' + visible.length + ' preguntas que aplican a tu caso.';
    }

    app.addEventListener('click', function (ev) {
        const btn = ev.target.closest('[data-action]');
        if (!btn) return;
        const action = btn.dataset.action;
        if (action === 'start') {
            showStep(1);
        } else if (action === 'next') {
            const step = visibleSteps()[current];
            if (step.dataset.step === 'section' && !validateStep(step)) return;
            showStep(current + 1);
        } else if (action === 'prev') {
            showStep(current - 1);
        }
    });

    // ------------------------------------------------------------ Envío
    function collectPayload() {
        const answers = {};
        questionEls().forEach(function (q) {
            if (q.hidden) return;
            const ans = readAnswer(q);
            if (ans) answers[q.dataset.questionId] = ans;
        });
        return { form_token: config.formToken, idempotency_key: state.key, answers: answers };
    }

    function showServerErrors(errors) {
        let firstStepIndex = null;
        const list = visibleSteps();
        Object.keys(errors).forEach(function (qid) {
            const q = form.querySelector('.question[data-question-id="' + CSS.escape(qid) + '"]');
            if (!q) return;
            setError(q, errors[qid]);
            const idx = list.indexOf(q.closest('.survey-step'));
            if (idx !== -1 && (firstStepIndex === null || idx < firstStepIndex)) firstStepIndex = idx;
        });
        if (firstStepIndex !== null) showStep(firstStepIndex);
    }

    function setSubmitting(on) {
        submitting = on;
        submitBtn.disabled = on;
        prevBtn.disabled = on;
        submitBtn.innerHTML = on
            ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Enviando...'
            : '<i class="bi bi-send" aria-hidden="true"></i> Enviar respuestas';
    }

    form.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        if (submitting || config.preview) return;
        submitError.classList.add('d-none');

        const list = visibleSteps();
        for (let i = 0; i < list.length; i++) {
            if (list[i].dataset.step === 'section' && !validateStep(list[i])) { showStep(i); return; }
        }

        const confirm = await Swal.fire({
            title: '¿Enviar tus respuestas?',
            text: 'Una vez enviadas no podrás modificarlas.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, enviar',
            cancelButtonText: 'Revisar',
            reverseButtons: true,
            focusCancel: false,
            customClass: { confirmButton: 'btn btn-success btn-lg mx-1', cancelButton: 'btn btn-outline-secondary btn-lg mx-1' },
            buttonsStyling: false,
        });
        if (!confirm.isConfirmed) return;

        setSubmitting(true);
        try {
            const res = await fetch(config.submitUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(collectPayload()),
            });
            let data = {};
            try { data = await res.json(); } catch (e) { data = {}; }
            if (res.ok && data.ok) {
                try { sessionStorage.removeItem(storageKey); } catch (e) { /* ignorar */ }
                window.location.assign(data.redirect || '/encuesta/gracias');
                return;
            }
            setSubmitting(false);
            if (res.status === 422 && data.errors) {
                showServerErrors(data.errors);
                Swal.fire({ icon: 'warning', title: 'Revisa tus respuestas', text: data.message || 'Hay preguntas con observaciones.', confirmButtonText: 'Entendido' });
                return;
            }
            const message = data.message || 'No pudimos registrar tu respuesta. Inténtalo nuevamente.';
            submitError.textContent = message;
            submitError.classList.remove('d-none');
            Swal.fire({
                icon: 'error', title: 'No se pudo enviar', text: message,
                confirmButtonText: (res.status === 419 || res.status === 409) ? 'Recargar página' : 'Entendido',
            }).then(function () {
                if (res.status === 419 || res.status === 409) window.location.reload();
            });
        } catch (e) {
            setSubmitting(false);
            const message = 'No hay conexión con el servidor. Verifica tu conexión e inténtalo nuevamente; tus respuestas se conservan.';
            submitError.textContent = message;
            submitError.classList.remove('d-none');
            Swal.fire({ icon: 'error', title: 'Sin conexión', text: message, confirmButtonText: 'Entendido' });
        }
    });

    // ------------------------------------------------------------ Inicio
    questionEls().forEach(function (q) { writeAnswer(q, state.answers[q.dataset.questionId]); });
    applyVisibility();
    showStep(state.step > 0 ? state.step : 0, false);
    saveState();
})();
