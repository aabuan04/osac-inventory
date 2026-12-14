<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Supplier Statement - {{ $report['supplier']->name }}</title>
@php $q = function ($v) { return rtrim(rtrim(number_format((float) $v, 2), '0'), '.') ?: '0'; }; @endphp
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; margin: 0; color: #000; }
    h2 { margin: 0; font-size: 12pt; text-align: center; }
    h3 { margin: 0 0 3mm; font-size: 11pt; text-align: center; }
    .info { margin: 0 0 3mm; line-height: 1.6; }
    table { width: 100%; border-collapse: collapse; table-layout: auto; }
    th, td { border: 1px solid #444; padding: 1.2mm 1.5mm; vertical-align: top; }
    th { background: #e6e6e6; }
    td.num { text-align: right; white-space: nowrap; }
    td.d { white-space: nowrap; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    tfoot td { font-weight: bold; background: #e6e6e6; }
    .sign { margin-top: 12mm; display: flex; justify-content: space-between; }
    .sign div { width: 45%; border-top: 1px solid #000; padding-top: 1mm; }
    .bar { background: #f4f4f4; border-bottom: 1px solid #ccc; padding: 8px 12px; margin-bottom: 8px; font-size: 13px; }
    .bar button { padding: 4px 12px; }
    @media print { .bar { display: none; } .page { padding: 0 12mm; } }
    @media screen { .page { padding: 0 12px 12px; } }
</style>
@include('Admin.partials.print_css')
</head>
<body>
<div class="bar">
    <a href="{{ route('report.statement', ['supplier_id' => $report['supplier']->id]) }}" style="margin-right:10px">&larr; Back to Supplier Statement</a>
    <button onclick="window.print()">Print / Save as PDF</button>
    In the print window, choose the <b>Paper size</b> and <b>Layout</b> under "More settings". Choose "Save as PDF" as the destination to make a PDF.
</div>
<table class="pgt">
<thead class="pgh"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></thead>
<tbody class="pgb"><tr class="pgr"><td class="pgc">
<div class="page">
@include('Admin.partials.letterhead')
<h2>ONE STOP AGRIBUSINESS CENTER (OSAC)</h2>
<h3>SUPPLIER STATEMENT</h3>
<div class="info">
    <b>Supplier name:</b> {{ $report['supplier']->name }}<br>
    <b>Address:</b> {{ $report['supplier']->address }}<br>
    <b>Date:</b> {{ \Carbon\Carbon::parse($report['date'])->format('m/d/Y') }}
</div>
<table>
    <thead>
        <tr>
            <th>Products / Description</th><th>Unit of measurement</th><th>Quantity (beginning inventory)</th>
            <th>Unit price</th><th>Sales (PHP)</th><th>Sales (unit)</th><th>Ending quantity</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['rows'] as $x)
            <tr>
                <td>{{ $x['product'] }}</td>
                <td>{{ $x['unit'] }}</td>
                <td class="num">{{ $q($x['quantity']) }}</td>
                <td class="num">{{ number_format($x['price'], 2) }}</td>
                <td class="num">{{ number_format($x['sales'], 2) }}</td>
                <td class="num">{{ $q($x['sold']) }}</td>
                <td class="num">{{ $q($x['ending']) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><td colspan="4" style="text-align:right">TOTAL</td><td class="num">{{ number_format($report['total_sales'], 2) }}</td><td colspan="2"></td></tr>
    </tfoot>
</table>
<div class="sign"><div>Inventoried by:</div><div>Verified by:</div></div>
</div>
</td></tr></tbody>
<tfoot class="pgf"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></tfoot>
</table>
</body>
</html>
