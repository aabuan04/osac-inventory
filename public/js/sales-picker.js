
(function () {
    'use strict';

    var form = document.querySelector(
        'form[data-encode="sale"]'
    );

    var pickerData = document.getElementById(
        'osac-picker-data'
    );

    var encodeData = document.getElementById(
        'encode-data'
    );

    if (!form || !pickerData || !encodeData) {
        return;
    }

    var config = JSON.parse(pickerData.textContent);
    var inventory = JSON.parse(encodeData.textContent);

    var activeInput = null;
    var activeIndex = -1;
    var currentOptions = [];

    var menu = document.createElement('div');

    menu.className = 'osac-autocomplete-menu';
    menu.id = 'osac-sales-autocomplete';

    menu.setAttribute('role', 'listbox');

    document.body.appendChild(menu);

    function clean(value) {
        return String(value || '')
            .trim()
            .toLowerCase();
    }

    function money(value) {
        return Number(value || 0).toLocaleString(
            'en-PH',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    }

    function quantity(value) {
        return Number(value || 0).toLocaleString(
            'en-PH',
            {
                maximumFractionDigits: 2
            }
        );
    }

    function notify(input) {
        input.dispatchEvent(
            new Event('input', {
                bubbles: true
            })
        );

        input.dispatchEvent(
            new Event('change', {
                bubbles: true
            })
        );
    }

    function normalizeUnit(value) {
        var keyword = clean(value);
        var aliases = config.aliases || {};

        var names = Object.keys(aliases);

        for (var i = 0; i < names.length; i++) {

            var name = names[i];

            var matches = aliases[name].some(
                function (alias) {
                    return clean(alias) === keyword;
                }
            );

            if (
                clean(name) === keyword ||
                matches
            ) {
                return name;
            }
        }

        return String(value || '').trim();
    }

    function availableStock(key, input) {

        var product = inventory.products[key];

        if (!product) {
            return 0;
        }

        var restored = Number(
            (inventory.already || {})[key] || 0
        );

        var stock = Number(
            product.stock || 0
        ) + restored;

        var currentRow = input.closest('tr');

        form.querySelectorAll(
            '[data-lines] tr'
        ).forEach(function (row) {

            if (row === currentRow) {
                return;
            }

            var itemField = row.querySelector(
                '[data-f="name"]'
            );

            var qtyField = row.querySelector(
                '[data-f="quantity"]'
            );

            if (!itemField || !qtyField) {
                return;
            }

            if (clean(itemField.value) === key) {

                stock -= Math.max(
                    0,
                    Number(qtyField.value) || 0
                );
            }
        });

        return Math.max(0, stock);
    }

    function getOptions(input, search) {

        var type = input.dataset.osacPicker;
        var keyword = clean(search);

        if (type === 'buyer') {

            // Never show buyers before typing.
            if (!keyword) {
                return [];
            }

            return (config.buyers || [])
                .filter(function (buyer) {

                    return clean(buyer.name)
                        .indexOf(keyword) !== -1;
                })
                .map(function (buyer) {

                    return {
                        value: buyer.name,
                        title: buyer.name,
                        details: buyer.department || ''
                    };
                })
                .slice(0, 15);
        }

        if (type === 'department') {

            return (config.departments || [])
                .filter(function (department) {

                    return clean(department)
                        .indexOf(keyword) !== -1;
                })
                .map(function (department) {

                    return {
                        value: department,
                        title: department,
                        details: ''
                    };
                });
        }

        if (type === 'unit') {

            return (config.units || [])
                .filter(function (unit) {

                    var aliases =
                        (config.aliases || {})[unit] || [];

                    return clean(unit)
                        .indexOf(keyword) !== -1 ||

                        aliases.some(function (alias) {

                            return clean(alias)
                                .indexOf(keyword) !== -1;
                        });
                })
                .map(function (unit) {

                    return {
                        value: unit,
                        title: unit,
                        details: ''
                    };
                });
        }

        if (type === 'product') {

            return Object.keys(
                inventory.products || {}
            )
            .map(function (key) {

                var product = inventory.products[key];

                var stock = availableStock(
                    key,
                    input
                );

                return {
                    value: product.name,
                    title: product.name,
                    unit: product.unit,
                    stock: stock,
                    details:
                        normalizeUnit(product.unit) +
                        ' | ₱' +
                        money(product.price) +
                        ' | Available: ' +
                        quantity(stock)
                };
            })
            .filter(function (product) {

                // Exclude zero or negative stock.
                return product.stock > 0.000001 &&

                    (
                        clean(product.title)
                            .indexOf(keyword) !== -1 ||

                        clean(product.unit)
                            .indexOf(keyword) !== -1
                    );
            })
            .sort(function (a, b) {

                return a.title.localeCompare(b.title);
            });
        }

        return [];
    }

    function positionMenu() {

        if (!activeInput) {
            return;
        }

        if (!document.contains(activeInput)) {
            closeMenu();
            return;
        }

        var rect = activeInput.getBoundingClientRect();

        var viewportWidth = window.innerWidth;
        var viewportHeight = window.innerHeight;

        if (
            rect.bottom < 0 ||
            rect.top > viewportHeight
        ) {
            closeMenu();
            return;
        }

        var width = rect.width;

        if (
            activeInput.dataset.osacPicker === 'product'
        ) {
            width = Math.max(width, 260);
        }

        if (
            activeInput.dataset.osacPicker === 'unit'
        ) {
            width = Math.max(width, 185);
        }

        width = Math.min(
            width,
            viewportWidth - 20
        );

        var left = Math.min(
            rect.left,
            viewportWidth - width - 10
        );

        left = Math.max(10, left);

        menu.style.left = left + 'px';
        menu.style.width = width + 'px';

        var spaceBelow =
            viewportHeight - rect.bottom - 10;

        var spaceAbove = rect.top - 10;

        var openAbove =
            spaceBelow < 180 &&
            spaceAbove > spaceBelow;

        menu.style.maxHeight = Math.min(
            280,
            Math.max(
                40,
                openAbove ? spaceAbove : spaceBelow
            )
        ) + 'px';

        if (openAbove) {

            menu.style.top = 'auto';

            menu.style.bottom =
                (viewportHeight - rect.top + 5) +
                'px';

        } else {

            menu.style.bottom = 'auto';

            menu.style.top =
                (rect.bottom + 5) + 'px';
        }
    }

    function closeMenu() {

        if (activeInput) {

            activeInput.setAttribute(
                'aria-expanded',
                'false'
            );

            activeInput.removeAttribute(
                'aria-activedescendant'
            );
        }

        menu.style.display = 'none';
        menu.innerHTML = '';

        activeInput = null;
        activeIndex = -1;
        currentOptions = [];
    }

    function selectOption(option) {

        if (!activeInput) {
            return;
        }

        var input = activeInput;
        var type = input.dataset.osacPicker;

        closeMenu();

        if (
            type === 'department' &&
            clean(option.value) === 'other'
        ) {

            input.value = '';

            input.placeholder =
                'Enter office or division name...';

        } else {

            input.value = option.value;
        }

        if (type === 'product') {

            var row = input.closest('tr');

            var unit = row
                ? row.querySelector('[data-f="unit"]')
                : null;

            if (unit && option.unit) {

                unit.value = normalizeUnit(
                    option.unit
                );

                unit.dataset.auto = '1';
            }
        }

        if (type === 'unit') {

            input.value = normalizeUnit(
                input.value
            );

            delete input.dataset.auto;
        }

        input.focus();

        notify(input);

        closeMenu();
    }

    function openMenu(input, search) {

        var type = input.dataset.osacPicker;

        var options = getOptions(
            input,
            search
        );

        // Buyer suggestions are optional.
        // New names can always be entered.
        if (
            type === 'buyer' &&
            (!clean(search) || !options.length)
        ) {

            closeMenu();
            return;
        }

        closeMenu();

        activeInput = input;
        currentOptions = options;
        activeIndex = -1;

        input.setAttribute(
            'role',
            'combobox'
        );

        input.setAttribute(
            'aria-autocomplete',
            'list'
        );

        input.setAttribute(
            'aria-controls',
            menu.id
        );

        input.setAttribute(
            'aria-expanded',
            'true'
        );

        options.forEach(function (option, index) {

            var button = document.createElement(
                'button'
            );

            button.type = 'button';

            button.className =
                'osac-autocomplete-option';

            button.tabIndex = -1;

            button.id = 'osac-option-' + index;

            button.setAttribute(
                'role',
                'option'
            );

            button.setAttribute(
                'aria-selected',
                'false'
            );

            var title = document.createElement(
                'span'
            );

            title.className = 'osac-option-title';

            title.textContent = option.title;

            button.appendChild(title);

            if (option.details) {

                var details = document.createElement(
                    'span'
                );

                details.className =
                    'osac-option-details';

                details.textContent =
                    option.details;

                button.appendChild(details);
            }

            button.addEventListener(
                'mousedown',
                function (event) {

                    event.preventDefault();
                }
            );

            button.addEventListener(
                'click',
                function () {

                    selectOption(option);
                }
            );

            menu.appendChild(button);
        });

        if (!options.length) {

            var message = document.createElement(
                'div'
            );

            message.className =
                'osac-autocomplete-empty';

            if (type === 'product') {

                message.textContent =
                    'No available products found.';

            } else if (type === 'unit') {

                message.textContent =
                    'No matching unit. You may enter a custom unit.';

            } else {

                message.textContent =
                    'No matching office. You may enter a custom office name.';
            }

            menu.appendChild(message);
        }

        menu.style.display = 'block';

        positionMenu();
    }

    function highlight(index) {

        if (!currentOptions.length) {
            return;
        }

        if (index < 0) {
            index = currentOptions.length - 1;
        }

        if (index >= currentOptions.length) {
            index = 0;
        }

        activeIndex = index;

        var buttons = menu.querySelectorAll(
            '.osac-autocomplete-option'
        );

        buttons.forEach(function (button, i) {

            button.classList.toggle(
                'is-active',
                i === index
            );

            button.setAttribute(
                'aria-selected',
                i === index ? 'true' : 'false'
            );
        });

        var selected = buttons[index];

        if (selected && activeInput) {

            activeInput.setAttribute(
                'aria-activedescendant',
                selected.id
            );

            selected.scrollIntoView({
                block: 'nearest'
            });
        }
    }

    form.addEventListener(
        'input',
        function (event) {

            var input = event.target;

            if (
                !input.matches('[data-osac-picker]')
            ) {
                return;
            }

            // Ignore programmatic changes.
            if (!event.isTrusted) {
                return;
            }

            openMenu(input, input.value);
        }
    );

    form.addEventListener(
        'click',
        function (event) {

            var toggle = event.target.closest(
                '[data-osac-toggle]'
            );

            if (toggle) {

                var wrapper = toggle.closest(
                    '.osac-picker'
                );

                var input = wrapper.querySelector(
                    '[data-osac-picker]'
                );

                if (activeInput === input) {

                    closeMenu();

                } else {

                    input.focus();
                    openMenu(input, '');
                }

                return;
            }

            var input = event.target;

            if (
                input.matches('[data-osac-picker]') &&
                input.dataset.osacPicker !== 'buyer'
            ) {

                if (activeInput !== input) {
                    openMenu(input, '');
                }
            }
        }
    );

    form.addEventListener(
        'keydown',
        function (event) {

            var input = event.target;

            if (
                !input.matches('[data-osac-picker]')
            ) {
                return;
            }

            if (event.ctrlKey || event.metaKey) {
                return;
            }

            if (
                event.key === 'ArrowDown' ||
                event.key === 'ArrowUp'
            ) {

                if (
                    input.dataset.osacPicker === 'buyer' &&
                    !clean(input.value)
                ) {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                if (activeInput !== input) {

                    openMenu(input, input.value);
                }

                highlight(
                    activeIndex === -1 &&
                    event.key === 'ArrowUp'
                        ? currentOptions.length - 1
                        : activeIndex +
                          (
                              event.key === 'ArrowDown'
                                  ? 1
                                  : -1
                          )
                );

                return;
            }

            if (
                event.key === 'Enter' &&
                activeInput === input &&
                activeIndex >= 0
            ) {

                event.preventDefault();

                event.stopImmediatePropagation();

                selectOption(
                    currentOptions[activeIndex]
                );

                return;
            }

            if (event.key === 'Escape') {

                if (activeInput === input) {

                    event.preventDefault();

                    event.stopImmediatePropagation();

                    closeMenu();
                }

                return;
            }

            if (
                event.key === 'Tab' ||
                event.key === 'Enter'
            ) {

                closeMenu();
            }

        },
        true
    );

    form.addEventListener(
        'focusout',
        function (event) {

            var input = event.target;

            if (
                input.matches('[data-osac-picker="unit"]')
            ) {

                var normalized = normalizeUnit(
                    input.value
                );

                if (normalized !== input.value) {

                    input.value = normalized;

                    notify(input);
                }
            }

            if (activeInput === input) {
                closeMenu();
            }
        }
    );

    form.addEventListener(
        'mousedown',
        function (event) {

            if (
                event.target.closest('[data-osac-toggle]')
            ) {

                event.preventDefault();
            }
        }
    );

    document.addEventListener(
        'mousedown',
        function (event) {

            if (!activeInput) {
                return;
            }

            if (menu.contains(event.target)) {
                return;
            }

            if (event.target === activeInput) {
                return;
            }

            var wrapper = activeInput.closest(
                '.osac-picker'
            );

            if (
                wrapper &&
                wrapper.contains(event.target)
            ) {
                return;
            }

            closeMenu();
        }
    );

    window.addEventListener(
        'resize',
        positionMenu
    );

    window.addEventListener(
        'scroll',
        positionMenu,
        true
    );

    form.addEventListener(
        'submit',
        closeMenu
    );

})();
