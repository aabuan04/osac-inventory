@php
    $editing = isset($receiving);
    if (old('items')) {
        $rows = array_values(old('items'));
    } elseif ($editing) {
        $rows = $receiving->items->map(function ($i) {
            return ['quantity' => $i->quantity + 0, 'unit' => $i->unit, 'name' => $i->product->name, 'unit_price' => $i->unit_price + 0];
        })->all();
    } else {
        $rows = [];
    }
    $rows = array_pad($rows, max(10, count($rows) + 1), []);

    $info = [];
    foreach ($products as $p) {
        $info[strtolower($p->name)] = ['name' => $p->name, 'unit' => $p->unit];
    }
    $supplier = $editing ? $receiving->supplier : null;
    $terms = old('terms', $editing ? $receiving->terms : 'consignment');
    $date = old('received_date', $editing ? substr($receiving->received_date, 0, 10) : session('last_receiving_date', date('Y-m-d')));
@endphp

@include('Admin.partials.messages')

<form method="POST" action="{{ $editing ? route('receiving.update', $receiving->id) : route('receiving.store') }}" data-encode="receiving">
    @csrf

    <div class="form-row">
        <div class="form-group col-md-4">
            <label>Paper Ref <small class="text-muted">(optional, form no. / page)</small></label>
            <input type="text" name="paper_ref" class="form-control" maxlength="100" autocomplete="off"
                   value="{{ old('paper_ref', $editing ? $receiving->paper_ref : '') }}">
        </div>
        <div class="form-group col-md-3 offset-md-5">
            <label>Date <small class="text-muted">(on the paper)</small></label>
            <input type="date" name="received_date" class="form-control" value="{{ $date }}" required>
        </div>
    </div>
    <div class="alert alert-warning py-2 d-none" data-ref-warning>This Paper Ref is already used. Check that the paper was not encoded twice.</div>

    <div class="form-group">
        <label>Name of Supplier</label>
        <input type="text" name="supplier_name" list="supplierList" class="form-control" required autocomplete="off" autofocus
               value="{{ old('supplier_name', optional($supplier)->name) }}">
    </div>
    <div class="form-group">
        <label>Address</label>
        <input type="text" name="address" class="form-control" value="{{ old('address', optional($supplier)->address) }}">
    </div>
    <div class="form-group">
        <label>Tel. / Mobile No.</label>
        <input type="text" name="contact_no" class="form-control" value="{{ old('contact_no', optional($supplier)->contact_no) }}">
    </div>
    <div class="form-group">
        <label>Name of Association/Cooperative</label>
        <input type="text" name="association" class="form-control" value="{{ old('association', optional($supplier)->association) }}">
    </div>

    <div class="form-group">
        <label class="d-block">Terms of Payment/Transaction Type (please check one)</label>
        @foreach (['consignment' => 'Consignment', 'cod' => 'Cash-on-Delivery (COD)'] as $value => $label)
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="terms" id="terms_{{ $value }}" value="{{ $value }}" {{ $terms == $value ? 'checked' : '' }}>
                <label class="form-check-label" for="terms_{{ $value }}">{{ $label }}</label>
            </div>
        @endforeach
    </div>

    <datalist id="supplierList">
        @foreach ($suppliers as $s)
            <option value="{{ $s->name }}">
        @endforeach
    </datalist>
    <datalist id="productList">
        @foreach ($products as $p)
            <option value="{{ $p->name }}">
        @endforeach
    </datalist>

    <p class="text-muted small mb-2">Press <b>Enter</b> to go to the next box and <b>Ctrl+Enter</b> to save. Choose a suggested unit or type your own. New product names are added automatically. Selling Price is not on the paper and is optional.</p>

    <div class="table-responsive">
        @include('Admin.partials.unit_list')
<table class="table table-bordered table-sm">
            <thead class="thead-light">
                <tr>
                    <th style="width:100px">Quantity</th>
                    <th style="width:120px">Unit of Measure</th>
                    <th style="min-width:220px">Product Name/Description</th>
                    <th style="width:130px">Unit Price (Php)</th>
                    <th style="width:120px" class="text-right">Total Amount</th>
                    <th style="width:130px">Selling Price</th>
                    <th style="width:40px"></th>
                </tr>
            </thead>
            <tbody data-lines>
                @foreach ($rows as $i => $row)
                    <tr>
                        <td><input type="number" step="0.01" min="0.01" data-f="quantity" name="items[{{ $i }}][quantity]" class="form-control" value="{{ $row['quantity'] ?? '' }}"></td>
                        <td><input type="text" list="unitList" autocomplete="off" data-f="unit" name="items[{{ $i }}][unit]" class="form-control" value="{{ $row['unit'] ?? '' }}"></td>
                        <td><input type="text" data-f="name" name="items[{{ $i }}][name]" list="productList" class="form-control" autocomplete="off" value="{{ $row['name'] ?? '' }}"></td>
                        <td><input type="number" step="0.01" min="0" data-f="unit_price" name="items[{{ $i }}][unit_price]" class="form-control" value="{{ $row['unit_price'] ?? '' }}"></td>
                        <td class="text-right align-middle" data-total></td>
                        <td><input type="number" step="0.01" min="0" data-f="sale_price" name="items[{{ $i }}][sale_price]" class="form-control" value="{{ $row['sale_price'] ?? '' }}"></td>
                        <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-light" data-remove tabindex="-1" title="Clear line">&times;</button></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" class="text-right">TOTAL</th>
                    <th class="text-right" data-grand>0.00</th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-success mb-3" data-add>+ Add line</button>

    <div class="form-group">
        <label>Notes <small class="text-muted">(optional, for example a note written on the paper form)</small></label>
        <input type="text" name="notes" class="form-control" maxlength="500" value="{{ old('notes', $editing ? $receiving->notes : '') }}" placeholder="Example: Rejected 2 kgs">
    </div>

    <div class="form-group">
        <label>Received by (AMAD Staff)</label>
        <input type="text" name="received_by" class="form-control" style="max-width:350px"
               value="{{ old('received_by', $editing ? $receiving->received_by : auth()->user()->name) }}">
    </div>

    @if ($editing)
        <div class="form-group">
            <label>Reason for editing <small class="text-muted">(required if items, quantities, or prices change)</small></label>
            <input type="text" name="reason" class="form-control" maxlength="200" value="{{ old('reason') }}">
        </div>
    @endif

    <div>
        <button type="submit" class="btn btn-success">{{ $editing ? 'Save Changes' : 'Save Receiving' }}</button>
        <a href="{{ $editing ? route('receiving.show', $receiving->id) : route('receiving.index') }}" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script type="application/json" id="encode-data">{!! json_encode(['products' => (object) $info, 'already' => (object) [], 'refs' => $refs], JSON_HEX_TAG) !!}</script>
