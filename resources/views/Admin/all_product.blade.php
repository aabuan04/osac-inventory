@extends('layouts.admin_master')

@section('content')

<style>
    .product-table {
        width: 100%;
        margin-bottom: 16px;
    }

    .product-table th,
    .product-table td {
        vertical-align: middle !important;
    }

    .product-table .actions-cell {
        white-space: nowrap !important;
        width: 1%;
    }

    .product-action-buttons {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap !important;
        align-items: center;
        gap: 5px;
    }

    .product-action-buttons .btn {
        white-space: nowrap;
        flex-shrink: 0;
        margin: 0 !important;
    }

    .product-action-buttons form {
        display: inline-flex;
        flex-shrink: 0;
        margin: 0;
        padding: 0;
    }

    .product-table .supplier-column {
        min-width: 120px;
    }

    .product-table .price-column {
        white-space: nowrap;
    }

    .product-table .product-name {
        min-width: 90px;
    }

    .product-table .product-code {
        white-space: nowrap;
    }
</style>

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-table mr-1"></i>

        Products in Stock

    </div>

    <div class="card-body">

        {{-- Success message --}}

        @if (session('success'))

            <div class="alert alert-success">

                {{ session('success') }}

            </div>

        @endif

        {{-- Validation errors --}}

        @if ($errors->any())

            <div class="alert alert-danger">

                @foreach ($errors->all() as $error)

                    <div>{{ $error }}</div>

                @endforeach

            </div>

        @endif

        {{-- Search and filters --}}

        <form method="GET"
              action="{{ route('all.product') }}"
              class="form-inline mb-3">

            <input type="text"
                   name="q"
                   class="form-control mr-2 mb-2"
                   placeholder="Product name or code"
                   autocomplete="off"
                   value="{{ $q }}">

            <select name="category"
                    class="form-control mr-2 mb-2">

                <option value="">
                    All categories
                </option>

                @foreach ($categories as $c)

                    <option value="{{ $c }}"
                        {{ $category === $c ? 'selected' : '' }}>

                        {{ $c }}

                    </option>

                @endforeach

            </select>

            <select name="stock"
                    class="form-control mr-2 mb-2">

                <option value="">
                    All stock levels
                </option>

                <option value="low"
                    {{ $stock === 'low' ? 'selected' : '' }}>

                    Low stock

                </option>

                <option value="negative"
                    {{ $stock === 'negative' ? 'selected' : '' }}>

                    Negative stock

                </option>

                <option value="out"
                    {{ $stock === 'out' ? 'selected' : '' }}>

                    Out of stock (0)

                </option>

            </select>

            <button type="submit"
                    class="btn btn-primary mr-2 mb-2">

                Filter

            </button>

            @if ($q !== '' || $category !== '' || $stock)

                <a href="{{ route('all.product') }}"
                   class="btn btn-light mb-2">

                    Clear

                </a>

            @endif

        </form>

        {{-- Product inventory table --}}

        <div class="table-responsive">

            <table class="table table-bordered product-table"
                   width="100%"
                   cellspacing="0">

                <thead>

                    <tr>

                        <th>Code</th>

                        <th>Name</th>

                        <th>Category</th>

                        <th>Unit</th>

                        <th>Stock</th>

                        <th>Unit Price</th>

                        <th>Sale Price</th>

                        <th>Supplier</th>

                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($products as $row)

                        <tr>

                            {{-- Product code --}}

                            <td class="product-code">

                                {{ $row->product_code }}

                            </td>

                            {{-- Product name --}}

                            <td class="product-name">

                                {{ $row->name }}

                            </td>

                            {{-- Category --}}

                            <td>

                                {{ $row->category }}

                            </td>

                            {{-- Unit of measurement --}}

                            <td>

                                {{ $row->unit }}

                            </td>

                            {{-- Current stock --}}

                            @if ($row->stock < 0)

                                <td class="text-danger">

                                    <strong>

                                        {{ round((float) $row->stock, 2) }}

                                    </strong>

                                </td>

                            @elseif ($row->stock > 0)

                                <td>

                                    {{ round((float) $row->stock, 2) }}

                                </td>

                            @else

                                <td>

                                    Out of Stock

                                </td>

                            @endif

                            {{-- Unit price --}}

                            <td class="price-column">

                                {{ number_format((float) $row->unit_price, 2) }}

                            </td>

                            {{-- Sale price --}}

                            <td class="price-column">

                                {{ number_format((float) $row->sales_unit_price, 2) }}

                            </td>

                            {{-- Supplier name only --}}

                            <td class="supplier-column">

                                @if ($row->supplier)

                                    {{ $row->supplier->name }}

                                    @if ($row->supplier->trashed())

                                        <small class="text-muted d-block">

                                            Archived

                                        </small>

                                    @endif

                                @else

                                    <span class="text-muted">

                                        Not yet identified

                                    </span>

                                @endif

                            </td>

                            {{-- Action buttons --}}

                            <td class="actions-cell">

                                <div class="product-action-buttons">

                                    {{-- Edit product --}}

                                    <a href="{{ route('product.edit', $row->id) }}"
                                       class="btn btn-sm btn-info">

                                        Edit

                                    </a>

                                    {{-- Receive stocks --}}

                                    <a href="{{ route('receiving.create') }}"
                                       class="btn btn-sm btn-success">

                                        Receive

                                    </a>

                                    {{-- Adjust stocks --}}

                                    <a href="{{ route('stock.adjust', ['product' => $row->id]) }}"
                                       class="btn btn-sm btn-warning">

                                        Adjust

                                    </a>

                                    {{-- Stock history --}}

                                    <a href="{{ route('stock.history', $row->id) }}"
                                       class="btn btn-sm btn-secondary">

                                        History

                                    </a>

                                    {{-- Delete product --}}

                                    <form method="POST"
                                          action="{{ route('product.delete', $row->id) }}"
                                          data-name="{{ $row->name }}"
                                          onsubmit="return askReason(this);">

                                        @csrf

                                        <input type="hidden"
                                               name="reason">

                                        <button type="submit"
                                                class="btn btn-sm btn-danger">

                                            Delete

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="9"
                                class="text-center text-muted py-4">

                                No products found.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}

        <div class="d-flex justify-content-between align-items-center flex-wrap">

            <div class="small text-muted">

                Showing {{ $products->firstItem() ?: 0 }}
                to {{ $products->lastItem() ?: 0 }}
                of {{ $products->total() }}

            </div>

            {{ $products->links('pagination::bootstrap-4') }}

        </div>

    </div>

</div>

@endsection

@section('script')

<script>

    function askReason(form) {

        var reason = prompt(
            'Reason for deleting "' + form.dataset.name + '":'
        );

        if (!reason || !reason.trim()) {

            return false;

        }

        form.elements.reason.value = reason.trim();

        return true;

    }

</script>

@endsection