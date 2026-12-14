(function (window) {
    'use strict';

    function clearFieldError(input) {
        if (!input) return;
        input.classList.remove('is-invalid');
        const feedback = findFeedbackElement(input);
        if (feedback) {
            feedback.textContent = '';
        }
    }

    function findFeedbackElement(input) {
        if (input.parentElement) {
            const sibling = input.parentElement.querySelector('.invalid-feedback');
            if (sibling) return sibling;
            if (input.parentElement.classList.contains('input-group') && input.parentElement.parentElement) {
                return input.parentElement.parentElement.querySelector('.invalid-feedback');
            }
        }
        return null;
    }

    function clearErrors(form) {
        if (!form) return;
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((el) => {
            el.textContent = '';
        });
    }

    function applyErrors(form, errors) {
        if (!form || !errors || typeof errors !== 'object') return;
        let firstInvalid = null;

        Object.entries(errors).forEach(([field, message]) => {
            const input = form.querySelector(`[name="${CSS.escape(field)}"]`);
            if (!input) return;
            input.classList.add('is-invalid');
            const feedback = findFeedbackElement(input);
            if (feedback) {
                feedback.textContent = String(message);
            }
            if (!firstInvalid) {
                firstInvalid = input;
            }
        });

        if (firstInvalid) {
            firstInvalid.focus();
        }
    }

    function bindLiveClear(form) {
        if (!form) return;
        form.addEventListener('input', (ev) => {
            if (ev.target && ev.target.classList && ev.target.classList.contains('is-invalid')) {
                clearFieldError(ev.target);
            }
        });
        form.addEventListener('change', (ev) => {
            if (ev.target && ev.target.classList && ev.target.classList.contains('is-invalid')) {
                clearFieldError(ev.target);
            }
        });
    }

    window.CLValidation = {
        clearErrors,
        clearFieldError,
        applyErrors,
        bindLiveClear
    };
})(window);
