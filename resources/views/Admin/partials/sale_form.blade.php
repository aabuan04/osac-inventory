@php
    $editing = isset($sale);
    if (old('items')) {
        $rows = array_values(old('items'));
    } elseif ($editing) {
        $rows = $sale->items->map(function ($i) {
            return ['quantity' => $i->quantity + 0, 'unit' => $i->unit, 'name' => $i->product->name, 'unit_price' => $i->unit_price + 0];
        })->all();
    } else {
        $rows = [];
    }
    $rows = array_pad($rows, max(10, count($rows) + 1), []);

    $info = [];
    foreach ($products as $p) {
        $info[strtolower($p->name)] = ['name' => $p->name, 'unit' => $p->unit, 'price' => (float) $p->sales_unit_price, 'stock' => (float) $p->stock, 'bq' => (int) $p->bundle_qty, 'bg' => trim((string) $p->bundle_group) !== '' ? strtolower(trim($p->bundle_group)) : 'p' . $p->id, 'bp' => $p->bundle_price !== null ? (float) $p->bundle_price : null];
    }
    // When editing, the quantities already on this sale are available again
    $already = [];
    if ($editing) {
        foreach ($sale->items as $i) {
            $key = strtolower($i->product->name);
            $already[$key] = ($already[$key] ?? 0) + $i->quantity;
        }
    }
    $mode = old('payment_mode', $editing ? $sale->payment_mode : 'cash');
    $date = old('sale_date', $editing ? substr($sale->sale_date, 0, 10) : session('last_sale_date', date('Y-m-d')));
@endphp

@include('Admin.partials.messages')

<form method="POST" action="{{ $editing ? route('sale.update', $sale->id) : route('sale.store') }}" data-encode="sale">
    @csrf

    <div class="form-row">
        <div class="form-group col-md-4">
            <label>Paper Ref <small class="text-muted">(optional, form no. / page)</small></label>
            <input type="text" name="paper_ref" class="form-control" maxlength="100" autocomplete="off"
                   value="{{ old('paper_ref', $editing ? $sale->paper_ref : '') }}">
        </div>
        <div class="form-group col-md-3 offset-md-5">
            <label>Date <small class="text-muted">(on the paper)</small></label>
            <input type="date" name="sale_date" class="form-control" value="{{ $date }}" required>
        </div>
    </div>
    <div class="alert alert-warning py-2 d-none" data-ref-warning>This Paper Ref is already used. Check that the paper was not encoded twice.</div>

    <div class="form-group">
        <label>Name of buyer <small class="text-muted">(required for Credit)</small></label>
        <input type="text" name="buyer_name" list="buyerList" class="form-control" autocomplete="off" autofocus
               value="{{ old('buyer_name', $editing ? optional($sale->buyer)->name : '') }}">
    </div>
    <div class="form-group">
        <label>Office/Division/Unit</label>
        <input type="text" name="office_division" class="form-control"
               value="{{ old('office_division', $editing ? optional($sale->buyer)->office_division : '') }}">
    </div>

    <div class="form-group">
        <label class="d-block">Mode of payment</label>
        @foreach (['cash' => 'Cash', 'credit' => 'Credit', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'] as $value => $label)
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="payment_mode" id="mode_{{ $value }}" value="{{ $value }}" {{ $mode == $value ? 'checked' : '' }}>
                <label class="form-check-label" for="mode_{{ $value }}">{{ $label }}</label>
            </div>
        @endforeach
    </div>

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

    <p class="text-muted small mb-2">Press <b>Enter</b> to go to the next box and <b>Ctrl+Enter</b> to save. Select a unit from the dropdown or choose <b>Other / custom</b> to enter one. A blank unit price uses the product price.</p>
    <div class="alert alert-warning py-2 d-none" data-stock-warning></div>

    <div class="table-responsive">
        @include('Admin.partials.unit_list')
<table class="table table-bordered table-sm">
            <thead class="thead-light">
                <tr>
                    <th style="width:100px">Qty.</th>
                    <th style="width:120px">Unit</th>
                    <th style="min-width:220px">Item</th>
                    <th style="width:140px">Unit price</th>
                    <th style="width:120px" class="text-right">Total</th>
                    <th style="width:40px"></th>
                </tr>
            </thead>
            <tbody data-lines>
                @foreach ($rows as $i => $row)
                    <tr>
                        <td><input type="number" step="0.01" min="0.01" data-f="quantity" name="items[{{ $i }}][quantity]" class="form-control" value="{{ $row['quantity'] ?? '' }}"></td>
                        <td>@include('Admin.partials.unit_picker', ['unitName' => 'items[' . $i . '][unit]', 'unitValue' => $row['unit'] ?? '', 'unitField' => 'unit'])</td>
                        <td><input type="text" data-f="name" name="items[{{ $i }}][name]" list="productList" class="form-control" autocomplete="off" value="{{ $row['name'] ?? '' }}"></td>
                        <td><input type="number" step="0.01" min="0" data-f="unit_price" name="items[{{ $i }}][unit_price]" class="form-control" value="{{ $row['unit_price'] ?? '' }}"></td>
                        <td class="text-right align-middle" data-total></td>
                        <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-light" data-remove tabindex="-1" title="Clear line">&times;</button></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" class="text-right">GRAND TOTAL</th>
                    <th class="text-right" data-grand>0.00</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-success mb-3" data-add>+ Add line</button>

    @if ($editing)
        <div class="form-group">
            <label>Reason for editing <small class="text-muted">(required if items, quantities, or prices change)</small></label>
            <input type="text" name="reason" class="form-control" maxlength="200" value="{{ old('reason') }}">
        </div>
    @endif

    <div>
        <button type="submit" class="btn btn-success">{{ $editing ? 'Save Changes' : 'Save Sale' }}</button>
        <a href="{{ $editing ? route('sale.show', $sale->id) : route('sale.index') }}" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script type="application/json" id="encode-data">{!! json_encode(['products' => (object) $info, 'already' => (object) $already, 'refs' => $refs], JSON_HEX_TAG) !!}</script>
