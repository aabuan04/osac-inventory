@extends('layouts.admin_master')
@section('content')
@php $q = function ($v) { return rtrim(rtrim(number_format((float) $v, 2), '0'), '.') ?: '0'; }; @endphp
<style>
    .cs-table { font-size: 13px; }
    .cs-table td.num, .cs-table th.num { text-align: right; white-space: nowrap; }
</style>

<div class="card mb-4">
    <div class="card-header"><i class="fas fa-file-invoice mr-1"></i> Supplier Statement</div>
    <div class="card-body">

        <form method="GET" action="{{ route('report.statement') }}" class="form-inline mb-3">
            <label class="mr-2">Supplier</label>
            <select name="supplier_id" class="form-control mr-3" required>
                <option value="">Select a supplier</option>
                @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" {{ $supplierId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary mr-2">Show</button>
            @if ($report)
                <a class="btn btn-success mr-2" href="{{ route('report.statement.excel', ['supplier_id' => $supplierId]) }}"><i class="fas fa-file-excel"></i> Export Excel</a>
                <a class="btn btn-danger" target="_blank" href="{{ route('report.statement.print', ['supplier_id' => $supplierId]) }}"><i class="fas fa-file-pdf"></i> Print / Save as PDF</a>
            @endif
        </form>
        <p class="text-muted small">One row per product, from the first delivery up to today. Quantity = beginning inventory + everything received. Ending quantity = quantity - sold - pulled out. It uses the same numbers as the Inventory Control Sheet.</p>

        @if ($report)
            <p class="mb-3">
                <b>Supplier name:</b> {{ $report['supplier']->name }}<br>
                <b>Address:</b> {{ $report['supplier']->address ?: '-' }}<br>
                <b>Date:</b> {{ \Carbon\Carbon::parse($report['date'])->format('m/d/Y') }}
            </p>
            <div class="table-responsive">
                <table class="table table-bordered table-sm cs-table">
                    <thead class="thead-light">
                        <tr>
                            <th>Products / Description</th><th>Unit of measurement</th><th class="num">Quantity (beginning inventory)</th>
                            <th class="num">Unit price</th><th class="num">Sales (PHP)</th><th class="num">Sales (unit)</th><th class="num">Ending quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['rows'] as $x)
                            <tr>
                                <td>{{ $x['product'] }}</td>
                                <td>{{ $x['unit'] }}</td>
                                <td class="num">{{ $q($x['quantity']) }}</td>
                                <td class="num">{{ number_format($x['price'], 2) }}</td>
                                <td class="num">{{ number_format($x['sales'], 2) }}</td>
                                <td class="num">{{ $q($x['sold']) }}</td>
                                <td class="num">{{ $q($x['ending']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No deliveries from this supplier yet.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="font-weight-bold"><td colspan="4" class="text-right">TOTAL</td><td class="num">{{ number_format($report['total_sales'], 2) }}</td><td colspan="2"></td></tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
