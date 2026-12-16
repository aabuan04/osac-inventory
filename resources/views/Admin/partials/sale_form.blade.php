@php
    $editing = isset($sale);

    if (old('items')) {
        $rows = array_values(old('items'));
    } elseif ($editing) {
        $rows = $sale->items->map(function ($i) {
            return [
                'quantity' => $i->quantity + 0,
                'unit' => $i->unit,
                'name' => $i->product->name,
                'unit_price' => $i->unit_price + 0
            ];
        })->all();
    } else {
        $rows = [];
    }

    $rows = array_pad(
        $rows,
        max(10, count($rows) + 1),
        []
    );

    $info = [];

    foreach ($products as $p) {
        $info[strtolower($p->name)] = [
            'name' => $p->name,
            'unit' => \App\Services\UnitCatalog::normalize($p->unit),
            'price' => (float) $p->sales_unit_price,
            'stock' => (float) $p->stock,
            'bq' => (int) $p->bundle_qty,
            'bg' => trim((string) $p->bundle_group) !== ''
                ? strtolower(trim($p->bundle_group))
                : 'p' . $p->id,
            'bp' => $p->bundle_price !== null
                ? (float) $p->bundle_price
                : null
        ];
    }

    $already = [];

    if ($editing) {
        foreach ($sale->items as $i) {
            $key = strtolower($i->product->name);

            $already[$key] =
                ($already[$key] ?? 0) + $i->quantity;
        }
    }

    $mode = old(
        'payment_mode',
        $editing ? $sale->payment_mode : 'cash'
    );

    $date = old(
        'sale_date',
        $editing
            ? substr($sale->sale_date, 0, 10)
            : session('last_sale_date', date('Y-m-d'))
    );

    $departmentOptions =
        \App\Services\DepartmentCatalog::choices()
        ->values()->all();

    $unitOptions =
        \App\Services\UnitCatalog::choices()
        ->values()->all();

    $unitAliases =
        \App\Services\UnitCatalog::aliases();

    $buyerOptions = collect($buyers)->map(function ($b) {
        return [
            'name' => $b->name,
            'department' => $b->office_division
        ];
    })->values()->all();
@endphp

<style>
    .osac-picker {
        position: relative;
        width: 100%;
    }

    .osac-picker.has-arrow input {
        padding-right: 30px;
    }

    .osac-picker-arrow {
        position: absolute;
        right: 2px;
        top: 2px;
        bottom: 2px;
        width: 28px;
        border: none;
        background: transparent;
        color: #52635a;
        cursor: pointer;
        border-radius: 5px;
    }

    .osac-picker-arrow:hover {
        background: #edf3ee;
    }

    .osac-autocomplete-menu {
        position: fixed;
        z-index: 9999;
        display: none;
        max-height: 280px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #d8e1da;
        border-radius: 8px;
        padding: 5px;
        box-shadow: 0 6px 18px rgba(0,0,0,.12);
        font-family: inherit;
    }

    .osac-autocomplete-option {
        width: 100%;
        display: block;
        padding: 10px 12px;
        border: none;
        border-radius: 5px;
        background: transparent;
        color: #263b30;
        text-align: left;
        font-family: inherit;
        font-size: 13px;
        cursor: pointer;
    }

    .osac-autocomplete-option:hover,
    .osac-autocomplete-option.is-active {
        background: #e5f0e8;
        color: #174b32;
    }

    .osac-option-title {
        display: block;
        font-weight: 500;
    }

    .osac-option-details {
        display: block;
        font-size: 11px;
        color: #718077;
        margin-top: 3px;
    }

    .osac-autocomplete-empty {
        padding: 12px;
        font-size: 12px;
        color: #718077;
    }

    .osac-field-help {
        display: block;
        margin-top: 5px;
        font-size: 11px;
        color: #758078;
    }

    .osac-sales-table .form-control {
        min-height: 35px;
    }
</style>

@include('Admin.partials.messages')

<form method="POST"
      action="{{ $editing ? route('sale.update', $sale->id) : route('sale.store') }}"
      data-encode="sale">

    @csrf

    <div class="form-row">

        <div class="form-group col-md-4">

            <label>
                Paper Ref
                <small class="text-muted">
                    (optional, form no. / page)
                </small>
            </label>

            <input type="text"
                   name="paper_ref"
                   class="form-control"
                   maxlength="100"
                   autocomplete="off"
                   value="{{ old('paper_ref', $editing ? $sale->paper_ref : '') }}">

        </div>

        <div class="form-group col-md-3 offset-md-5">

            <label>
                Date
                <small class="text-muted">
                    (on the paper)
                </small>
            </label>

            <input type="date"
                   name="sale_date"
                   class="form-control"
                   value="{{ $date }}"
                   required>

        </div>

    </div>

    <div class="alert alert-warning py-2 d-none"
         data-ref-warning>

        This Paper Ref is already used.
        Check that the paper was not encoded twice.

    </div>

    <div class="form-group">

        <label for="buyer_name">

            Name of buyer
            <small class="text-muted">
                (required for Credit)
            </small>

        </label>

        <input type="text"
               id="buyer_name"
               name="buyer_name"
               class="form-control"
               data-osac-picker="buyer"
               autocomplete="off"
               placeholder="Enter buyer name"
               autofocus
               value="{{ old('buyer_name', $editing ? optional($sale->buyer)->name : '') }}">

    </div>

    <div class="form-group">

        <label for="office_division">
            Office/Division/Unit
        </label>

        <div class="osac-picker has-arrow">

            <input type="text"
                   id="office_division"
                   name="office_division"
                   class="form-control"
                   data-osac-picker="department"
                   autocomplete="off"
                   placeholder="Search office or division..."
                   value="{{ old('office_division', $editing ? optional($sale->buyer)->office_division : '') }}">

            <button type="button"
                    class="osac-picker-arrow"
                    data-osac-toggle
                    tabindex="-1"
                    aria-label="Show departments">

                <i class="fas fa-chevron-down"></i>

            </button>

        </div>

        <small class="osac-field-help">
            Search by office name or abbreviation.
            Select None for non-DA customers.
        </small>

    </div>

    <div class="form-group">

        <label class="d-block">
            Mode of payment
        </label>

        @foreach ([
            'cash' => 'Cash',
            'credit' => 'Credit',
            'gcash' => 'GCash',
            'bank_transfer' => 'Bank Transfer'
        ] as $value => $label)

            <div class="form-check form-check-inline">

                <input type="radio"
                       class="form-check-input"
                       name="payment_mode"
                       id="mode_{{ $value }}"
                       value="{{ $value }}"
                       {{ $mode == $value ? 'checked' : '' }}>

                <label class="form-check-label"
                       for="mode_{{ $value }}">

                    {{ $label }}

                </label>

            </div>

        @endforeach

    </div>

    <p class="text-muted small mb-2">

        Press <b>Enter</b> to move to the next field
        and <b>Ctrl+Enter</b> to save.

        Only products with available stock
        are shown in the item suggestions.

        A blank unit price uses the product price.

    </p>

    <div class="alert alert-warning py-2 d-none"
         data-stock-warning>
    </div>

    <div class="table-responsive">

        <table class="table table-bordered table-sm osac-sales-table">

            <thead class="thead-light">

                <tr>

                    <th style="width:100px">
                        Qty.
                    </th>

                    <th style="width:140px">
                        Unit
                    </th>

                    <th style="min-width:220px">
                        Item
                    </th>

                    <th style="width:140px">
                        Unit price
                    </th>

                    <th style="width:120px"
                        class="text-right">
                        Total
                    </th>

                    <th style="width:40px"></th>

                </tr>

            </thead>

            <tbody data-lines>

                @foreach ($rows as $i => $row)

                    <tr>

                        <td>

                            <input type="number"
                                   step="0.01"
                                   min="0.01"
                                   data-f="quantity"
                                   name="items[{{ $i }}][quantity]"
                                   class="form-control"
                                   value="{{ $row['quantity'] ?? '' }}">

                        </td>

                        <td>

                            <div class="osac-picker has-arrow">

                                <input type="text"
                                       data-f="unit"
                                       data-osac-picker="unit"
                                       name="items[{{ $i }}][unit]"
                                       class="form-control"
                                       autocomplete="off"
                                       aria-label="Unit"
                                       value="{{ \App\Services\UnitCatalog::normalize($row['unit'] ?? '') }}">

                                <button type="button"
                                        class="osac-picker-arrow"
                                        data-osac-toggle
                                        tabindex="-1"
                                        aria-label="Show units">

                                    <i class="fas fa-chevron-down"></i>

                                </button>

                            </div>

                        </td>

                        <td>

                            <div class="osac-picker has-arrow">

                                <input type="text"
                                       data-f="name"
                                       data-osac-picker="product"
                                       name="items[{{ $i }}][name]"
                                       class="form-control"
                                       autocomplete="off"
                                       aria-label="Item"
                                       value="{{ $row['name'] ?? '' }}">

                                <button type="button"
                                        class="osac-picker-arrow"
                                        data-osac-toggle
                                        tabindex="-1"
                                        aria-label="Show available products">

                                    <i class="fas fa-chevron-down"></i>

                                </button>

                            </div>

                        </td>

                        <td>

                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   data-f="unit_price"
                                   name="items[{{ $i }}][unit_price]"
                                   class="form-control"
                                   value="{{ $row['unit_price'] ?? '' }}">

                        </td>

                        <td class="text-right align-middle"
                            data-total>
                        </td>

                        <td class="text-center align-middle">

                            <button type="button"
                                    class="btn btn-sm btn-light"
                                    data-remove
                                    tabindex="-1"
                                    title="Clear line">

                                &times;

                            </button>

                        </td>

                    </tr>

                @endforeach

            </tbody>

            <tfoot>

                <tr>

                    <th colspan="4"
                        class="text-right">
                        GRAND TOTAL
                    </th>

                    <th class="text-right"
                        data-grand>
                        0.00
                    </th>

                    <th></th>

                </tr>

            </tfoot>

        </table>

    </div>

    <button type="button"
            class="btn btn-sm btn-outline-success mb-3"
            data-add>

        + Add line

    </button>

    @if ($editing)

        <div class="form-group">

            <label>

                Reason for editing

                <small class="text-muted">
                    (required if items, quantities, or prices change)
                </small>

            </label>

            <input type="text"
                   name="reason"
                   class="form-control"
                   maxlength="200"
                   value="{{ old('reason') }}">

        </div>

    @endif

    <div>

        <button type="submit"
                class="btn btn-success">

            {{ $editing ? 'Save Changes' : 'Save Sale' }}

        </button>

        <a href="{{ $editing ? route('sale.show', $sale->id) : route('sale.index') }}"
           class="btn btn-secondary">

            Cancel

        </a>

    </div>

</form>

<script type="application/json" id="encode-data">
    {!! json_encode([
        'products' => (object) $info,
        'already' => (object) $already,
        'refs' => $refs
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>

<script type="application/json" id="osac-picker-data">
    {!! json_encode([
        'departments' => $departmentOptions,
        'units' => $unitOptions,
        'aliases' => $unitAliases,
        'buyers' => $buyerOptions
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>

<script src="{{ asset('js/sales-picker.js') }}?v=1" defer></script>