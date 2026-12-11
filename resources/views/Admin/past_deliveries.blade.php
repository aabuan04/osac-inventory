@extends('layouts.admin_master')
@section('content')
@php
    $q2 = function ($v) { return rtrim(rtrim(number_format((float) $v, 2), '0'), '.') ?: '0'; };
    $filtered = $q !== '' || $month !== '' || $supplierId > 0;
@endphp
<div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
    <div class="mb-2">
        <h4 class="mb-1">
            <i class="fas fa-history mr-1"></i> Delivery Records
            <span class="badge badge-secondary align-middle" style="font-size:12px">History only</span>
        </h4>
        <div class="small text-muted">Old deliveries typed from the paper forms. They do <b>not</b> change stock, cash or supplier payables.</div>
    </div>
    <a href="{{ route('receiving.create', ['old' => 1]) }}" class="btn btn-success no-print">+ Add delivery record</a>
</div>

@include('Admin.partials.messages')

<div class="card mb-3 no-print">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('past.index') }}" class="form-row align-items-end">
            <div class="form-group col-md-4 mb-2">
                <label class="small mb-1">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Supplier, commodity or notes" value="{{ $q }}">
            </div>
            <div class="form-group col-md-2 mb-2">
                <label class="small mb-1">Month</label>
                <input type="month" name="month" class="form-control" value="{{ $month }}">
            </div>
            <div class="form-group col-md-3 mb-2">
                <label class="small mb-1">Supplier</label>
                <select name="supplier_id" class="form-control">
                    <option value="">All suppliers</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" {{ $supplierId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-3 mb-2">
                <button type="submit" class="btn btn-primary">Search</button>
                @if ($filtered)
                    <a href="{{ route('past.index') }}" class="btn btn-secondary">Clear</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4 mb-2">
        <div class="card h-100"><div class="card-body py-2">
            <div class="small text-muted">{{ $monthLabel ?: 'All months' }}{{ $filtered ? ' (filtered)' : '' }}</div>
            <div class="h5 mb-0">{{ (int) optional($totals)->row_count }} line(s)</div>
        </div></div>
    </div>
    <div class="col-md-4 mb-2">
        <div class="card h-100"><div class="card-body py-2">
            <div class="small text-muted">Value delivered (quantity x unit price)</div>
            <div class="h5 mb-0">Php {{ number_format((float) optional($totals)->delivered_value, 2) }}</div>
        </div></div>
    </div>
    <div class="col-md-4 mb-2">
        <div class="card h-100"><div class="card-body py-2">
            <div class="small text-muted">Sales (peso)</div>
            <div class="h5 mb-0">Php {{ number_format((float) optional($totals)->sold_total, 2) }}</div>
        </div></div>
    </div>
</div>
<div class="small text-muted mb-3">Totals do not include voided lines. Use them to compare with the paper forms for the same month.</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Date</th><th>Supplier</th><th>Commodity</th>
                        <th class="text-right">Delivered</th><th class="text-right">Unit price</th>
                        <th class="text-right">Sold</th><th class="text-right">Sales (peso)</th><th class="text-right">Left</th>
                        <th>Notes</th><th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr @if ($r->voided_at) class="text-muted" @endif>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->delivery_date)->format('M d, Y') }}</td>
                            <td>{{ optional($r->supplier)->name }}</td>
                            <td>{{ $r->commodity }}</td>
                            <td class="text-right">{{ $q2($r->delivered) }} {{ $r->unit }}</td>
                            <td class="text-right">{{ number_format($r->unit_price, 2) }}</td>
                            <td class="text-right">{{ $q2($r->sold_qty) }}</td>
                            <td class="text-right">{{ number_format($r->sold_amount, 2) }}</td>
                            <td class="text-right">{{ $q2($r->left_qty) }}</td>
                            <td>{{ $r->notes }}</td>
                            <td class="text-nowrap no-print">
                                @if ($r->voided_at)
                                    Voided: {{ $r->void_reason }}
                                @else
                                    <a href="{{ route('past.edit', $r->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="POST" action="{{ route('past.void', $r->id) }}" class="d-inline"
                                          onsubmit="var r = prompt('Reason for voiding:'); if (!r || !r.trim()) { return false; } this.elements.void_reason.value = r; return true;">
                                        @csrf
                                        <input type="hidden" name="void_reason">
                                        <button class="btn btn-sm btn-outline-danger">Void</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted">
                            @if ($filtered)
                                No records match your filters.
                            @else
                                No delivery records yet. Press <b>+ Add delivery record</b> to encode a paper form.
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3 no-print">{{ $rows->links('pagination::bootstrap-4') }}</div>
    </div>
</div>
@endsection