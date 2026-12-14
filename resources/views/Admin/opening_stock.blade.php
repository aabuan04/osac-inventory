@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <span><i class="fas fa-box-open mr-1"></i> Opening Stock</span>
        @if ($start)<small class="text-muted">Starting date: {{ \Carbon\Carbon::parse($start)->format('M d, Y') }}</small>@endif
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')
        @if (!$start)
            <div class="alert alert-warning mb-0">Set the system start date first. Ask your administrator to set the date in System Settings.
                @if (auth()->user()->is_admin)<a href="{{ route('settings.index') }}" class="btn btn-sm btn-success ml-2">System Settings</a>@endif
            </div>
        @else
            <p>Enter the products and quantities physically present on the starting date. No supplier or past delivery record is needed.</p>
            <p class="small text-muted">Enter the known unit cost. For new products it is also the initial selling price; update the selling price in Product List if different. Products with existing stock or stock movements must use Adjust Stock instead.</p>
            <datalist id="osProducts">@foreach ($products as $p)<option value="{{ $p->name }}"></option>@endforeach</datalist>
            @include('Admin.partials.unit_list')
            <form method="POST" action="{{ route('opening.store') }}" id="opening-form">
                @csrf
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead><tr><th style="min-width:200px">Product Name / Description</th><th style="min-width:120px">Unit of Measurement</th><th style="min-width:115px">Quantity</th><th style="min-width:120px">Unit Price (Php)</th><th style="min-width:125px" class="text-right">Total Amount (Php)</th><th>Action</th></tr></thead>
                        <tbody id="opening-rows">
                            @foreach (array_values(old('rows', [[], [], []])) as $i => $row)
                                <tr>
                                    <td><input type="text" name="rows[{{ $i }}][name]" list="osProducts" autocomplete="off" maxlength="150" class="form-control" aria-label="Product name" value="{{ $row['name'] ?? '' }}"></td>
                                    <td><input type="text" name="rows[{{ $i }}][unit]" list="unitList" autocomplete="off" maxlength="50" class="form-control" aria-label="Unit" value="{{ $row['unit'] ?? '' }}"></td>
                                    <td><input type="number" step="0.01" min="0.01" name="rows[{{ $i }}][quantity]" class="form-control" aria-label="Quantity" data-qty value="{{ $row['quantity'] ?? '' }}"></td>
                                    <td><input type="number" step="0.01" min="0" max="99999999.99" name="rows[{{ $i }}][unit_price]" class="form-control" aria-label="Unit price" data-price value="{{ $row['unit_price'] ?? '' }}"></td>
                                    <td class="text-right align-middle" data-amount>0.00</td>
                                    <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-light" data-remove-row aria-label="Remove product">Remove</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr><th colspan="4" class="text-right">TOTAL INVENTORY VALUE (PHP)</th><th class="text-right" id="opening-total">0.00</th><th></th></tr></tfoot>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-success mb-2" id="opening-add">+ Add Product</button>
                    <button type="submit" class="btn btn-success mb-2">Save Opening Stock</button>
                </div>
            </form>
            <template id="opening-row-template">
                <tr>
                    <td><input type="text" data-name="name" list="osProducts" autocomplete="off" maxlength="150" class="form-control" aria-label="Product name"></td>
                    <td><input type="text" data-name="unit" list="unitList" autocomplete="off" maxlength="50" class="form-control" aria-label="Unit"></td>
                    <td><input type="number" data-name="quantity" step="0.01" min="0.01" class="form-control" data-qty aria-label="Quantity"></td>
                    <td><input type="number" data-name="unit_price" step="0.01" min="0" max="99999999.99" class="form-control" data-price aria-label="Unit price"></td>
                    <td class="text-right align-middle" data-amount>0.00</td>
                    <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-light" data-remove-row aria-label="Remove product">Remove</button></td>
                </tr>
            </template>
        @endif
    </div>
</div>
@if ($done->count())
    <div class="card mb-4">
        <div class="card-header">Recently Saved Opening Stock</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead><tr><th>Date</th><th>Product</th><th>Unit</th><th class="text-right">Quantity</th><th class="text-right">Unit Price (Php)</th><th class="text-right">Total (Php)</th><th>Encoded by</th></tr></thead>
                    <tbody>
                        @foreach ($done as $m)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($m->movement_date)->format('M d, Y') }}</td>
                                <td>{{ optional($m->product)->name ?: 'Deleted product' }}</td>
                                <td>{{ optional($m->product)->unit }}</td>
                                <td class="text-right">{{ $m->quantity + 0 }}</td>
                                <td class="text-right">{{ $m->opening_unit_price === null ? 'Not recorded' : number_format($m->opening_unit_price, 2) }}</td>
                                <td class="text-right">{{ $m->opening_unit_price === null ? 'Not recorded' : number_format($m->quantity * $m->opening_unit_price, 2) }}</td>
                                <td>{{ optional($m->user)->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <a href="{{ route('all.product') }}" class="btn btn-sm btn-info">View Product List</a>
        </div>
    </div>
@endif
@endsection
@section('script')
<script src="{{ asset('js/opening-stock.js') }}" defer></script>
@endsection
