@extends('layouts.admin_master')
@section('content')
@php
    $money = function ($v) { return number_format((float) $v, 2); };
    $attention = $oldCredit->count() || $negativeStock->count() || $lowCount > 0;
@endphp
<style>
    .dx-head { display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; margin-bottom:18px; }
    .dx-head h2 { margin:0; font-weight:700; font-size:1.6rem; color:var(--text); }
    .dx-head small { color:var(--muted); }
    .dx-tile { background:#fff; border-radius:16px; padding:20px 22px; height:100%; box-shadow:0 1px 3px rgba(20,60,30,.06); display:block; color:var(--text); }
    a.dx-tile:hover { text-decoration:none; color:var(--text); box-shadow:0 3px 10px rgba(20,60,30,.12); }
    .dx-lbl { font-size:.75rem; letter-spacing:.5px; text-transform:uppercase; color:var(--muted); font-weight:600; }
    .dx-val { font-size:1.6rem; white-space:nowrap; font-weight:700; line-height:1.2; margin-top:4px; }
    .dx-val.bad { color:#b3261e; }
    .dx-sub { font-size:.8rem; color:var(--muted); }
    .dx-card { background:#fff; border-radius:16px; box-shadow:0 1px 3px rgba(20,60,30,.06); }
    .dx-card-h { padding:16px 22px; border-bottom:2px solid var(--gold); font-weight:700; font-size:1.05rem; }
    .dx-card-b { padding:8px 22px 16px; }
    .dx-row { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--line); }
    .dx-row:last-child { border-bottom:0; }
    .dx-dot { width:10px; height:10px; border-radius:50%; flex:none; margin-right:12px; }
    .dx-table { width:100%; font-size:.88rem; margin-top:6px; }
    .dx-table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); border-bottom:1px solid var(--line); padding:8px 6px; }
    .dx-table td { border-bottom:1px solid var(--line); padding:9px 6px; }
    .dx-pill { display:inline-block; padding:2px 10px; border-radius:20px; font-size:.75rem; font-weight:600; }
    .dx-pill.low { background:var(--gold-soft); color:#765600; }
    .dx-pill.out { background:#fde8e6; color:#b3261e; }
</style>

<div class="dx container-fluid pt-3">
    <div class="dx-head">
        <div>
            <h2>Dashboard</h2>
            <small>One Stop Agribusiness Center &middot; {{ \Carbon\Carbon::parse($today)->format('F d, Y') }}</small>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-lg-3 col-6 mb-3">
            <a class="dx-tile" href="{{ route('sale.index') }}">
                <div class="dx-lbl">Sales today</div><div class="dx-val">Php {{ $money($salesToday) }}</div><div class="dx-sub">View Sales List &rsaquo;</div></a>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <a class="dx-tile" href="{{ route('report.daily') }}">
                <div class="dx-lbl">Cash collected today</div><div class="dx-val">Php {{ $money($cashToday) }}</div><div class="dx-sub">Daily Cash Report &rsaquo;</div></a>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <a class="dx-tile" href="{{ route('credit.unpaid') }}">
                <div class="dx-lbl">Unpaid credit ({{ $unpaidCount }})</div><div class="dx-val">Php {{ $money($unpaidCredit) }}</div><div class="dx-sub">View Unpaid Credit &rsaquo;</div></a>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <a class="dx-tile" href="{{ route('all.product', ['stock' => 'low']) }}">
                <div class="dx-lbl">Items to restock</div><div class="dx-val {{ $lowCount > 0 ? 'bad' : '' }}">{{ $lowCount }}</div><div class="dx-sub">View list &rsaquo;</div></a>
        </div>
    </div>

    <div class="dx-card mb-4">
        <div class="dx-card-h">Needs attention</div>
        <div class="dx-card-b">
            @if ($oldCredit->count())
                <div class="dx-row">
                    <div class="d-flex align-items-center"><span class="dx-dot" style="background:#c0392b"></span>
                        <span><b>{{ $oldCredit->count() }} credit {{ $oldCredit->count() == 1 ? 'sale is' : 'sales are' }} older than 30 days</b>
                        <span class="text-muted">&middot; Php {{ $money($oldCreditTotal) }} unpaid</span></span></div>
                    <a href="{{ route('credit.unpaid') }}" class="btn btn-sm btn-view"><i class="fas fa-eye mr-1" aria-hidden="true"></i>View</a>
                </div>
            @endif
            @if ($negativeStock->count())
                <div class="dx-row">
                    <div class="d-flex align-items-center"><span class="dx-dot" style="background:#d9a441"></span>
                        <span><b>{{ $negativeStock->count() }} {{ $negativeStock->count() == 1 ? 'item has' : 'items have' }} negative stock</b>
                        <span class="text-muted">&middot; {{ $negativeStock->take(3)->pluck('name')->implode(', ') }}{{ $negativeStock->count() > 3 ? ', ...' : '' }}</span></span></div>
                    <a href="{{ route('all.product', ['stock' => 'negative']) }}" class="btn btn-sm btn-view"><i class="fas fa-eye mr-1" aria-hidden="true"></i>View</a>
                </div>
            @endif
            @if (! $oldCredit->count() && ! $negativeStock->count())
                <div class="dx-row text-muted">Nothing urgent. No old credit and no negative stock.</div>
            @endif

            @if ($lowCount > 0)
                <div class="table-responsive mt-2">
                    <table class="dx-table">
                        <thead><tr><th>Item</th><th class="text-right">Current Stock</th><th class="text-right">Reorder Level</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($lowStock->take(5) as $p)
                                <tr>
                                    <td>{{ $p->name }}</td>
                                    <td class="text-right">{{ round((float) $p->stock, 2) }} {{ $p->unit }}</td>
                                    <td class="text-right">{{ round((float) $p->reorder_level, 2) }}</td>
                                    <td>
                                        @if ($p->stock < 0)<span class="dx-pill out">Negative</span>
                                        @elseif ($p->stock == 0)<span class="dx-pill out">Out of stock</span>
                                        @else<span class="dx-pill low">Low stock</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($lowCount > 5)
                    <div class="mt-2"><a href="{{ route('all.product', ['stock' => 'low']) }}" class="small">See all {{ $lowCount }} items &rsaquo;</a></div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
