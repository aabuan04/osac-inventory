@extends('layouts.admin_master')
@section('content')
@php
    $rows = old('rows') ? array_values(old('rows')) : [];
    $rows = array_pad($rows, max(10, count($rows) + 1), []);

    $info = [];
    foreach ($products as $p) {
        $info[strtolower($p->name)] = ['unit' => $p->unit, 'price' => (float) $p->sales_unit_price, 'bq' => (int) $p->bundle_qty, 'bg' => trim((string) $p->bundle_group) !== '' ? strtolower(trim($p->bundle_group)) : 'p' . $p->id, 'bp' => $p->bundle_price !== null ? (float) $p->bundle_price : null];
    }
    $modes = ['cash' => 'Cash', 'credit' => 'Credit', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
@endphp
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-users mr-1"></i> Multi-Buyer Entry
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')

        <p class="text-muted">Use this when one paper lists the purchases of many buyers. Each buyer becomes a separate sale. For one buyer only, use <a href="{{ route('sale.create') }}">New Sale</a>.</p>

        <form method="POST" action="{{ route('sale.multi.store') }}" id="multi">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Paper Ref <small class="text-muted">(optional, shared by all sales on this paper)</small></label>
                    <input type="text" name="paper_ref" class="form-control" maxlength="100" autocomplete="off" value="{{ old('paper_ref') }}">
                </div>
                <div class="form-group col-md-3 offset-md-5">
                    <label>Date <small class="text-muted">(on the paper)</small></label>
                    <input type="date" name="sale_date" class="form-control" value="{{ old('sale_date', session('last_sale_date', date('Y-m-d'))) }}" required>
                </div>
            </div>

            <p class="text-muted small mb-2">Leave the <b>Buyer</b> box blank to use the buyer from the row above (same sale). Select a unit from the dropdown or choose <b>Other / custom</b> to enter one. A blank unit price uses the product price. Credit needs a buyer name.</p>

            <datalist id="buyerList">
                @foreach ($buyers as $b)
                    <option value="{{ $b->name }}" label="{{ $b->office_division }}">
                @endforeach
            </datalist>
            <datalist id="productList">
                @foreach ($products as $p)
                    <option value="{{ $p->name }}" label="{{ $p->unit }} | Php {{ number_format((float) $p->sales_unit_price, 2) }} | stock: {{ round((float) $p->stock, 2) }}">
                @endforeach
            </datalist>

            <div class="table-responsive">
                @include('Admin.partials.unit_list')
<table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th style="min-width:170px">Buyer</th>
                            <th style="min-width:130px">Office/Division</th>
                            <th style="min-width:200px">Item</th>
                            <th style="width:90px">Qty.</th>
                            <th style="width:125px">Unit</th>
                            <th style="width:110px">Unit price</th>
                            <th style="width:130px">Payment</th>
                            <th style="width:100px" class="text-right">Total</th>
                            <th style="width:36px"></th>
                        </tr>
                    </thead>
                    <tbody data-lines>
                        @foreach ($rows as $i => $row)
                            <tr>
                                <td><input type="text" data-f="buyer_name" name="rows[{{ $i }}][buyer_name]" list="buyerList" class="form-control" autocomplete="off" value="{{ $row['buyer_name'] ?? '' }}"></td>
                                <td><input type="text" data-f="office_division" name="rows[{{ $i }}][office_division]" class="form-control" value="{{ $row['office_division'] ?? '' }}"></td>
                                <td><input type="text" data-f="name" name="rows[{{ $i }}][name]" list="productList" class="form-control" autocomplete="off" value="{{ $row['name'] ?? '' }}"></td>
                                <td><input type="number" step="0.01" min="0.01" data-f="quantity" name="rows[{{ $i }}][quantity]" class="form-control" value="{{ $row['quantity'] ?? '' }}"></td>
                                <td>@include('Admin.partials.unit_picker', ['unitName' => 'rows[' . $i . '][unit]', 'unitValue' => $row['unit'] ?? '', 'unitField' => 'unit'])</td>
                                <td><input type="number" step="0.01" min="0" data-f="unit_price" name="rows[{{ $i }}][unit_price]" class="form-control" value="{{ $row['unit_price'] ?? '' }}"></td>
                                <td>
                                    <select data-f="payment_mode" name="rows[{{ $i }}][payment_mode]" class="form-control">
                                        @foreach ($modes as $value => $label)
                                            <option value="{{ $value }}" {{ ($row['payment_mode'] ?? 'cash') == $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-right align-middle" data-total></td>
                                <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-light" data-remove tabindex="-1" title="Clear row">&times;</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="7" class="text-right">GRAND TOTAL</th>
                            <th class="text-right" data-grand>0.00</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-success mb-3" data-add>+ Add row</button>

            <div>
                <button type="submit" class="btn btn-success">Save All Sales</button>
                <a href="{{ route('sale.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script type="application/json" id="multi-data">{!! json_encode(['products' => (object) $info], JSON_HEX_TAG) !!}</script>
@endsection
@section('script')
<script>
(function () {
    var form = document.getElementById('multi');
    var body = form.querySelector('[data-lines]');
    var data = JSON.parse(document.getElementById('multi-data').textContent);
    var next = body.rows.length;

    function f(row, name) { return row.querySelector('[data-f="' + name + '"]'); }
    function money(n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function product(name) {
        var key = String(name || '').trim().toLowerCase();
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
        row.querySelectorAll('input').forEach(function (i) { i.value = ''; i.placeholder = ''; delete i.dataset.auto; });
        row.querySelectorAll('select').forEach(function (s) { s.value = s.hasAttribute('data-unit-select') ? '' : 'cash'; });
        row.querySelectorAll('[name]').forEach(function (el) { el.name = el.name.replace(/rows\[\d+\]/, 'rows[' + next + ']'); });
        row.querySelector('[data-total]').textContent = '';
        body.appendChild(row);
        row.querySelectorAll('[data-unit-picker]').forEach(function (picker) {
            picker.dispatchEvent(new CustomEvent('unit:reset', { bubbles: true }));
        });
        next++;
    }

    function update() {
        var grand = 0, items = [], rowsList = [], buyer = '';
        Array.prototype.forEach.call(body.rows, function (row, idx) {
            var p = product(f(row, 'name').value);
            var unit = f(row, 'unit'), price = f(row, 'unit_price');
            var qty = parseFloat(f(row, 'quantity').value);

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
            price.placeholder = p ? money(p.price) : '';
            if (price.value === '' && p) amount = p.price;

            // Bundles are counted per buyer; a blank buyer below uses the buyer above
            var who = (f(row, 'buyer_name').value.trim() + '|' + f(row, 'office_division').value.trim()).toLowerCase();
            if (who !== '|') buyer = who;
            items.push({ p: p, qty: qty, amount: amount, buyer: buyer });
            rowsList.push(row);

            // A blank buyer on a row below the first uses the buyer above, so its payment box is not used
            var same = idx > 0 && f(row, 'name').value.trim() !== '' && f(row, 'buyer_name').value.trim() === '' && f(row, 'office_division').value.trim() === '';
            f(row, 'payment_mode').style.opacity = same ? '0.4' : '1';
            f(row, 'payment_mode').title = same ? 'Same payment as the buyer above' : '';
        });
        // Count the bundles of each buyer separately
        var byBuyer = {};
        items.forEach(function (it, i) { (byBuyer[it.buyer] = byBuyer[it.buyer] || []).push(i); });
        Object.keys(byBuyer).forEach(function (k) {
            var idx = byBuyer[k];
            bundleTotals(idx.map(function (i) { return items[i]; })).forEach(function (total, n) {
                rowsList[idx[n]].querySelector('[data-total]').textContent = isNaN(total) ? '' : money(total);
                if (!isNaN(total)) grand += Math.round(total * 100) / 100;
            });
        });
        form.querySelector('[data-grand]').textContent = money(grand);

        var last = body.rows[body.rows.length - 1];
        if (f(last, 'name').value.trim() !== '' || f(last, 'buyer_name').value.trim() !== '') addRow();
    }

    form.addEventListener('input', function (event) {
        if (event.target.dataset.f === 'unit') delete event.target.dataset.auto;
        update();
    });
    form.addEventListener('change', update);
    form.querySelector('[data-add]').addEventListener('click', addRow);
    body.addEventListener('click', function (e) {
        if (!e.target.hasAttribute('data-remove')) return;
        var row = e.target.closest('tr');
        row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        row.querySelectorAll('select').forEach(function (s) { s.value = s.hasAttribute('data-unit-select') ? '' : 'cash'; });
        row.querySelectorAll('[data-unit-picker]').forEach(function (picker) {
            picker.dispatchEvent(new CustomEvent('unit:reset', { bubbles: true }));
        });
        update();
    });
    update();
})();
</script>
@endsection
