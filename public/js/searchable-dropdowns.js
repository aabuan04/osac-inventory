
(function () {
    'use strict';

    if (window.osacSearchableDropdownsLoaded) {
        return;
    }

    window.osacSearchableDropdownsLoaded = true;

    var activeField = null;
    var activeType = null;
    var activeIndex = -1;
    var visibleOptions = [];
    var preparedInputs = new WeakSet();

    var style = document.createElement('style');

    style.textContent = `
        .global-search-menu {
            position: fixed;
            z-index: 10050;
            display: none;
            background: #ffffff;
            border: 1px solid #d6e0d9;
            border-radius: 8px;
            padding: 6px;
            box-shadow: 0 6px 20px rgba(0,0,0,.12);
            font-family: inherit;
            box-sizing: border-box;
        }

        .global-search-header {
            padding: 4px;
            margin-bottom: 5px;
            border-bottom: 1px solid #e7ece8;
        }

        .global-search-input {
            width: 100%;
            height: 36px;
            padding: 7px 10px;
            border: 1px solid #ccd8cf;
            border-radius: 6px;
            outline: none;
            font-family: inherit;
            font-size: 13px;
            color: #263b30;
            box-sizing: border-box;
        }

        .global-search-input:focus {
            border-color: #28784b;
            box-shadow: 0 0 0 2px rgba(40,120,75,.12);
        }

        .global-search-options {
            overflow-y: auto;
            max-height: 245px;
        }

        .global-search-option {
            display: block;
            width: 100%;
            padding: 9px 12px;
            background: transparent;
            border: 0;
            border-radius: 5px;
            color: #263b30;
            font-family: inherit;
            font-size: 13px;
            text-align: left;
            cursor: pointer;
            line-height: 1.5;
        }

        .global-search-option:hover,
        .global-search-option.is-active {
            background: #e5f0e8;
            color: #174b32;
        }

        .global-search-option.is-selected {
            background: #edf5ef;
            color: #174b32;
            font-weight: 600;
        }

        .global-option-title {
            display: block;
            overflow-wrap: anywhere;
        }

        .global-option-details {
            display: block;
            font-size: 11px;
            color: #718077;
            margin-top: 3px;
            overflow-wrap: anywhere;
        }

        .global-search-empty {
            padding: 12px;
            color: #718077;
            font-size: 12px;
            text-align: center;
        }

        select.osac-search-enabled {
            cursor: pointer;
        }

        @media print {
            .global-search-menu {
                display: none !important;
            }
        }
    `;

    document.head.appendChild(style);

    var menu = document.createElement('div');

    menu.className = 'global-search-menu';

    menu.innerHTML = `
        <div class="global-search-header">
            <input
                type="text"
                class="global-search-input"
                placeholder="Search options..."
                autocomplete="off"
                aria-label="Search dropdown options"
            >
        </div>
        <div
            class="global-search-options"
            id="osac-global-search-options"
            role="listbox"
        ></div>
    `;

    document.body.appendChild(menu);

    var searchHeader = menu.querySelector(
        '.global-search-header'
    );

    var searchInput = menu.querySelector(
        '.global-search-input'
    );

    var optionContainer = menu.querySelector(
        '.global-search-options'
    );

    var unitGroups = [
        ['Bottle', 'Bottles', 'Btl', 'Btls'],
        ['Box', 'Boxes'],
        ['Piece', 'Pieces', 'Pc', 'Pcs'],
        ['Pack', 'Packs'],
        ['Kilogram (kg)', 'Kilogram', 'Kilograms', 'Kg', 'Kgs', 'Kilo', 'Kilos'],
        ['Gram (g)', 'Gram', 'Grams', 'G'],
        ['Liter (L)', 'Liter', 'Liters', 'Litre', 'Litres', 'L'],
        ['Milliliter (mL)', 'Milliliter', 'Milliliters', 'mL'],
        ['Sachet', 'Sachets'],
        ['Jar', 'Jars'],
        ['Bundle', 'Bundles'],
        ['Tray', 'Trays'],
        ['Sack', 'Sacks'],
        ['Pouch', 'Pouches'],
        ['Can', 'Cans'],
        ['Tub', 'Tubs'],
        ['Bag', 'Bags'],
        ['Dozen', 'Dozens'],
        ['Set', 'Sets'],
        ['Carton', 'Cartons'],
        ['Crate', 'Crates'],
        ['Tube', 'Tubes'],
        ['Roll', 'Rolls'],
        ['Pair', 'Pairs'],
        ['Bunch', 'Bunches']
    ];

    function clean(value) {

        return String(value || '')
            .trim()
            .toLowerCase()
            .replace(/\s+/g, ' ');
    }

    function unitGroup(value) {

        var key = clean(value);

        return unitGroups.find(function (group) {

            return group.some(function (alias) {

                return clean(alias) === key;
            });
        });
    }

    function isUnitField(field) {

        return field.hasAttribute('data-unit-select') ||

            /(^|[\[_])unit(s|_id)?(\]|$)/i.test(
                field.name || ''
            ) ||

            field.getAttribute('data-f') === 'unit';
    }

    function isSelect(field) {

        return field &&
            field.tagName === 'SELECT' &&
            !field.multiple &&
            field.size <= 1 &&
            !field.disabled &&
            !field.matches('[data-no-search]');
    }

    function isDatalistInput(field) {

        return field &&
            field.tagName === 'INPUT' &&
            !field.disabled &&
            !field.readOnly &&
            !field.matches(
                '[data-osac-picker], [data-no-search]'
            ) &&
            (
                field.hasAttribute('list') ||
                field.hasAttribute('data-global-list')
            );
    }

    function isBuyer(field) {

        return /buyer|customer/i.test(
            (field.name || '') +
            ' ' +
            (field.id || '') +
            ' ' +
            (field.getAttribute('data-global-list') || '')
        );
    }

    function prepareInput(field) {

        if (!isDatalistInput(field)) {
            return;
        }

        if (field.hasAttribute('list')) {

            field.setAttribute(
                'data-global-list',
                field.getAttribute('list')
            );

            field.removeAttribute('list');
        }

        field.setAttribute(
            'autocomplete',
            'off'
        );

        if (preparedInputs.has(field)) {
            return;
        }

        preparedInputs.add(field);

        field.setAttribute('role', 'combobox');

        field.setAttribute(
            'aria-autocomplete',
            'list'
        );

        field.setAttribute(
            'aria-controls',
            optionContainer.id
        );

        field.setAttribute(
            'aria-expanded',
            'false'
        );
    }

    function prepareFields(root) {

        if (!root || !root.querySelectorAll) {
            return;
        }

        if (isSelect(root)) {
            root.classList.add('osac-search-enabled');
        }

        if (isDatalistInput(root)) {
            prepareInput(root);
        }

        root.querySelectorAll('select').forEach(
            function (field) {

                if (isSelect(field)) {

                    field.classList.add(
                        'osac-search-enabled'
                    );
                }
            }
        );

        root.querySelectorAll(
            'input[list], input[data-global-list]'
        ).forEach(prepareInput);
    }

    function getSelectOptions(field) {

        var options = Array.from(field.options)
            .filter(function (option) {

                var parent = option.parentElement;

                return !option.disabled &&
                    !option.hidden &&
                    !(
                        parent &&
                        parent.tagName === 'OPTGROUP' &&
                        parent.disabled
                    );
            })
            .map(function (option) {

                var title = option.textContent.trim();

                var groupName =
                    option.parentElement.tagName === 'OPTGROUP'
                        ? option.parentElement.label
                        : '';

                var enterprise =
                    option.getAttribute('data-enterprise') ||
                    option.getAttribute('data-association') ||
                    '';

                var category =
                    option.getAttribute('data-category') ||
                    '';

                var address =
                    option.getAttribute('data-address') ||
                    '';

                return {
                    value: option.value,
                    title: enterprise || title || 'None',
                    details: [
                        enterprise ? title : '',
                        category,
                        address,
                        groupName
                    ].filter(Boolean).join(' | '),
                    aliases: '',
                    selected: option.selected,
                    index: option.index
                };
            });

        if (!isUnitField(field)) {
            return options;
        }

        // Consolidate displayed singular/plural aliases
        // while preserving the original submitted value.

        var unique = new Map();

        options.forEach(function (option) {

            var group = unitGroup(option.title);

            if (!group) {
                unique.set(
                    'original-' + option.index,
                    option
                );

                return;
            }

            var key = clean(group[0]);

            option.title = group[0];
            option.aliases = group.join(' ');

            var previous = unique.get(key);

            if (
                !previous ||
                option.selected ||
                (
                    !previous.selected &&
                    clean(option.value) === key
                )
            ) {
                unique.set(key, option);
            }
        });

        return Array.from(unique.values());
    }

    function getSupplierOptions(field) {

        if (!field.matches('[data-supplier-name]')) {
            return null;
        }

        var picker = field.closest(
            '[data-supplier-picker]'
        );

        if (!picker) {
            return null;
        }

        var source = picker.querySelector(
            '[data-supplier-data]'
        );

        if (!source) {
            return null;
        }

        try {

            var suppliers = JSON.parse(
                source.textContent
            );

            return suppliers.map(function (supplier) {

                return {
                    value: supplier.name,
                    title:
                        supplier.association ||
                        supplier.name,

                    details: [
                        supplier.association
                            ? supplier.name
                            : '',
                        supplier.category,
                        supplier.address,
                        supplier.supplier_code
                    ].filter(Boolean).join(' | '),

                    aliases: [
                        supplier.name,
                        supplier.association,
                        supplier.category,
                        supplier.address,
                        supplier.supplier_code
                    ].filter(Boolean).join(' '),

                    selected:
                        clean(field.value) ===
                        clean(supplier.name)
                };
            });

        } catch (error) {

            return null;
        }
    }

    function getDatalistOptions(field) {

        var supplierOptions = getSupplierOptions(
            field
        );

        if (supplierOptions !== null) {
            return supplierOptions;
        }

        var listId = field.getAttribute(
            'data-global-list'
        );

        var list = document.getElementById(
            listId
        );

        if (!list) {
            return [];
        }

        var options = Array.from(list.options)
            .filter(function (option) {

                return !option.disabled &&
                    option.value.trim() !== '';
            })
            .map(function (option) {

                return {
                    value: option.value,
                    title: option.value,
                    details:
                        option.getAttribute('label') ||
                        '',
                    aliases: '',
                    selected:
                        clean(field.value) ===
                        clean(option.value)
                };
            });

        // Only filter products in actual sales forms.
        // Receiving must accept products with zero stock.

        var salesForm = field.closest(
            'form[data-encode="sale"]'
        );

        if (
            salesForm &&
            field.getAttribute('data-f') === 'name'
        ) {

            var source = document.getElementById(
                'encode-data'
            );

            if (source) {

                try {

                    var inventory = JSON.parse(
                        source.textContent
                    );

                    options = options.filter(
                        function (option) {

                            var key = clean(option.value);

                            var product =
                                (inventory.products || {})[key];

                            var previous = Number(
                                (inventory.already || {})[key] || 0
                            );

                            if (!product) {
                                return false;
                            }

                            return (
                                Number(product.stock || 0) +
                                previous
                            ) > 0;
                        }
                    );

                } catch (error) {

                    console.warn(
                        'Unable to read sales stock.',
                        error
                    );
                }
            }
        }

        return options;
    }

    function getOptions(field) {

        if (isSelect(field)) {
            return getSelectOptions(field);
        }

        return getDatalistOptions(field);
    }

    function positionMenu() {

        if (!activeField) {
            return;
        }

        if (!document.contains(activeField)) {

            closeMenu();
            return;
        }

        var rect = activeField.getBoundingClientRect();

        if (
            rect.width === 0 ||
            rect.height === 0 ||
            rect.bottom < 0 ||
            rect.top > window.innerHeight
        ) {

            closeMenu();
            return;
        }

        var width = Math.min(
            Math.max(rect.width, 190),
            window.innerWidth - 20
        );

        var left = Math.max(
            10,
            Math.min(
                rect.left,
                window.innerWidth - width - 10
            )
        );

        menu.style.width = width + 'px';
        menu.style.left = left + 'px';

        var below =
            window.innerHeight - rect.bottom - 12;

        var above = rect.top - 12;

        var openAbove =
            below < 220 &&
            above > below;

        var headerHeight =
            activeType === 'select' ? 52 : 0;

        var maxHeight = Math.max(
            35,
            Math.min(
                245,
                (openAbove ? above : below) -
                headerHeight -
                12
            )
        );

        optionContainer.style.maxHeight =
            maxHeight + 'px';

        if (openAbove) {

            menu.style.top = 'auto';

            menu.style.bottom =
                (
                    window.innerHeight -
                    rect.top + 5
                ) + 'px';

        } else {

            menu.style.bottom = 'auto';

            menu.style.top =
                (rect.bottom + 5) + 'px';
        }
    }

    function closeMenu(restoreFocus) {

        var previousField = activeField;

        if (previousField) {

            previousField.setAttribute(
                'aria-expanded',
                'false'
            );

            previousField.removeAttribute(
                'aria-activedescendant'
            );
        }

        activeField = null;
        activeType = null;
        activeIndex = -1;

        visibleOptions = [];

        menu.style.display = 'none';

        optionContainer.innerHTML = '';

        searchInput.value = '';

        if (
            restoreFocus &&
            previousField &&
            document.contains(previousField) &&
            !previousField.disabled
        ) {

            previousField.focus({
                preventScroll: true
            });
        }
    }

    function notify(field) {

        field.dispatchEvent(
            new Event('input', {
                bubbles: true
            })
        );

        field.dispatchEvent(
            new Event('change', {
                bubbles: true
            })
        );
    }

    function chooseOption(option) {

        if (!activeField) {
            return;
        }

        var field = activeField;
        var type = activeType;

        closeMenu(true);

        if (type === 'select') {

            field.selectedIndex = option.index;

        } else {

            field.value = option.value;
        }

        // Retain existing supplier autofill,
        // price calculations and validation.

        notify(field);
    }

    function renderOptions(query) {

        if (!activeField) {
            return;
        }

        var keyword = clean(query);

        activeIndex = -1;

        optionContainer.innerHTML = '';

        visibleOptions = getOptions(activeField)
            .filter(function (option) {

                var searchable = [
                    option.title,
                    option.value,
                    option.details,
                    option.aliases
                ].join(' ');

                return clean(searchable)
                    .includes(keyword);
            });

        if (
            activeType === 'datalist' &&
            isBuyer(activeField)
        ) {

            visibleOptions =
                visibleOptions.slice(0, 15);

            if (
                !keyword ||
                !visibleOptions.length
            ) {

                closeMenu();
                return;
            }
        }

        visibleOptions.forEach(
            function (option, index) {

                var button =
                    document.createElement('button');

                button.type = 'button';

                button.className =
                    'global-search-option';

                button.id =
                    'global-search-option-' + index;

                button.tabIndex = -1;

                button.setAttribute(
                    'role',
                    'option'
                );

                button.setAttribute(
                    'aria-selected',
                    option.selected
                        ? 'true'
                        : 'false'
                );

                if (option.selected) {

                    button.classList.add(
                        'is-selected'
                    );
                }

                var title =
                    document.createElement('span');

                title.className =
                    'global-option-title';

                title.textContent =
                    option.title;

                button.appendChild(title);

                if (option.details) {

                    var details =
                        document.createElement('span');

                    details.className =
                        'global-option-details';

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

                        chooseOption(option);
                    }
                );

                optionContainer.appendChild(
                    button
                );
            }
        );

        if (!visibleOptions.length) {

            var message =
                document.createElement('div');

            message.className =
                'global-search-empty';

            message.textContent =
                activeType === 'select'
                    ? 'No matching options.'
                    : 'No matching records.';

            optionContainer.appendChild(
                message
            );
        }

        positionMenu();
    }

    function openMenu(field, query) {

        if (
            !isSelect(field) &&
            !isDatalistInput(field)
        ) {
            return;
        }

        if (
            isDatalistInput(field) &&
            isBuyer(field) &&
            !clean(query)
        ) {

            closeMenu();
            return;
        }

        closeMenu();

        activeField = field;

        activeType = isSelect(field)
            ? 'select'
            : 'datalist';

        // Keep the search menu inside Bootstrap
        // modals when necessary.

        var modal = field.closest('.modal');

        var host = modal || document.body;

        if (menu.parentElement !== host) {

            host.appendChild(menu);
        }

        field.setAttribute(
            'aria-expanded',
            'true'
        );

        field.setAttribute(
            'aria-controls',
            optionContainer.id
        );

        searchHeader.style.display =
            activeType === 'select'
                ? 'block'
                : 'none';

        menu.style.display = 'block';

        searchInput.value = query || '';

        renderOptions(query || '');

        if (
            activeType === 'select' &&
            activeField === field
        ) {

            searchInput.focus({
                preventScroll: true
            });
        }
    }

    function highlight(index) {

        if (!visibleOptions.length) {
            return;
        }

        if (index < 0) {

            index =
                visibleOptions.length - 1;
        }

        if (index >= visibleOptions.length) {

            index = 0;
        }

        activeIndex = index;

        var buttons =
            optionContainer.querySelectorAll(
                '.global-search-option'
            );

        buttons.forEach(
            function (button, i) {

                button.classList.toggle(
                    'is-active',
                    i === activeIndex
                );
            }
        );

        var selected = buttons[index];

        if (selected) {

            selected.scrollIntoView({
                block: 'nearest'
            });

            var focusedField =
                activeType === 'select'
                    ? searchInput
                    : activeField;

            focusedField.setAttribute(
                'aria-activedescendant',
                selected.id
            );
        }
    }

    function handleMenuKeys(event) {

        if (!activeField) {
            return false;
        }

        if (
            event.ctrlKey ||
            event.metaKey
        ) {
            return false;
        }

        if (event.key === 'ArrowDown') {

            event.preventDefault();
            event.stopImmediatePropagation();

            highlight(activeIndex + 1);

            return true;
        }

        if (event.key === 'ArrowUp') {

            event.preventDefault();
            event.stopImmediatePropagation();

            highlight(
                activeIndex === -1
                    ? visibleOptions.length - 1
                    : activeIndex - 1
            );

            return true;
        }

        if (event.key === 'Enter') {

            if (activeIndex >= 0) {

                event.preventDefault();
                event.stopImmediatePropagation();

                chooseOption(
                    visibleOptions[activeIndex]
                );

                return true;
            }

            if (
                activeType === 'select' &&
                visibleOptions.length === 1
            ) {

                event.preventDefault();
                event.stopImmediatePropagation();

                chooseOption(
                    visibleOptions[0]
                );

                return true;
            }

            if (activeType === 'select') {

                event.preventDefault();
                event.stopImmediatePropagation();

                return true;
            }

            closeMenu();

            return false;
        }

        if (event.key === 'Escape') {

            event.preventDefault();
            event.stopImmediatePropagation();

            closeMenu(true);

            return true;
        }

        if (event.key === 'Tab') {

            closeMenu(true);

            return false;
        }

        return false;
    }

    searchInput.addEventListener(
        'input',
        function (event) {

            event.stopPropagation();

            renderOptions(
                searchInput.value
            );
        }
    );

    menu.addEventListener(
        'keydown',
        function (event) {

            if (event.target === searchInput) {

                handleMenuKeys(event);

                // Prevent existing form shortcuts
                // from interfering with search.

                event.stopPropagation();
            }
        }
    );

    // Replace native select opening behavior.
    // Original SELECT remains in the form.

    document.addEventListener(
        'pointerdown',
        function (event) {

            var field = event.target;

            if (!isSelect(field)) {
                return;
            }

            if (event.button !== 0) {
                return;
            }

            event.preventDefault();

            if (activeField === field) {

                closeMenu(true);

            } else {

                field.focus({
                    preventScroll: true
                });

                openMenu(field, '');
            }
        },
        true
    );

    document.addEventListener(
        'click',
        function (event) {

            if (isSelect(event.target)) {

                event.preventDefault();

                return;
            }

            var field = event.target;

            if (!isDatalistInput(field)) {
                return;
            }

            prepareInput(field);

            // Buyer suggestions never open
            // just because the input is clicked.

            if (isBuyer(field)) {
                return;
            }

            if (activeField !== field) {

                openMenu(field, '');
            }
        }
    );

    document.addEventListener(
        'input',
        function (event) {

            var field = event.target;

            if (!isDatalistInput(field)) {
                return;
            }

            if (!event.isTrusted) {
                return;
            }

            prepareInput(field);

            if (
                isBuyer(field) &&
                !clean(field.value)
            ) {

                closeMenu();

                return;
            }

            openMenu(
                field,
                field.value
            );
        }
    );

    document.addEventListener(
        'keydown',
        function (event) {

            var field = event.target;

            if (
                field === searchInput ||
                event.ctrlKey ||
                event.metaKey ||
                event.altKey
            ) {

                return;
            }

            if (
                activeField === field &&
                handleMenuKeys(event)
            ) {

                return;
            }

            if (isSelect(field)) {

                var openKey = [
                    'ArrowDown',
                    'ArrowUp',
                    ' '
                ].includes(event.key);

                var typing =
                    event.key.length === 1 &&
                    event.key !== ' ';

                if (openKey || typing) {

                    event.preventDefault();
                    event.stopImmediatePropagation();

                    openMenu(
                        field,
                        typing ? event.key : ''
                    );

                    return;
                }
            }

            if (
                isDatalistInput(field) &&
                (
                    event.key === 'ArrowDown' ||
                    event.key === 'ArrowUp'
                )
            ) {

                if (
                    isBuyer(field) &&
                    !clean(field.value)
                ) {

                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                openMenu(
                    field,
                    field.value
                );

                highlight(0);
            }
        },
        true
    );

    document.addEventListener(
        'pointerdown',
        function (event) {

            if (!activeField) {
                return;
            }

            if (
                menu.contains(event.target) ||
                event.target === activeField
            ) {

                return;
            }

            closeMenu();
        }
    );

    document.addEventListener(
        'focusin',
        function (event) {

            if (
                activeField &&
                event.target !== activeField &&
                !menu.contains(event.target)
            ) {

                closeMenu();
            }
        }
    );

    document.addEventListener(
        'submit',
        function () {

            closeMenu();
        },
        true
    );

    document.addEventListener(
        'reset',
        function () {

            closeMenu();
        },
        true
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

    // Support dynamically added product rows,
    // supplier payment rows and modal forms.

    var observer = new MutationObserver(
        function (mutations) {

            mutations.forEach(function (mutation) {

                mutation.addedNodes.forEach(
                    function (node) {

                        if (node.nodeType !== 1) {
                            return;
                        }

                        if (
                            node === menu ||
                            menu.contains(node)
                        ) {
                            return;
                        }

                        prepareFields(node);
                    }
                );
            });

            if (
                activeField &&
                !document.contains(activeField)
            ) {

                closeMenu();
            }
        }
    );

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });

    prepareFields(document);

})();
