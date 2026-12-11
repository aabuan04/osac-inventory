<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>OSAC Sales Analysis</title>
@php
    $n = function ($v) { return $v === null ? '-' : number_format((float) $v, 2); };
    $groups = ['product' => 'By Product', 'category' => 'By Category', 'supplier' => 'By Supplier'];
@endphp
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; margin: 0; color: #000; }
    @media print { .page { padding: 0 12mm; } }
    h2 { margin: 0 0 2mm; font-size: 14pt; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #444; padding: 1mm 1.5mm; vertical-align: top; }
    th { background: #e6e6e6; }
    td.num, th.num { text-align: right; white-space: nowrap; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    tfoot td { font-weight: bold; background: #e6e6e6; }
    .note { margin-top: 3mm; font-size: 8pt; }
    .bar { background: #f4f4f4; border-bottom: 1px solid #ccc; padding: 8px 12px; margin-bottom: 8px; font-size: 13px; }
    .bar button { padding: 4px 12px; }
    @media print { .bar { display: none; } }
    @media screen { .page { padding: 0 12px 12px; } }
</style>
@include('Admin.partials.print_css')
</head>
<body>
<div class="bar">
    <a href="{{ route('report.sales', ['from' => $from, 'to' => $to, 'group' => $group]) }}" style="margin-right:10px">&larr; Back to Sales Analysis</a>
    <button onclick="window.print()">Print / Save as PDF</button>
    In the print window, choose the <b>Paper size</b> and <b>Layout</b> (Portrait or Landscape) under "More settings".
</div>
<table class="pgt">
<thead class="pgh"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></thead>
<tbody class="pgb"><tr class="pgr"><td class="pgc">
<div class="page">
@include('Admin.partials.letterhead')
<h2>OSAC Sales {{ $groups[$group] }}</h2>
<p style="margin:0 0 3mm">{{ \Carbon\Carbon::parse($from)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}</p>
<table>
    <thead>
        @if ($group === 'product')
            <tr><th>Product</th><th>Category</th><th>Supplier</th><th class="num">Qty sold</th><th class="num">Sales</th><th class="num">Cost</th><th class="num">Margin</th><th class="num">Margin %</th><th class="num">Stock</th><th>Last sale</th><th>Movement</th></tr>
        @else
            <tr><th>{{ ucfirst($group) }}</th><th class="num">Products</th><th class="num">Sales</th><th class="num">Cost</th><th class="num">Margin</th><th class="num">Margin %</th></tr>
        @endif
    </thead>
    <tbody>
        @foreach ($rows as $r)
            @if ($group === 'product')
                <tr>
                    <td>{{ $r['name'] }}</td><td>{{ $r['category'] }}</td><td>{{ $r['supplier'] }}</td>
                    <td class="num">{{ $r['qty'] + 0 }} {{ $r['unit'] }}</td>
                    <td class="num">{{ $n($r['amount']) }}</td><td class="num">{{ $n($r['cost']) }}</td><td class="num">{{ $n($r['margin']) }}</td>
                    <td class="num">{{ $r['margin_pct'] === null ? '-' : $r['margin_pct'] . '%' }}</td>
                    <td class="num">{{ $r['stock'] + 0 }}</td>
                    <td>{{ $r['last_sale'] ? \Carbon\Carbon::parse($r['last_sale'])->format('m/d/Y') : '-' }}</td>
                    <td>{{ $r['movement'] }}</td>
                </tr>
            @else
                <tr>
                    <td>{{ $r['name'] }}</td><td class="num">{{ $r['products'] }}</td>
                    <td class="num">{{ $n($r['amount']) }}</td><td class="num">{{ $n($r['cost']) }}</td><td class="num">{{ $n($r['margin']) }}</td>
                    <td class="num">{{ $r['margin_pct'] === null ? '-' : $r['margin_pct'] . '%' }}</td>
                </tr>
            @endif
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="{{ $group === 'product' ? 4 : 2 }}">TOTAL</td>
            <td class="num">{{ $n($total['amount']) }}</td><td class="num">{{ $n($total['cost']) }}</td><td class="num">{{ $n($total['margin']) }}</td>
            <td class="num">{{ $total['margin_pct'] === null ? '-' : $total['margin_pct'] . '%' }}</td>
            @if ($group === 'product')<td colspan="3"></td>@endif
        </tr>
    </tfoot>
</table>
</div>
</td></tr></tbody>
<tfoot class="pgf"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></tfoot>
</table>
</body>
</html>
