// Fast encoding for the Sales and Receiving forms
(function () {
    var form = document.querySelector('form[data-encode]');
    if (!form) return;

    var isSale = form.dataset.encode === 'sale';
    var data = JSON.parse(document.getElementById('encode-data').textContent);
    var body = form.querySelector('[data-lines]');
    var refs = (data.refs || []).map(clean);
    var next = body.rows.length;

    function clean(v) { return String(v || '').trim().toLowerCase(); }
    function money(n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function field(row, name) { return row.querySelector('[data-f="' + name + '"]'); }
    function product(name) {
        var key = clean(name);
        return Object.prototype.hasOwnProperty.call(data.products, key) ? data.products[key] : null;
    }

    function bundleTotals(items) {
        var totals = items.map(function (it) { return isNaN(it.qty) || isNaN(it.amount) ? NaN : it.qty * it.amount; });
        var pools = {};
        items.forEach(function (it, i) {
            var p = it.p;
            if (p && p.bq >= 2 && p.bp !== null && !isNaN(totals[i]) && it.qty > 0 && Math.abs(it.amount - p.price) < 0.005) {
                var key = p.bg + '|' + p.bq + '|' + p.bp + '|' + p.price;
                (pools[key] = pools[key] || []).push(i);
            }
        });
        Object.keys(pools).forEach(function (key) {
            var idx = pools[key], p = items[idx[0]].p, qty = 0;
            idx.forEach(function (i) { qty += items[i].qty; });
            var groups = Math.floor(qty / p.bq + 1e-9);
            var saving = Math.round(groups * (p.bq * p.price - p.bp) * 100) / 100;
            if (groups < 1 || saving === 0) return;
            var left = saving;
            idx.forEach(function (i, n) {
                var share = n === idx.length - 1 ? left : Math.round(saving * items[i].qty / qty * 100) / 100;
                left = Math.round((left - share) * 100) / 100;
                totals[i] = totals[i] - share;
            });
        });
        return totals;
    }

    function addRow() {
        var row = body.rows[body.rows.length - 1].cloneNode(true);
        row.querySelectorAll('input').forEach(function (input) {
            input.value = '';
            input.placeholder = '';
            delete input.dataset.auto;
            input.name = input.name.replace(/items\[\d+\]/, 'items[' + next + ']');
        });
        row.querySelector('[data-total]').textContent = '';
        body.appendChild(row);
        row.querySelectorAll('[data-unit-picker]').forEach(function (picker) {
            picker.dispatchEvent(new CustomEvent('unit:reset', { bubbles: true }));
        });
        next++;
    }

    function update() {
        var grand = 0, sold = {}, items = [], rowsList = [];

        Array.prototype.forEach.call(body.rows, function (row) {
            var name = field(row, 'name').value;
            var unit = field(row, 'unit');
            var price = field(row, 'unit_price');
            var qty = parseFloat(field(row, 'quantity').value);
            var p = product(name);

            // The unit comes from the product, but it can be typed over
            if (unit.dataset.auto && !p) {
                unit.value = '';
                delete unit.dataset.auto;
                unit.dispatchEvent(new CustomEvent('unit:sync', { bubbles: true }));
            }
            if (p && p.unit && (unit.value === '' || unit.dataset.auto)) {
                unit.value = p.unit;
                unit.dataset.auto = '1';
                unit.dispatchEvent(new CustomEvent('unit:sync', { bubbles: true }));
            }

            var amount = parseFloat(price.value);
            if (isSale) {
                price.placeholder = p ? money(p.price) : '';
                if (price.value === '' && p) amount = p.price;
            }

            items.push({ p: isSale ? p : null, qty: qty, amount: amount });
            rowsList.push(row);

            if (p && !isNaN(qty)) sold[clean(name)] = (sold[clean(name)] || 0) + qty;
        });

        bundleTotals(items).forEach(function (total, i) {
            rowsList[i].querySelector('[data-total]').textContent = isNaN(total) ? '' : money(total);
            if (!isNaN(total)) grand += Math.round(total * 100) / 100;
        });

        form.querySelector('[data-grand]').textContent = money(grand);

        var box = form.querySelector('[data-stock-warning]');
        if (box) {
            var messages = [];
            Object.keys(sold).forEach(function (key) {
                var p = data.products[key];
                var available = p.stock + (data.already[key] || 0);
                if (sold[key] > available + 0.0001) {
                    messages.push(p.name + ' (stock ' + Math.round(available * 100) / 100 + ', selling ' + Math.round(sold[key] * 100) / 100 + ')');
                }
            });
            box.textContent = messages.length
                ? 'Not enough stock: ' + messages.join(', ') + '. You can still save; it will appear under Negative Stock.'
                : '';
            box.classList.toggle('d-none', !messages.length);
        }

        var ref = clean(form.elements.paper_ref.value);
        form.querySelector('[data-ref-warning]').classList.toggle('d-none', !ref || refs.indexOf(ref) === -1);
    }

    form.addEventListener('input', function (e) {
        if (e.target.dataset.f === 'unit') delete e.target.dataset.auto;
        var row = e.target.closest('[data-lines] tr');
        if (row && row === body.rows[body.rows.length - 1] && e.target.value !== '') addRow();
        update();
    });

    form.addEventListener('click', function (e) {
        if (e.target.closest('[data-add]')) {
            addRow();
            field(body.rows[body.rows.length - 1], 'quantity').focus();
        }
        var remove = e.target.closest('[data-remove]');
        if (remove) {
            var row = remove.closest('tr');
            if (body.rows.length > 1) row.remove();
            else row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
            update();
        }
    });

    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;

        if (e.ctrlKey || e.metaKey) {
            e.preventDefault();
            form.requestSubmit();
            return;
        }

        if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'SELECT') return;
        e.preventDefault();

        var all = Array.prototype.filter.call(
            form.querySelectorAll('input:not([type=hidden]):not(:disabled):not([readonly]), select:not(:disabled), button[type=submit]'),
            function (el) { return el === e.target || el.type !== 'radio' || el.checked; }
        );
        var target = all[all.indexOf(e.target) + 1];
        if (target) {
            target.focus();
            if (target.select) target.select();
        }
    });

    // Prevent saving twice by double clicking
    form.addEventListener('submit', function () {
        form.querySelector('button[type=submit]').disabled = true;
    });

    update();
})();
