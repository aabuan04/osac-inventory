(function () {
    'use strict';
    var picker = document.querySelector('[data-supplier-picker]');
    if (!picker) return;
    var suppliers = JSON.parse(picker.querySelector('[data-supplier-data]').textContent);
    var name = picker.querySelector('[data-supplier-name]');
    var id = picker.querySelector('[data-supplier-id]');
    var edited = picker.querySelector('[data-supplier-edited]');
    var status = picker.querySelector('[data-supplier-status]');
    var category = picker.querySelector('[data-supplier-category]');
    var group = picker.querySelector('[data-supplier-category-group]');
    var fields = picker.querySelectorAll('[data-supplier-detail]');
    function normalize(s) { return String(s || '').trim().replace(/\s+/g, ' ').toLowerCase(); }
    function details(s) {
        fields.forEach(function (f) { f.value = s ? (s[f.dataset.supplierDetail] || '') : ''; });
    }
    function showCategory(show) {
        group.classList.toggle('d-none', !show);
        category.disabled = !show;
        category.required = show;
    }
    function message(text, tone) {
        status.textContent = text;
        status.className = 'form-text text-' + tone;
    }
    function clearNameError() {
        name.classList.remove('is-invalid');
        name.removeAttribute('aria-invalid');
    }
    function showNameError(text) {
        name.classList.add('is-invalid');
        name.setAttribute('aria-invalid', 'true');
        message(text, 'danger');
    }
    function sync(initial) {
        var key = normalize(name.value);
        var previous = id.value;
        var matches = suppliers.filter(function (s) { return key && normalize(s.name) === key; });
        var match = matches.find(function (s) { return String(s.id) === previous; }) || (matches.length === 1 ? matches[0] : null);
        if (match) {
            clearNameError();
            if (String(match.id) !== previous || (initial && edited.value !== '1')) {
                details(match);
                edited.value = '0';
            }
            id.value = String(match.id);
            category.value = '';
            showCategory(false);
            message('Existing supplier. Saved details are filled in and can be updated.', 'success');
            return;
        }
        if (previous && !initial) {
            details(null);
            category.value = '';
        }
        id.value = '';
        edited.value = '0';
        if (!key) {
            clearNameError();
            showCategory(false);
            message('Type a supplier name or select an existing supplier.', 'muted');
        } else if (matches.length > 1) {
            showCategory(false);
            showNameError('Multiple suppliers have this name. Review them in Suppliers.');
        } else {
            clearNameError();
            showCategory(true);
            message('New supplier. Fill in the details; the supplier is registered when you save.', 'muted');
        }
    }
    if (name.form) {
        name.form.addEventListener('submit', function (event) {
            var key = normalize(name.value);
            var matches = suppliers.filter(function (s) { return key && normalize(s.name) === key; });
            var error = !key
                ? 'Please enter or select a supplier name.'
                : (matches.length > 1 && !id.value ? 'Multiple suppliers have this name. Review them in Suppliers.' : '');
            if (!error) {
                clearNameError();
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();
            showNameError(error);
            name.focus();
        }, true);
    }
    name.addEventListener('input', function () { sync(false); });
    name.addEventListener('change', function () { sync(false); });
    fields.forEach(function (f) {
        f.addEventListener('input', function () {
            if (id.value) {
                edited.value = '1';
                message('Updated contact details will be saved with this transaction.', 'success');
            }
        });
    });
    sync(true);
})();
