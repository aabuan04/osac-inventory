@extends('layouts.admin_master')

@section('content')

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-edit mr-1"></i>

        Edit Product

    </div>

    <div class="card-body">

        @include('Admin.partials.messages')

        <form method="POST"
              action="{{ route('product.update', $product->id) }}">

            @csrf

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>Product Code</label>

                    <input type="text"
                           class="form-control"
                           value="{{ $product->product_code }}"
                           readonly>

                </div>

                <div class="form-group col-md-6">

                    <label>Product Name</label>

                    <input type="text"
                           name="name"
                           class="form-control"
                           value="{{ old('name', $product->name) }}"
                           required>

                </div>

                <div class="form-group col-md-3">

                    <label>Category</label>

                    <input type="text"
                           name="category"
                           class="form-control"
                           value="{{ old('category', $product->category) }}"
                           required>

                </div>

            </div>

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>Unit of Measurement</label>

                    <input type="text"
                           name="unit"
                           list="unitList"
                           autocomplete="off"
                           class="form-control"
                           value="{{ old('unit', $product->unit) }}">

                    @include('Admin.partials.unit_list')

                </div>

                <div class="form-group col-md-3">

                    <label>Unit Price</label>

                    <input type="number"
                           step="0.01"
                           min="0"
                           name="unit_price"
                           class="form-control"
                           value="{{ old('unit_price', $product->unit_price) }}"
                           required>

                </div>

                <div class="form-group col-md-3">

                    <label>Sale Price</label>

                    <input type="number"
                           step="0.01"
                           min="0"
                           name="sales_unit_price"
                           class="form-control"
                           value="{{ old('sales_unit_price', $product->sales_unit_price) }}"
                           required>

                </div>

                <div class="form-group col-md-3">

                    <label>Current Stock (read-only)</label>

                    <input type="text"
                           class="form-control"
                           value="{{ round((float) $product->stock, 2) }}"
                           readonly>

                </div>

            </div>

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>Reorder Level</label>

                    <input type="number"
                           step="0.01"
                           min="0"
                           name="reorder_level"
                           class="form-control"
                           value="{{ old('reorder_level', $product->reorder_level + 0) }}"
                           required>

                </div>

            </div>

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>
                        Bundle Quantity
                        <small class="text-muted">(optional)</small>
                    </label>

                    <input type="number"
                           step="1"
                           min="2"
                           name="bundle_qty"
                           class="form-control"
                           placeholder="e.g. 3"
                           value="{{ old('bundle_qty', $product->bundle_qty) }}">

                </div>

                <div class="form-group col-md-3">

                    <label>
                        Bundle Price
                        <small class="text-muted">(optional)</small>
                    </label>

                    <input type="number"
                           step="0.01"
                           min="0"
                           name="bundle_price"
                           class="form-control"
                           placeholder="e.g. 100"
                           value="{{ old('bundle_price', $product->bundle_price !== null ? $product->bundle_price + 0 : '') }}">

                </div>

                <div class="form-group col-md-3">

                    <label>
                        Bundle Group
                        <small class="text-muted">(optional)</small>
                    </label>

                    <input type="text"
                           name="bundle_group"
                           list="bundleGroups"
                           autocomplete="off"
                           class="form-control"
                           placeholder="e.g. Veggie Chips"
                           value="{{ old('bundle_group', $product->bundle_group) }}">

                    <datalist id="bundleGroups">

                        @foreach (\App\Models\Product::whereNotNull('bundle_group')->distinct()->pluck('bundle_group') as $g)

                            <option value="{{ $g }}"></option>

                        @endforeach

                    </datalist>

                </div>

            </div>

            <p class="small text-muted">

                Example: Bundle quantity 3 and bundle price 100
                means three pieces cost Php 100.
                Products with the same bundle group, bundle price,
                bundle quantity and sale price are counted together.

                Leave these fields blank if the product
                has no bundle offer.

            </p>

            <p class="small text-muted">

                Stock quantities can only be changed through
                Receiving, Sales, Opening Stocks, Pull Out,
                and Adjust Stock.

            </p>

            <button type="submit"
                    class="btn btn-success">

                Save Product

            </button>

            <a href="{{ route('all.product') }}"
               class="btn btn-secondary">

                Cancel

            </a>

        </form>

    </div>

</div>


{{-- Supplier information is available for all products --}}

<div class="card mb-4" id="supplier-information">

    <div class="card-header">

        <i class="fas fa-address-card mr-1"></i>

        Supplier Information

    </div>

    <div class="card-body">

        <p class="text-muted small mb-3">

            Assign the supplier when the information is confirmed.
            If the supplier is still unknown, leave it as
            Not yet identified.

        </p>

        @php
            $recordedSuppliers = $product->recorded_suppliers;
        @endphp

        {{-- Existing receiving information --}}

        @if ($recordedSuppliers->count())

            <div class="mb-3">

                <label class="font-weight-bold">

                    Supplier Recorded in Receiving

                </label>

                <div class="border rounded p-3"
                     style="background:#f0f6ef;">

                    @foreach ($recordedSuppliers as $recorded)

                        <div>

                            {{ $recorded->name }}

                            <small class="text-muted">

                                ({{ $recorded->supplier_code }})

                            </small>

                            @if ($recorded->trashed())

                                <small class="text-muted">

                                    — Archived

                                </small>

                            @endif

                        </div>

                    @endforeach

                </div>

                <small class="text-muted">

                    These are recorded delivery suppliers.
                    They do not automatically identify
                    the supplier of older stocks.

                </small>

            </div>

        @endif

        <form method="POST"
              action="{{ route('product.opening-supplier', $product->id) }}"
              style="max-width:650px;">

            @csrf

            <input type="hidden"
                   name="scope"
                   value="product">

            <div class="form-group">

                <label for="supplier_id">

                    Verified Supplier Name

                    <small class="text-muted">

                        (optional)

                    </small>

                </label>

                <select name="supplier_id"
                        id="supplier_id"
                        class="form-control">

                    <option value="">

                        Not yet identified

                    </option>

                    @if ($product->supplier && $product->supplier->trashed())

                        <option value="{{ $product->supplier_id }}"
                            {{ (string) old('supplier_id', $product->supplier_id) === (string) $product->supplier_id ? 'selected' : '' }}>

                            {{ $product->supplier->name }} (Archived)

                        </option>

                    @endif

                    @foreach ($suppliers as $s)

                        <option value="{{ $s->id }}"
                            {{ (string) old('supplier_id', $product->supplier_id) === (string) $s->id ? 'selected' : '' }}>

                            {{ $s->name }}

                            — {{ $s->supplier_code }}

                            @if ($s->category_label)

                                ({{ $s->category_label }})

                            @endif

                        </option>

                    @endforeach

                </select>

                @error('supplier_id')

                    <small class="text-danger">

                        {{ $message }}

                    </small>

                @enderror

                @if ($product->supplier && $product->supplier->trashed())

                    <small class="text-warning d-block mt-2">

                        The assigned supplier is archived.
                        Select an active supplier or Not yet identified.

                    </small>

                @endif

                <small class="text-muted d-block mt-2">

                    Supplier not listed?

                    <a href="{{ route('supplier.create') }}"
                       target="_blank"
                       rel="noopener">

                        + Add New Supplier

                    </a>

                    then refresh this page.

                </small>

            </div>

            {{-- Optional verification of original opening balance --}}

            @if ($product->openingMovement)

                <div class="border rounded p-3 mb-3"
                     style="background:#f7faf7;">

                    <label class="font-weight-bold">

                        Opening Stock Supplier

                    </label>

                    <p class="small mb-2">

                        Current record:

                        <strong>

                            {{ optional($product->openingMovement->supplier)->name ?: 'Not yet identified' }}

                        </strong>

                    </p>

                    <div class="form-check">

                        <input type="checkbox"
                               name="verify_opening"
                               value="1"
                               id="verify_opening"
                               class="form-check-input"
                               {{ old('verify_opening') ? 'checked' : '' }}>

                        <label class="form-check-label"
                               for="verify_opening">

                            Also update the supplier of the original opening stocks.

                        </label>

                    </div>

                    <small class="text-muted d-block mt-2">

                        Check this only when the original
                        opening stock supplier has also been verified.

                    </small>

                </div>

            @endif

            <div class="form-check mb-3">

                <input type="checkbox"
                       id="confirmed"
                       name="confirmed"
                       value="1"
                       class="form-check-input"
                       {{ old('confirmed') ? 'checked' : '' }}
                       required>

                <label class="form-check-label"
                       for="confirmed">

                    I confirm the supplier information selected above.

                </label>

            </div>

            <p class="small text-muted">

                Updating the supplier will not change
                the quantity, unit price, selling price,
                or previous transactions.

            </p>

            <button type="submit"
                    class="btn btn-success">

                Save Supplier

            </button>

            <a href="{{ route('all.product') }}"
               class="btn btn-secondary">

                Cancel

            </a>

        </form>

    </div>

</div>

@endsection