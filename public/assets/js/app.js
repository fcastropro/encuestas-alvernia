/* Comportamientos comunes: confirmaciones, mostrar contraseña, bloqueo de envíos dobles y notificaciones. */
(function () {
    'use strict';

    // Confirmación con SweetAlert2 para formularios con data-confirm.
    document.addEventListener('submit', function (ev) {
        const form = ev.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.confirm && !form.dataset.confirmed) {
            ev.preventDefault();
            Swal.fire({
                title: form.dataset.confirmTitle || '¿Confirmar acción?',
                text: form.dataset.confirm,
                icon: form.dataset.confirmIcon || 'warning',
                showCancelButton: true,
                confirmButtonText: form.dataset.confirmButton || 'Sí, continuar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true,
                buttonsStyling: false,
                customClass: { confirmButton: 'btn btn-primary mx-1', cancelButton: 'btn btn-outline-secondary mx-1' },
            }).then(function (r) {
                if (r.isConfirmed) {
                    form.dataset.confirmed = '1';
                    if (form.requestSubmit) form.requestSubmit(); else form.submit();
                }
            });
            return;
        }
        // Evita dobles envíos en formularios normales (excepto descargas, que no navegan).
        if (!form.dataset.allowResubmit) {
            const btn = form.querySelector('[type="submit"]');
            if (btn && !form.dataset.download) {
                if (form.dataset.submitting) { ev.preventDefault(); return; }
                form.dataset.submitting = '1';
                setTimeout(function () {
                    btn.disabled = true;
                    if (btn.dataset.loadingText) btn.textContent = btn.dataset.loadingText;
                }, 0);
            }
        }
    }, true);

    // Mostrar u ocultar contraseñas.
    document.addEventListener('click', function (ev) {
        const toggle = ev.target.closest('[data-toggle-password]');
        if (toggle) {
            const input = document.querySelector(toggle.dataset.togglePassword);
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
                const icon = toggle.querySelector('i');
                if (icon) icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
            }
        }
        const back = ev.target.closest('[data-history-back]');
        if (back && window.history.length > 1) {
            ev.preventDefault();
            window.history.back();
        }
        const copy = ev.target.closest('[data-copy]');
        if (copy) {
            ev.preventDefault();
            const text = copy.dataset.copy;
            const done = function () {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Copiado al portapapeles', showConfirmButton: false, timer: 1800 });
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
                done();
            }
        }
        const print = ev.target.closest('[data-print]');
        if (print) {
            ev.preventDefault();
            window.print();
        }
    });

    // Auto-envío de selects de filtros simples.
    document.addEventListener('change', function (ev) {
        if (ev.target.matches('[data-autosubmit]')) ev.target.form.submit();
    });

    // Enfoque inicial accesible.
    const auto = document.querySelector('[data-autofocus]');
    if (auto) auto.focus();
})();
