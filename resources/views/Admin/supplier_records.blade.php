@extends('layouts.admin_master')
@section('content')
@php $q2 = function ($v) { return rtrim(rtrim(number_format((float) $v, 2), '0'), '.') ?: '0'; }; @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Historical Deliveries</h4><a href="{{ route('supplier.directory') }}" class="small">Back to Suppliers</a>
        <small class="text-muted">Deliveries typed straight from the paper. History only: stock and money are not changed.</small>
    </div>
    <a href="{{ route('past.create', ['supplier_id' => $supplierId ?: null]) }}" class="btn btn-success">+ Add record</a>
</div>

@include('Admin.partials.messages')

<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2"><div class="border rounded p-2 bg-white"><small class="text-muted">Records</small><div class="h4 mb-0">{{ $tiles['records'] }}</div></div></div>
    <div class="col-6 col-md-3 mb-2"><div class="border rounded p-2 bg-white"><small class="text-muted">Unique suppliers</small><div class="h4 mb-0">{{ $tiles['suppliers'] }}</div></div></div>
    <div class="col-6 col-md-3 mb-2"><div class="border rounded p-2 bg-white"><small class="text-muted">Sales (PHP)</small><div class="h4 mb-0">{{ number_format($tiles['sales'], 2) }}</div></div></div>
</div>

<form method="GET" action="{{ route('past.index') }}" class="form-row mb-3">
    <input type="hidden" name="supplier_id" value="{{ $supplierId ?: '' }}">
    <div class="col-12 col-md-6 mb-2"><input type="text" name="q" class="form-control" placeholder="Search supplier or commodity, then press Enter" value="{{ $q }}"></div>
    <div class="col-6 col-md-2 mb-2">
        <select name="month" class="form-control" onchange="this.form.submit()">
            <option value="">All months</option>
            @foreach ($months as $m)
                <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ \Carbon\Carbon::parse($m . '-01')->format('F Y') }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2 mb-2">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="active" {{ $status == 'active' ? 'selected' : '' }}>Active</option>
            <option value="void" {{ $status == 'void' ? 'selected' : '' }}>Voided</option>
            <option value="all" {{ $status == 'all' ? 'selected' : '' }}>All</option>
        </select>
    </div>
</form>

<div class="card mb-4">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead>
                    <tr><th>Supplier</th><th>Delivery date</th><th>Commodity</th><th class="text-right">Delivered</th><th class="text-right">Unit price</th><th class="text-right">Sold</th><th class="text-right">Sales (PHP)</th><th class="text-right">Left</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr @if ($r->voided_at) class="text-muted" @endif>
                            <td><b>{{ $r->supplier->name }}</b>@if ($r->notes)<br><small class="text-muted">{{ $r->notes }}</small>@endif</td>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->delivery_date)->format('M d, Y') }}</td>
                            <td>{{ $r->commodity }}</td>
                            <td class="text-right text-nowrap">{{ $q2($r->delivered) }} {{ $r->unit }}</td>
                            <td class="text-right">{{ number_format($r->unit_price, 2) }}</td>
                            <td class="text-right">{{ $q2($r->sold_qty) }}</td>
                            <td class="text-right">{{ number_format($r->sold_amount, 2) }}</td>
                            <td class="text-right">{{ $q2($r->left_qty) }}</td>
                            <td class="text-nowrap text-right">
                                @if ($r->voided_at)
                                    <small>Voided: {{ $r->void_reason }}</small>
                                @else
                                    <a href="{{ route('past.edit', $r->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <form method="POST" action="{{ route('past.void', $r->id) }}" class="d-inline"
                                          data-action-type="reason" data-action-title="Void supplier record"
                                          data-action-message="Please provide a reason for voiding this supplier record."
                                          data-action-field="void_reason" data-action-maxlength="200" data-action-confirm="Void record">
                                        @csrf
                                        <input type="hidden" name="void_reason">
                                        <button class="btn btn-sm btn-outline-danger">Void</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No records yet. Press "+ Add record".</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
