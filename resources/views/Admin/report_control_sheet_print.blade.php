<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Inventory Control Sheet - {{ $report['supplier']->name }}</title>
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
    <a href="{{ route('report.control', ['supplier_id' => $report['supplier']->id]) }}" style="margin-right:10px">&larr; Back to Inventory Control Sheet</a>
    <button onclick="window.print()">Print / Save as PDF</button>
    In the print window, choose the <b>Paper size</b> and <b>Layout</b> under "More settings". Choose "Save as PDF" as the destination to make a PDF.
</div>
<table class="pgt">
<thead class="pgh"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></thead>
<tbody class="pgb"><tr class="pgr"><td class="pgc">
<div class="page">
@include('Admin.partials.letterhead')
<h2>ONE STOP AGRIBUSINESS CENTER (OSAC)</h2>
<h3>INVENTORY CONTROL SHEET</h3>
<div class="info">
    <b>Name of Enterprise:</b> {{ $report['supplier']->name }}<br>
    <b>Address:</b> {{ $report['supplier']->address }}<br>
    <b>Contact Number:</b> {{ $report['supplier']->contact_no }}
</div>
<p>Blank sales and balance cells mean not tracked per delivery. Historical amounts are retained.</p>
<table>
    <thead>
        <tr>
            <th>Date</th><th>Commodity</th><th>Quantity delivered (unit)</th><th>Unit price</th>
            <th>Sales (unit)</th><th>Sales (peso)</th><th>Quantity left (unit)</th><th>Date processed</th><th>Expiry date</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['rows'] as $x)
            <tr>
                <td class="d">{{ \Carbon\Carbon::parse($x['date'])->format('m/d/Y') }}</td>
                <td>{{ $x['commodity'] }}@if ($x['history']) <small>(history)</small>@elseif ($x['opening']) <small>(opening stock)</small>@endif</td>
                <td class="num">{{ $q($x['delivered']) }} {{ $x['unit'] }}</td>
                <td class="num">{{ $x['price'] === null ? '' : number_format($x['price'], 2) }}</td>
                <td class="num">{{ $x['sold'] === null ? '' : $q($x['sold']) }}</td>
                <td class="num">{{ $x['sales'] === null ? '' : number_format($x['sales'], 2) }}</td>
                <td class="num">{{ $x['left'] === null ? '' : $q($x['left']) }}</td>
                <td class="d">{{ \Carbon\Carbon::parse($report['processed'])->format('m/d/Y') }}</td>
                <td></td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><td colspan="5" style="text-align:right">Recorded historical sales only</td><td class="num">{{ number_format($report['total_sales'], 2) }}</td><td colspan="3"></td></tr>
    </tfoot>
</table>
<div class="sign"><div>Inventoried by:</div><div>Verified by:</div></div>
</div>
</td></tr></tbody>
<tfoot class="pgf"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></tfoot>
</table>
</body>
</html>
