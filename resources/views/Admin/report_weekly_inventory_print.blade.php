<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>OSAC Weekly Inventory {{ $month }}</title>
@php $q = function ($v) { return rtrim(rtrim(number_format((float) $v, 2), '0'), '.') ?: '0'; }; @endphp
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; margin: 0; color: #000; }
    h2 { margin: 0 0 1mm; font-size: 13pt; text-align: center; }
    .sub { margin: 0 0 3mm; text-align: center; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; table-layout: auto; }
    th, td { border: 1px solid #444; padding: 1mm 1.5mm; vertical-align: top; }
    th { background: #e6e6e6; text-align: center; }
    td.num { text-align: right; white-space: nowrap; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    .bar { background: #f4f4f4; border-bottom: 1px solid #ccc; padding: 8px 12px; margin-bottom: 8px; font-size: 13px; }
    .bar button { padding: 4px 12px; }
    @media print { .bar { display: none; } .page { padding: 0 10mm; } }
    @media screen { .page { padding: 0 12px 12px; } }
</style>
@include('Admin.partials.print_css')
</head>
<body>
<div class="bar">
    <a href="{{ route('report.weekly', ['month' => $month]) }}" style="margin-right:10px">&larr; Back to Weekly Inventory</a>
    <button onclick="window.print()">Print / Save as PDF</button>
    This report is wide: choose <b>Landscape</b> and your <b>Paper size</b> under "More settings". Choose "Save as PDF" as the destination to make a PDF.
</div>
<table class="pgt">
<thead class="pgh"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></thead>
<tbody class="pgb"><tr class="pgr"><td class="pgc">
<div class="page">
@include('Admin.partials.letterhead')
<h2>ONE STOP AGRIBUSINESS CENTER (OSAC)</h2>
<p class="sub">INVENTORY REPORT - {{ strtoupper(\Carbon\Carbon::parse($report['start'])->format('F Y')) }}</p>
<table>
    <thead>
        <tr>
            <th rowspan="2">Enterprise Name</th><th rowspan="2">Product</th><th rowspan="2">Unit</th>
            @foreach ($report['weeks'] as $w)<th colspan="2">{{ $w['label'] }}<br>{{ $w['range'] }}</th>@endforeach
            <th colspan="3">Month</th>
        </tr>
        <tr>
            @foreach ($report['weeks'] as $w)<th>Beginning</th><th>Ending</th>@endforeach
            <th>Received</th><th>Sold</th><th>Pull out</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['rows'] as $x)
            <tr>
                <td>{{ $x['enterprise'] }}</td><td>{{ $x['product'] }}</td><td>{{ $x['unit'] }}</td>
                @foreach ($x['weeks'] as $c)<td class="num">{{ $q($c['beginning']) }}</td><td class="num">{{ $q($c['ending']) }}</td>@endforeach
                <td class="num">{{ $q($x['received']) }}</td><td class="num">{{ $q($x['sold']) }}</td><td class="num">{{ $q($x['pulled']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</div>
</td></tr></tbody>
<tfoot class="pgf"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></tfoot>
</table>
</body>
</html>
