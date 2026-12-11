@extends('layouts.admin_master')
@section('content')
@php
    $n = function ($v) { return $v === null ? '-' : number_format((float) $v, 2); };
    $groups = ['product' => 'By Product', 'category' => 'By Category', 'supplier' => 'By Supplier'];
    $badge = ['Fast' => 'success', 'Slow' => 'warning', 'Dead' => 'danger'];
@endphp
<style>
    @media print {
        .sb-topnav, #layoutSidenav_nav, footer, .no-print { display: none !important; }
        #layoutSidenav_content { padding-left: 0 !important; margin-left: 0 !important; }
        .card { border: none !important; }
        .card-header { display: none; }
        table { font-size: 10px; }
    }
</style>
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-chart-pie mr-1"></i> Sales Analysis</div>
    <div class="card-body">
        <form method="GET" action="{{ route('report.sales') }}" class="form-inline mb-3 no-print">
            <label class="mr-2">From</label><input type="date" name="from" class="form-control mr-3" value="{{ $from }}">
            <label class="mr-2">To</label><input type="date" name="to" class="form-control mr-3" value="{{ $to }}">
            <select name="group" class="form-control mr-3">
                @foreach ($groups as $k => $label)
                    <option value="{{ $k }}" {{ $group === $k ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary mr-2">Show</button>
            <a class="btn btn-success mr-2" href="{{ route('report.sales.excel', ['from' => $from, 'to' => $to, 'group' => $group]) }}"><i class="fas fa-file-excel"></i> Export Excel</a>
            <a class="btn btn-danger" target="_blank" href="{{ route('report.sales.print', ['from' => $from, 'to' => $to, 'group' => $group]) }}"><i class="fas fa-print"></i> Print</a>
        </form>

        <h5>Sales {{ $groups[$group] }}: {{ \Carbon\Carbon::parse($from)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}</h5>

        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    @if ($group === 'product')
                        <tr><th>Product</th><th>Category</th><th>Supplier</th><th class="text-right">Qty sold</th><th class="text-right">Sales</th><th class="text-right">Cost</th><th class="text-right">Margin</th><th class="text-right">Margin %</th><th class="text-right">Stock</th><th>Last sale</th><th>Movement</th></tr>
                    @else
                        <tr><th>{{ ucfirst($group) }}</th><th class="text-right">Products</th><th class="text-right">Sales</th><th class="text-right">Cost</th><th class="text-right">Margin</th><th class="text-right">Margin %</th></tr>
                    @endif
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        @if ($group === 'product')
                            <tr>
                                <td>{{ $r['name'] }}</td><td>{{ $r['category'] }}</td><td>{{ $r['supplier'] }}</td>
                                <td class="text-right">{{ $r['qty'] + 0 }} {{ $r['unit'] }}</td>
                                <td class="text-right">{{ $n($r['amount']) }}</td><td class="text-right">{{ $n($r['cost']) }}</td>
                                <td class="text-right {{ $r['margin'] < 0 ? 'text-danger' : '' }}">{{ $n($r['margin']) }}</td>
                                <td class="text-right">{{ $r['margin_pct'] === null ? '-' : $r['margin_pct'] . '%' }}</td>
                                <td class="text-right">{{ $r['stock'] + 0 }}</td>
                                <td>{{ $r['last_sale'] ? \Carbon\Carbon::parse($r['last_sale'])->format('m/d/Y') : '-' }}</td>
                                <td>@if (isset($badge[$r['movement']]))<span class="badge badge-{{ $badge[$r['movement']] }}">{{ $r['movement'] }}</span>@else - @endif</td>
                            </tr>
                        @else
                            <tr>
                                <td>{{ $r['name'] }}</td><td class="text-right">{{ $r['products'] }}</td>
                                <td class="text-right">{{ $n($r['amount']) }}</td><td class="text-right">{{ $n($r['cost']) }}</td>
                                <td class="text-right {{ $r['margin'] < 0 ? 'text-danger' : '' }}">{{ $n($r['margin']) }}</td>
                                <td class="text-right">{{ $r['margin_pct'] === null ? '-' : $r['margin_pct'] . '%' }}</td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="11" class="text-center text-muted">No data.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="font-weight-bold table-secondary">
                        @if ($group === 'product')
                            <td colspan="4">TOTAL</td>
                        @else
                            <td colspan="2">TOTAL</td>
                        @endif
                        <td class="text-right">{{ $n($total['amount']) }}</td><td class="text-right">{{ $n($total['cost']) }}</td>
                        <td class="text-right">{{ $n($total['margin']) }}</td><td class="text-right">{{ $total['margin_pct'] === null ? '-' : $total['margin_pct'] . '%' }}</td>
                        @if ($group === 'product')<td colspan="3"></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="small text-muted">
            Cost = quantity sold x the product's current cost (from the latest receiving), so Margin is an estimate.
            Supplier = the supplier of the latest receiving of that product. Void sales are not counted.<br>
            <b>Fast</b> = top quarter by sales amount, <b>Slow</b> = sold but lower, <b>Dead</b> = no sales in this period but still has stock.
        </div>
    </div>
</div>
@endsection
