@extends('layouts.admin_master')
@section('content')
@php $q = function ($v) { return rtrim(rtrim(number_format((float) $v, 2), '0'), '.') ?: '0'; }; @endphp
<style>
    .cs-table { font-size: 13px; }
    .cs-table td.num, .cs-table th.num { text-align: right; white-space: nowrap; }
</style>

<div class="card mb-4">
    <div class="card-header"><i class="fas fa-file-signature mr-1"></i> Inventory Control Sheet</div>
    <div class="card-body">

        <form method="GET" action="{{ route('report.control') }}" class="form-inline mb-3">
            <label class="mr-2">Supplier</label>
            <select name="supplier_id" class="form-control mr-3" required>
                <option value="">Choose a supplier</option>
                @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" {{ $supplierId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary mr-2">Show</button>
            @if ($report)
                <a class="btn btn-success mr-2" href="{{ route('report.control.excel', ['supplier_id' => $supplierId]) }}"><i class="fas fa-file-excel"></i> Export Excel</a>
                <a class="btn btn-danger" target="_blank" href="{{ route('report.control.print', ['supplier_id' => $supplierId]) }}"><i class="fas fa-file-pdf"></i> Print / Save as PDF</a>
            @endif
        </form>
        <p class="text-muted small">Recorded deliveries and verified opening stock only. Blank sales and balance cells mean not tracked per delivery. Historical amounts are retained.</p>

        @if ($report)
            <p class="mb-3">
                <b>Name of Enterprise:</b> {{ $report['supplier']->name }}<br>
                <b>Address:</b> {{ $report['supplier']->address ?: '-' }}<br>
                <b>Contact Number:</b> {{ $report['supplier']->contact_no ?: '-' }}
            </p>
            <div class="table-responsive">
                <table class="table table-bordered table-sm cs-table">
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th><th>Commodity</th><th class="num">Quantity delivered</th><th class="num">Unit price</th>
                            <th class="num">Sales (unit)</th><th class="num">Sales (peso)</th><th class="num">Quantity left</th><th>Date processed</th><th>Expiry date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['rows'] as $x)
                            <tr>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($x['date'])->format('m/d/Y') }}</td>
                                <td>{{ $x['commodity'] }}@if ($x['history']) <small>(history)</small>@elseif ($x['opening']) <small>(opening stock)</small>@endif</td>
                                <td class="num">{{ $q($x['delivered']) }} {{ $x['unit'] }}</td>
                                <td class="num">{{ $x['price'] === null ? '' : number_format($x['price'], 2) }}</td>
                                <td class="num">{{ $x['sold'] === null ? '' : $q($x['sold']) }}</td>
                                <td class="num">{{ $x['sales'] === null ? '' : number_format($x['sales'], 2) }}</td>
                                <td class="num">{{ $x['left'] === null ? '' : $q($x['left']) }}</td>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($report['processed'])->format('m/d/Y') }}</td>
                                <td></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">No deliveries from this supplier yet.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="font-weight-bold"><td colspan="5" class="text-right">Recorded historical sales only</td><td class="num">{{ number_format($report['total_sales'], 2) }}</td><td colspan="3"></td></tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
