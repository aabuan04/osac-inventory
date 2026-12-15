(function () {
    'use strict';

    var customValue = '__custom__';

    function pickerFor(target) {
        return target.closest('[data-unit-picker]');
    }

    function fields(picker) {
        return {
            value: picker.querySelector('[data-unit-value]'),
            select: picker.querySelector('[data-unit-select]'),
            custom: picker.querySelector('[data-unit-custom]')
        };
    }

    function dispatchValueChange(valueField) {
        valueField.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function showCustom(picker, focus, notify) {
        var field = fields(picker);
        var required = picker.dataset.unitRequired === 'true';
        field.select.required = false;
        field.custom.disabled = false;
        field.custom.classList.remove('d-none');
        field.custom.required = required;
        field.value.value = field.custom.value || customValue;
        if (notify) dispatchValueChange(field.value);
        if (focus) field.custom.focus();
    }

    function selectUnit(picker, notify) {
        var field = fields(picker);
        var required = picker.dataset.unitRequired === 'true';
        field.select.required = required;
        field.custom.required = false;
        field.custom.disabled = true;
        field.custom.classList.add('d-none');
        field.custom.value = '';
        field.value.value = field.select.value;
        if (notify) dispatchValueChange(field.value);
    }

    function syncPicker(picker) {
        if (!picker) return;
        var field = fields(picker);
        var value = field.value.value;
        var optionExists = Array.prototype.some.call(field.select.options, function (option) {
            return option.value === value && option.value !== customValue;
        });

        if (value === customValue && field.select.value === customValue) {
            field.custom.disabled = false;
            field.custom.classList.remove('d-none');
            field.custom.required = picker.dataset.unitRequired === 'true';
            field.select.required = false;
        } else if (!value) {
            field.select.value = '';
            field.custom.value = '';
            selectUnit(picker, false);
        } else if (optionExists) {
            field.select.value = value;
            field.custom.value = '';
            selectUnit(picker, false);
        } else {
            field.select.value = customValue;
            field.custom.value = value;
            showCustom(picker, false, false);
        }
    }

    function resetPicker(picker) {
        var field = fields(picker);
        field.value.value = '';
        field.select.value = '';
        field.custom.value = '';
        selectUnit(picker, false);
    }

    document.addEventListener('change', function (event) {
        if (!event.target.matches('[data-unit-select]')) return;
        var picker = pickerFor(event.target);
        if (event.target.value === customValue) {
            showCustom(picker, true, true);
        } else {
            selectUnit(picker, true);
        }
    }, true);

    document.addEventListener('input', function (event) {
        if (!event.target.matches('[data-unit-custom]')) return;
        var picker = pickerFor(event.target);
        var field = fields(picker);
        field.value.value = event.target.value;
        dispatchValueChange(field.value);
    });

    document.addEventListener('unit:sync', function (event) {
        syncPicker(pickerFor(event.target));
    });

    document.addEventListener('unit:reset', function (event) {
        resetPicker(pickerFor(event.target));
    });

    document.addEventListener('submit', function (event) {
        event.target.querySelectorAll('[data-unit-picker]').forEach(function (picker) {
            var field = fields(picker);
            if (field.select.value === customValue) field.value.value = field.custom.value;
        });
    }, true);

    document.querySelectorAll('[data-unit-picker]').forEach(syncPicker);
})();
