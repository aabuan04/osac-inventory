(function () {
    'use strict';

    var errorNumber = 0;
    var focusPending = false;

    function getControl(target) {
        return target && target.matches && target.matches('input, select, textarea') ? target : null;
    }

    function getErrorId(control) {
        var id = control.getAttribute('data-inline-validation-error');
        if (!id) {
            do {
                errorNumber += 1;
                id = 'inline-validation-error-' + errorNumber;
            } while (document.getElementById(id));
            control.setAttribute('data-inline-validation-error', id);
        }
        return id;
    }

    function getFieldLabel(control) {
        var label = control.labels && control.labels.length ? control.labels[0].textContent : '';
        return String(label || control.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim();
    }

    function getMessage(control) {
        if (control.validity.valueMissing) {
            var label = getFieldLabel(control);
            return label ? label + ' is required.' : 'This field is required.';
        }
        return control.validationMessage || 'Please check this field.';
    }

    function getAnchor(control) {
        return control.closest('[data-unit-picker], .input-group, .form-check') || control;
    }

    function showError(control) {
        var id = getErrorId(control);
        var error = document.getElementById(id);
        if (!error) {
            error = document.createElement('small');
            error.id = id;
            error.className = 'form-validation-error';
            error.setAttribute('data-inline-validation-message', '');
            error.setAttribute('role', 'alert');
            error.style.cssText = 'display:block;margin-top:.25rem;color:#b3261e;font-size:.8rem;';
            getAnchor(control).insertAdjacentElement('afterend', error);
        }

        error.textContent = getMessage(control);
        if (!control.classList.contains('is-invalid')) {
            control.classList.add('is-invalid');
            control.setAttribute('data-inline-validation-added-class', '');
        }
        if (!control.hasAttribute('aria-invalid')) {
            control.setAttribute('aria-invalid', 'true');
            control.setAttribute('data-inline-validation-added-aria', '');
        }

        var describedBy = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        if (describedBy.indexOf(id) === -1) {
            describedBy.push(id);
            control.setAttribute('aria-describedby', describedBy.join(' '));
            control.setAttribute('data-inline-validation-added-description', '');
        }
    }

    function clearError(control) {
        var id = control.getAttribute('data-inline-validation-error');
        if (!id) {
            return;
        }

        var error = document.getElementById(id);
        if (error) {
            error.parentNode.removeChild(error);
        }

        if (control.hasAttribute('data-inline-validation-added-class')) {
            control.classList.remove('is-invalid');
            control.removeAttribute('data-inline-validation-added-class');
        }
        if (control.hasAttribute('data-inline-validation-added-aria')) {
            control.removeAttribute('aria-invalid');
            control.removeAttribute('data-inline-validation-added-aria');
        }
        if (control.hasAttribute('data-inline-validation-added-description')) {
            var describedBy = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (value) {
                return value && value !== id;
            });
            if (describedBy.length) {
                control.setAttribute('aria-describedby', describedBy.join(' '));
            } else {
                control.removeAttribute('aria-describedby');
            }
            control.removeAttribute('data-inline-validation-added-description');
        }
        control.removeAttribute('data-inline-validation-error');
    }

    document.addEventListener('invalid', function (event) {
        var control = getControl(event.target);
        if (!control) {
            return;
        }

        event.preventDefault();
        showError(control);
        if (!focusPending) {
            focusPending = true;
            window.setTimeout(function () {
                if (document.contains(control)) {
                    control.focus();
                }
                focusPending = false;
            }, 0);
        }
    }, true);

    function updateError(event) {
        var control = getControl(event.target);
        if (!control || !control.hasAttribute('data-inline-validation-error')) {
            return;
        }

        if (control.validity.valid) {
            clearError(control);
        } else {
            showError(control);
        }
    }

    document.addEventListener('input', updateError, true);
    document.addEventListener('change', updateError, true);
    document.addEventListener('reset', function (event) {
        window.setTimeout(function () {
            event.target.querySelectorAll('[data-inline-validation-error]').forEach(clearError);
        }, 0);
    }, true);
}());
