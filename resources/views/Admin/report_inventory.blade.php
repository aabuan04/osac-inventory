@extends('layouts.admin_master')
@section('content')
<style>
    @media print {
        .sb-topnav, #layoutSidenav_nav, footer, .no-print { display: none !important; }
        #layoutSidenav_content { padding-left: 0 !important; margin-left: 0 !important; }
        .card { border: none !important; }
    }
</style>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-boxes mr-1"></i> Inventory Report
    </div>
    <div class="card-body">

        <form method="GET" action="{{ route('report.inventory') }}" class="form-inline mb-4 no-print">
            <label class="mr-2">From</label>
            <input type="date" name="from" class="form-control mr-3" value="{{ $from }}">
            <label class="mr-2">To</label>
            <input type="date" name="to" class="form-control mr-3" value="{{ $to }}">
            <button type="submit" class="btn btn-primary mr-2">Show</button>
            <button type="button" class="btn btn-success" onclick="window.print()">Print</button>
        </form>

        <h5 class="mb-3">
            {{ \Carbon\Carbon::parse($from)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}
        </h5>

        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Supplier</th>
                        <th>Date received</th>
                        <th>Products/Description</th>
                        <th>Unit of measure</th>
                        <th class="text-right">Beginning inventory</th>
                        <th class="text-right">Received</th>
                        <th class="text-right">Unit price</th>
                        <th class="text-right">Sales (Php)</th>
                        <th class="text-right">Sales (unit)</th>
                        <th class="text-right">Adjustments</th>
                        <th class="text-right">Ending inventory</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r['supplier'] }}</td>
                            <td>{{ $r['last_date'] ? \Carbon\Carbon::parse($r['last_date'])->format('M d, Y') : '' }}</td>
                            <td>{{ $r['name'] }}</td>
                            <td>{{ $r['unit'] }}</td>
                            <td class="text-right">{{ $r['beginning'] }}</td>
                            <td class="text-right">{{ $r['received'] }}</td>
                            <td class="text-right">{{ number_format((float) $r['price'], 2) }}</td>
                            <td class="text-right">{{ number_format($r['sales_php'], 2) }}</td>
                            <td class="text-right">{{ $r['sales_qty'] }}</td>
                            <td class="text-right">{{ $r['adjusted'] }}</td>
                            <td class="text-right"><b>{{ $r['ending'] }}</b></td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted">No products yet.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="7" class="text-right">TOTAL SALES</th>
                        <th class="text-right">{{ number_format($totalSales, 2) }}</th>
                        <th colspan="3"></th>
                    </tr>
                </tfoot>
            </table>
        </div>

                <p class="text-muted small mb-0">
            Quantities are computed from the stock history.
        </p>
    </div>
</div>
@endsection