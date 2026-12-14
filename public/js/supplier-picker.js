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
    function sync(initial) {
        var key = normalize(name.value);
        var previous = id.value;
        var matches = suppliers.filter(function (s) { return key && normalize(s.name) === key; });
        var match = matches.find(function (s) { return String(s.id) === previous; }) || (matches.length === 1 ? matches[0] : null);
        name.setCustomValidity('');
        if (match) {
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
            showCategory(false);
            message('Type a supplier name or select an existing supplier.', 'muted');
        } else if (matches.length > 1) {
            showCategory(false);
            name.setCustomValidity('Multiple suppliers have this name. Review them in Suppliers.');
            message('Multiple suppliers have this name. Review them in Suppliers.', 'danger');
        } else {
            showCategory(true);
            message('New supplier. Fill in the details; the supplier is registered when you save.', 'muted');
        }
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
