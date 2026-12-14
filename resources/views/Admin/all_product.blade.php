
@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-table mr-1"></i>
        Products in Stock
    </div>
    <div class="card-body">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="GET" action="{{ route('all.product') }}" class="form-inline mb-3">
            <input type="text" name="q" class="form-control mr-2 mb-2" placeholder="Product name or code" value="{{ $q }}">
            <select name="category" class="form-control mr-2 mb-2">
                <option value="">All categories</option>
                @foreach ($categories as $c)
                    <option value="{{ $c }}" {{ $category === $c ? 'selected' : '' }}>{{ $c }}</option>
                @endforeach
            </select>
            <select name="stock" class="form-control mr-2 mb-2">
                <option value="">All stock levels</option>
                <option value="low" {{ $stock === 'low' ? 'selected' : '' }}>Low stock</option>
                <option value="negative" {{ $stock === 'negative' ? 'selected' : '' }}>Negative stock</option>
                <option value="out" {{ $stock === 'out' ? 'selected' : '' }}>Out of stock (0)</option>
            </select>
            <button type="submit" class="btn btn-primary mr-2 mb-2">Filter</button>
            @if ($q !== '' || $category !== '' || $stock)
                <a href="{{ route('all.product') }}" class="btn btn-light mb-2">Clear</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th class="text-nowrap">Code</th>
                        <th class="text-nowrap">Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Stock</th>
                        <th>Unit Price</th>
                        <th>Sale Price</th>
                        <th class="text-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $row)
                    <tr>
                        <td class="text-nowrap">{{ $row->product_code }}</td>
                        <td class="text-nowrap">{{ $row->name }}</td>
                        <td>{{ $row->category }}</td>
                        <td>{{ $row->unit }}</td>

                        @if($row->stock < 0)
                            <td class="text-danger"><b>{{ round((float) $row->stock, 2) }}</b></td>
                        @elseif($row->stock > 0)
                            <td>{{ round((float) $row->stock, 2) }}</td>
                        @else
                            <td>Out of Stock</td>
                        @endif

                        <td>{{ $row->unit_price }}</td>
                        <td>{{ $row->sales_unit_price }}</td>
                        <td class="text-nowrap actions-cell">
                            <div class="table-actions table-actions-nowrap">
                                <a href="{{ route('product.edit', $row->id) }}" class="btn btn-sm btn-info">Edit</a>
                                <a href="{{ route('receiving.create') }}" class="btn btn-sm btn-success">Receive</a>
                                <a href="{{ route('stock.adjust', ['product' => $row->id]) }}" class="btn btn-sm btn-warning">Adjust</a>
                                <a href="{{ route('stock.history', $row->id) }}" class="btn btn-sm btn-secondary">History</a>
                                <form method="POST" action="{{ route('product.delete', $row->id) }}" class="d-inline"
                                      data-action-type="reason"
                                      data-action-title="Delete product"
                                      data-action-message="You are about to delete this product. Please provide a reason."
                                      data-action-reason-label="Reason for deleting {{ $row->name }}"
                                      data-action-field="reason"
                                      data-action-maxlength="200"
                                      data-action-confirm="Delete product">
                                    @csrf
                                    <input type="hidden" name="reason">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center">
            <div class="small text-muted">Showing {{ $products->firstItem() ?: 0 }} to {{ $products->lastItem() ?: 0 }} of {{ $products->total() }}</div>
            {{ $products->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
