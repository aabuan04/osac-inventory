
@extends('layouts.admin_master')

@section('content')

<div class="card mb-4">

    <div class="card-header">
        <i class="fas fa-edit mr-1"></i> Edit Product
    </div>

    <div class="card-body">

        @if ($errors->any())

            <div class="alert alert-danger">

                <ul class="mb-0">

                    @foreach ($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        {{-- PRODUCT INFORMATION --}}

        <form method="POST" action="{{ route('product.update', $product->id) }}">

            @csrf

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>Product code</label>

                    <input
                        type="text"
                        class="form-control"
                        value="{{ $product->product_code }}"
                        readonly
                    >

                </div>

                <div class="form-group col-md-6">

                    <label>Name</label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        value="{{ old('name', $product->name) }}"
                        required
                    >

                </div>

                <div class="form-group col-md-3">

                    <label>Category</label>

                    <input
                        type="text"
                        name="category"
                        class="form-control"
                        value="{{ old('category', $product->category) }}"
                        required
                    >

                </div>

            </div>

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>Unit (choose a suggestion or type your own)</label>

                    <input
                        type="text"
                        name="unit"
                        list="unitList"
                        autocomplete="off"
                        class="form-control"
                        placeholder="e.g. boxes, liters, bottles"
                        value="{{ old('unit', $product->unit) }}"
                    >

                    @include('Admin.partials.unit_list')

                </div>

                <div class="form-group col-md-3">

                    <label>Unit Price</label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="unit_price"
                        class="form-control"
                        value="{{ old('unit_price', $product->unit_price) }}"
                        required
                    >

                </div>

                <div class="form-group col-md-3">

                    <label>Sale Price</label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="sales_unit_price"
                        class="form-control"
                        value="{{ old('sales_unit_price', $product->sales_unit_price) }}"
                        required
                    >

                </div>

                <div class="form-group col-md-3">

                    <label>Stock (read-only)</label>

                    <input
                        type="text"
                        class="form-control"
                        value="{{ round((float) $product->stock, 2) }}"
                        readonly
                    >

                </div>

            </div>

            {{-- REORDER LEVEL --}}

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>Reorder Level</label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="reorder_level"
                        class="form-control"
                        value="{{ old('reorder_level', $product->reorder_level + 0) }}"
                        required
                    >

                </div>

            </div>

            {{-- BUNDLE INFORMATION --}}

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>
                        Bundle quantity
                        <span class="text-muted small">(optional)</span>
                    </label>

                    <input
                        type="number"
                        step="1"
                        min="2"
                        name="bundle_qty"
                        class="form-control"
                        placeholder="e.g. 3"
                        value="{{ old('bundle_qty', $product->bundle_qty) }}"
                    >

                </div>

                <div class="form-group col-md-3">

                    <label>
                        Bundle price
                        <span class="text-muted small">(optional)</span>
                    </label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="bundle_price"
                        class="form-control"
                        placeholder="e.g. 100"
                        value="{{ old('bundle_price', $product->bundle_price !== null ? $product->bundle_price + 0 : '') }}"
                    >

                </div>

                <div class="form-group col-md-3">

                    <label>
                        Bundle group
                        <span class="text-muted small">(optional)</span>
                    </label>

                    <input
                        type="text"
                        name="bundle_group"
                        list="bundleGroups"
                        autocomplete="off"
                        class="form-control"
                        placeholder="e.g. Veggie Chips"
                        value="{{ old('bundle_group', $product->bundle_group) }}"
                    >

                    <datalist id="bundleGroups">

                        @foreach (\App\Models\Product::whereNotNull('bundle_group')->distinct()->pluck('bundle_group') as $g)

                            <option value="{{ $g }}">

                        @endforeach

                    </datalist>

                </div>

            </div>

            <div class="form-row">

                <div class="col-12 text-muted small mb-3">

                    Example: bundle quantity 3 and bundle price 100 means every 3 pieces cost 100, and the extra pieces cost the Sale Price each. Products with the same bundle group (and the same bundle and Sale Price) are counted together, so any 3 veggie chips cost 100. Leave the bundle blank for no bundle.

                </div>

            </div>

            <p class="text-muted small">

                Stock changes only through Receiving, Sales, and Adjust Stock.

            </p>

            <button type="submit" class="btn btn-success">

                Save

            </button>

            <a href="{{ route('all.product') }}" class="btn btn-secondary">

                Cancel

            </a>

        </form>

        <hr class="my-4">

        {{-- SUPPLIER INFORMATION --}}

        <h5>Supplier Information</h5>

        <form method="POST" action="{{ route('product.opening-supplier', $product->id) }}">

            @csrf

            <input type="hidden" name="scope" value="product">

            @php
                $selectedSupplierId = (string) old('supplier_id', $product->supplier_id);
            @endphp

            <div class="form-group">

                <label for="supplier_id">

                    Verified Supplier Name

                </label>

                <select
                    name="supplier_id"
                    id="supplier_id"
                    class="form-control"
                >

                    <option value="" @if($selectedSupplierId === '') selected @endif>
                        Not yet identified
                    </option>

                    @foreach ($suppliers as $supplier)

                        <option
                            value="{{ $supplier->id }}"
                            @if($selectedSupplierId === (string) $supplier->id)
                                selected
                            @endif
                        >
                            {{ $supplier->name }}
                        </option>

                    @endforeach

                </select>

            </div>

            <div class="form-check mb-3">

                <input
                    type="checkbox"
                    class="form-check-input"
                    name="confirmed"
                    value="1"
                    id="supplier_confirmed"
                    required
                >

                <label
                    class="form-check-label"
                    for="supplier_confirmed"
                >

                    I confirm this supplier assignment.

                </label>

            </div>

            <button type="submit" class="btn btn-primary">

                Save Supplier Information

            </button>

        </form>

    </div>

</div>

@endsection
