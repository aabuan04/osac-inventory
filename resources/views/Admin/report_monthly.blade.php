@extends('layouts.admin_master')
@section('content')
@php
    $t = $report['total'];
    $n = function ($v) { return $v === null ? '' : number_format((float) $v, 2); };
    $z = function ($v) { return $v ? number_format((float) $v, 2) : ''; };
@endphp
<style>
    .mr-table { font-size: 13px; }
    .mr-table th { white-space: nowrap; }
    .mr-table td.num, .mr-table th.num { text-align: right; white-space: nowrap; }
    @media print {
        .sb-topnav, #layoutSidenav_nav, footer, .no-print { display: none !important; }
        #layoutSidenav_content { padding-left: 0 !important; margin-left: 0 !important; }
        .card { border: none !important; }
        .card-header { display: none; }
        .mr-table { font-size: 10px; }
        .table-responsive { overflow: visible !important; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    }
</style>

<div class="card mb-4">
    <div class="card-header"><i class="fas fa-file-alt mr-1"></i> Monthly Report</div>
    <div class="card-body">

        <form method="GET" action="{{ route('report.monthly') }}" class="form-inline mb-3 no-print">
            <label class="mr-2">Month</label>
            <input type="month" name="month" class="form-control mr-3" value="{{ $month }}">
            <button type="submit" class="btn btn-primary mr-2">Show</button>
            <a class="btn btn-success mr-2" href="{{ route('report.monthly.excel', ['month' => $month]) }}"><i class="fas fa-file-excel"></i> Export Excel</a>
            <a class="btn btn-danger" target="_blank" href="{{ route('report.monthly.print', ['month' => $month]) }}"><i class="fas fa-file-pdf"></i> Print / Save as PDF</a>
        </form>
        <p class="text-muted small no-print">Print / Save as PDF opens a clean page. In the print window, choose the paper size (A4, Letter, Legal) and Portrait or Landscape under More settings.</p>

        <h5 class="mb-1">OSAC Sales - {{ \Carbon\Carbon::parse($report['start'])->format('F Y') }}</h5>
        <p class="mb-3 small">
            Beginning cash: {{ $report['beginning_cash'] === null ? 'not set' : number_format($report['beginning_cash'], 2) }}
            &nbsp;|&nbsp; Credit balance brought forward: {{ number_format($report['beginning_credit'], 2) }}
        </p>

        <div class="table-responsive">
            <table class="table table-bordered table-sm mr-table">
                <thead class="thead-light">
                    <tr>
                        <th>Date</th><th>Particulars</th>
                        <th class="num">Cash Sales</th><th class="num">Credit Sales</th><th class="num">Total Sales</th>
                        <th class="num">Credit Balance</th><th class="num">Credit Collections</th>
                        <th class="num">Cash Borrowed</th><th class="num">Payments/Expenses</th><th class="num">Running Balance Cash Only</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'] as $x)
                        <tr>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($x['date'])->format('m/d/Y') }}</td>
                            <td>{{ $x['text'] }}</td>
                            <td class="num">{{ $z($x['cash_sales']) }}</td>
                            <td class="num">{{ $z($x['credit_sales']) }}</td>
                            <td class="num">{{ $z($x['total_sales']) }}</td>
                            <td class="num">{{ $n($x['credit_balance']) }}</td>
                            <td class="num">{{ $z($x['collections']) }}</td>
                            <td class="num">{{ $z($x['borrowed']) }}</td>
                            <td class="num">{{ $z($x['payments']) }}</td>
                            <td class="num">{{ $n($x['running']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted">No transactions in this month.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="font-weight-bold table-secondary">
                        <td></td><td>TOTAL</td>
                        <td class="num">{{ $n($t['cash_sales']) }}</td><td class="num">{{ $n($t['credit_sales']) }}</td><td class="num">{{ $n($t['total_sales']) }}</td>
                        <td class="num">{{ $n($t['credit_balance']) }}</td><td class="num">{{ $n($t['collections']) }}</td>
                        <td class="num">{{ $n($t['borrowed']) }}</td><td class="num">{{ $n($t['payments']) }}</td><td class="num">{{ $n($t['running']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="small text-muted">Cash Sales includes GCash and Bank Transfer sales (marked in Particulars). Running Balance counts cash only. A cash advance repayment shows as a negative under Cash Borrowed.</p>
    </div>
</div>
@endsection
