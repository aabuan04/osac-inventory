<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>OSAC Monthly Report {{ $month }}</title>
@php
    $n = function ($v) { return $v === null ? '' : number_format((float) $v, 2); };
    $z = function ($v) { return $v ? number_format((float) $v, 2) : ''; };
    $t = $report['total'];
    $fs = 8.5;
@endphp
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: {{ $fs }}pt; margin: 0; color: #000; }
    h2 { margin: 0 0 2mm; font-size: 14pt; }
    .sub { margin: 0 0 3mm; font-size: {{ $fs }}pt; }
    table { width: 100%; border-collapse: collapse; table-layout: auto; }
    th, td { border: 1px solid #444; padding: 1mm 1.5mm; vertical-align: top; }
    th { background: #e6e6e6; }
    td.num, th.num { text-align: right; white-space: nowrap; }
    td.d { white-space: nowrap; }
    th:nth-child(2) { width: 30%; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    tfoot td { font-weight: bold; background: #e6e6e6; }
    .bar { background: #f4f4f4; border-bottom: 1px solid #ccc; padding: 8px 12px; margin-bottom: 8px; font-size: 13px; }
    .bar button { padding: 4px 12px; }
    @media print { .bar { display: none; } .page { padding: 0 12mm; } }
    @media screen { .page { padding: 0 12px 12px; } }
</style>
@include('Admin.partials.print_css')
</head>
<body>
<div class="bar">
    <a href="{{ route('report.monthly', ['month' => $month]) }}" style="margin-right:10px">&larr; Back to Monthly Report</a>
        <button onclick="window.print()">Print / Save as PDF</button>
    In the print window, choose the <b>Paper size</b> and <b>Layout</b> (Portrait or Landscape) under "More settings". Choose "Save as PDF" as the destination to make a PDF.
</div>
<table class="pgt">
<thead class="pgh"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></thead>
<tbody class="pgb"><tr class="pgr"><td class="pgc">
<div class="page">
@include('Admin.partials.letterhead')
<h2>OSAC Sales - {{ \Carbon\Carbon::parse($report['start'])->format('F Y') }}</h2>
<p class="sub">Beginning cash: {{ $report['beginning_cash'] === null ? 'not set' : number_format($report['beginning_cash'], 2) }}
    | Credit balance brought forward: {{ number_format($report['beginning_credit'], 2) }}</p>
<table>
    <thead>
        <tr>
            <th>Date</th><th>Particulars</th><th class="num">Cash Sales</th><th class="num">Credit Sales</th><th class="num">Total Sales</th>
            <th class="num">Credit Balance</th><th class="num">Credit Collections</th><th class="num">Cash Borrowed</th>
            <th class="num">Payments/ Expenses</th><th class="num">Running Balance Cash Only</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['rows'] as $x)
            <tr>
                <td class="d">{{ \Carbon\Carbon::parse($x['date'])->format('m/d/Y') }}</td>
                <td>{{ $x['text'] }}</td>
                <td class="num">{{ $z($x['cash_sales']) }}</td><td class="num">{{ $z($x['credit_sales']) }}</td><td class="num">{{ $z($x['total_sales']) }}</td>
                <td class="num">{{ $n($x['credit_balance']) }}</td><td class="num">{{ $z($x['collections']) }}</td>
                <td class="num">{{ $z($x['borrowed']) }}</td><td class="num">{{ $z($x['payments']) }}</td><td class="num">{{ $n($x['running']) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td></td><td>TOTAL</td>
            <td class="num">{{ $n($t['cash_sales']) }}</td><td class="num">{{ $n($t['credit_sales']) }}</td><td class="num">{{ $n($t['total_sales']) }}</td>
            <td class="num">{{ $n($t['credit_balance']) }}</td><td class="num">{{ $n($t['collections']) }}</td>
            <td class="num">{{ $n($t['borrowed']) }}</td><td class="num">{{ $n($t['payments']) }}</td><td class="num">{{ $n($t['running']) }}</td>
        </tr>
    </tfoot>
</table>
</div>
</td></tr></tbody>
<tfoot class="pgf"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></tfoot>
</table>
</body>
</html>
