@extends('layouts.admin_master')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'credit' => 'Credit', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
@endphp
<style>
    @media print {
        .sb-topnav, #layoutSidenav_nav, footer, .no-print { display: none !important; }
        #layoutSidenav_content { padding-left: 0 !important; margin-left: 0 !important; }
        .card { border: none !important; }
    }
</style>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-calculator mr-1"></i> Daily Cash Report
    </div>
    <div class="card-body">

        <form method="GET" action="{{ route('report.daily') }}" class="form-inline mb-4 no-print">
            <label class="mr-2">Date</label>
            <input type="date" name="date" class="form-control mr-2" value="{{ $date }}">
            <button type="submit" class="btn btn-primary mr-2">Show</button>
            <button type="button" class="btn btn-success" onclick="window.print()">Print</button>
        </form>

        <h5 class="mb-3">{{ \Carbon\Carbon::parse($date)->format('F d, Y') }}</h5>

        @include('Admin.partials.messages')

        @if (!$opening)
            <div class="alert alert-warning no-print">No opening cash yet. The admin must enter it below so the running balance can be computed.</div>
        @elseif ($beginning === null)
            <div class="alert alert-warning">This date is before the opening cash date ({{ \Carbon\Carbon::parse($opening->date)->format('M d, Y') }}), so there is no running balance.</div>
        @endif

        <div class="table-responsive">
            <table class="table table-bordered table-sm" style="max-width:700px">
                <tbody>
                    <tr class="table-secondary"><th>Beginning cash balance</th><th class="text-right">{{ $beginning === null ? '-' : number_format($beginning, 2) }}</th></tr>
                    <tr><td>Add: Cash sales</td><td class="text-right">{{ number_format($flows['cash_sales'], 2) }}</td></tr>
                    <tr><td>Add: Credit collections (cash)</td><td class="text-right">{{ number_format($flows['collections'], 2) }}</td></tr>
                    <tr><td>Add: Cash advance repayments (cash)</td><td class="text-right">{{ number_format($flows['repayments'], 2) }}</td></tr>
                    <tr><td>Less: Cash advances (cash borrowed)</td><td class="text-right">({{ number_format($flows['advances'], 2) }})</td></tr>
                    <tr><td>Less: Expenses (cash)</td><td class="text-right">({{ number_format($flows['expenses'], 2) }})</td></tr>
                    <tr><td>Less: Historical supplier payments (cash)</td><td class="text-right">({{ number_format($flows['supplier_payments'], 2) }})</td></tr>
                    <tr class="table-success"><th>Ending cash balance (expected cash on hand)</th><th class="text-right">{{ $ending === null ? '-' : number_format($ending, 2) }}</th></tr>
                </tbody>
            </table>
            <table class="table table-bordered table-sm" style="max-width:700px">
                <tbody>
                    <tr><td>GCash received (sales + credit payments)</td><td class="text-right">{{ number_format($gcashSales + $creditGcash, 2) }}</td></tr>
                    <tr><td>Bank Transfer received (sales + credit payments)</td><td class="text-right">{{ number_format($bankSales + $creditBank, 2) }}</td></tr>
                    <tr><td>Credit sales made on this date</td><td class="text-right">{{ number_format($creditSold, 2) }}</td></tr>
                    <tr><td>Total outstanding credit (all dates)</td><td class="text-right">{{ number_format($unpaidCredit, 2) }}</td></tr>
                </tbody>
            </table>
        </div>

        @if ($ending !== null)
            <div class="no-print mb-4">
                <form method="GET" action="{{ route('report.daily') }}" class="form-inline">
                    <input type="hidden" name="date" value="{{ $date }}">
                    <label class="mr-2">Actual cash counted</label>
                    <input type="number" step="0.01" min="0" name="counted" class="form-control mr-2" value="{{ $counted !== null ? $counted : '' }}">
                    <button type="submit" class="btn btn-outline-primary">Compare</button>
                </form>
                @if ($difference !== null)
                    <div class="mt-2">
                        @if (abs($difference) < 0.005)
                            <span class="badge badge-success p-2">Balanced. The cash matches.</span>
                        @elseif ($difference > 0)
                            <span class="badge badge-warning p-2">Over by Php {{ number_format($difference, 2) }}</span>
                        @else
                            <span class="badge badge-danger p-2">Short by Php {{ number_format(abs($difference), 2) }}</span>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        @if (auth()->user()->is_admin)
            <details class="no-print mb-4" {{ $opening ? '' : 'open' }}>
                <summary>Opening cash (admin){{ $opening ? ': Php ' . number_format($opening->amount, 2) . ' as of ' . \Carbon\Carbon::parse($opening->date)->format('M d, Y') : '' }}</summary>
                <form method="POST" action="{{ route('cash.opening') }}" class="form-inline mt-2">
                    @csrf
                    <label class="mr-2">Start date</label>
                    <input type="date" name="date" class="form-control mr-2 mb-1" value="{{ $opening ? substr($opening->date, 0, 10) : $date }}" required>
                    <label class="mr-2">Cash on hand at the start of that day</label>
                    <input type="number" step="0.01" min="0" name="amount" class="form-control mr-2 mb-1" value="{{ $opening ? $opening->amount : '' }}" required>
                    @if ($opening)
                        <input type="text" name="reason" class="form-control mr-2 mb-1" placeholder="Reason for change" maxlength="200" required>
                    @endif
                    <button type="submit" class="btn btn-success mb-1">Save</button>
                </form>
            </details>
        @endif

        @php
            $cashLists = [
                'Expenses' => $expenses->map(function ($e) { return [$e->category . ': ' . $e->description, $e->method, $e->amount]; }),
                'Historical Supplier Payments' => $supplierPayments->map(function ($s) { return [$s->supplier->name, $s->method, $s->amount]; }),
                'Cash Advances' => $advances->map(function ($a) { return [$a->name . ($a->purpose ? ': ' . $a->purpose : ''), 'cash', $a->amount]; }),
                'Cash Advance Repayments' => $repayments->map(function ($r) { return [$r->advance->name, $r->method, $r->amount]; }),
            ];
        @endphp
        @foreach ($cashLists as $title => $list)
            @if ($list->count())
                <h6>{{ $title }}</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm" style="max-width:700px">
                        <thead><tr><th>Details</th><th>Method</th><th class="text-right">Amount (Php)</th></tr></thead>
                        <tbody>
                            @foreach ($list as $row)
                                <tr><td>{{ $row[0] }}</td><td>{{ $modes[$row[1]] ?? $row[1] }}</td><td class="text-right">{{ number_format($row[2], 2) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endforeach

        <h6>Sales for the Day</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Buyer</th>
                        <th>Office/Division</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th class="text-right">Total (Php)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $t)
                        <tr>
                            <td><a href="{{ route('sale.show', $t->id) }}">{{ $t->id }}</a></td>
                            <td>{{ optional($t->buyer)->name }}</td>
                            <td>{{ optional($t->buyer)->office_division }}</td>
                            <td>{{ $modes[$t->payment_mode] ?? $t->payment_mode }}</td>
                            <td>{{ ucfirst($t->status) }}</td>
                            <td class="text-right">{{ number_format($t->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No sales on this date.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h6>Credit Collections for the Day</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        <th>Sale #</th>
                        <th>Buyer</th>
                        <th>Method</th>
                        <th>Reference No.</th>
                        <th class="text-right">Amount (Php)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($collections as $c)
                        <tr>
                            <td><a href="{{ route('sale.show', $c->sale_id) }}">{{ $c->sale_id }}</a></td>
                            <td>{{ optional($c->sale->buyer)->name }}</td>
                            <td>{{ $modes[$c->method] ?? $c->method }}</td>
                            <td>{{ $c->reference_no }}</td>
                            <td class="text-right">{{ number_format($c->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No collections on this date.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
