@extends('layouts.admin_master')
@section('content')
@php
    $dens = \App\Models\CashCount::DENOMINATIONS;
    $label = function ($d) { return ((float) $d >= 20 ? 'P' . number_format((float) $d) : 'P' . rtrim(rtrim(number_format((float) $d, 2), '0'), '.')) . ((float) $d >= 20 ? ' bill' : ' coin'); };
@endphp
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-coins mr-1"></i> Cash Count</div>
    <div class="card-body">
        <p class="text-muted small">Count the cash in the drawer by bills and coins. The system compares it with the cash it expects for that day. A cash count is only a record: it does not change the cash balance.</p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('cashcount.index') }}" class="form-inline mb-3">
            <label class="mr-2">Date</label>
            <input type="date" name="date" class="form-control mr-2" value="{{ $date }}" max="{{ date('Y-m-d') }}">
            <button class="btn btn-outline-secondary">Show</button>
        </form>

        <p class="mb-3">
            Cash expected by the system on {{ \Carbon\Carbon::parse($date)->format('M d, Y') }}:
            @if ($system === null)
                <b>not available</b> <span class="text-muted small">(opening cash is not set for this date)</span>
            @else
                <b>{{ number_format($system, 2) }}</b>
            @endif
        </p>

        <form method="POST" action="{{ route('cashcount.store') }}" id="ccForm">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" style="max-width:520px">
                    <thead class="thead-light"><tr><th>Denomination</th><th style="width:130px">How many</th><th class="text-right">Amount</th></tr></thead>
                    <tbody>
                        @foreach ($dens as $d)
                            <tr>
                                <td>{{ $label($d) }}</td>
                                <td><input type="number" min="0" step="1" name="qty[{{ str_replace('.', '_', $d) }}]" data-d="{{ $d }}" class="form-control form-control-sm cc-qty" value="{{ old('qty.' . str_replace('.', '_', $d)) }}"></td>
                                <td class="text-right cc-amt">0.00</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="font-weight-bold"><td colspan="2" class="text-right">Total counted</td><td class="text-right" id="ccTotal">0.00</td></tr>
                        <tr><td colspan="2" class="text-right">Difference (counted - system)</td><td class="text-right" id="ccDiff">{{ $system === null ? '-' : '0.00' }}</td></tr>
                    </tfoot>
                </table>
            </div>
            <div class="form-group" style="max-width:520px">
                <label>Remarks (optional)</label>
                <input type="text" name="remarks" class="form-control" maxlength="200" value="{{ old('remarks') }}">
            </div>
            <button type="submit" class="btn btn-success">Save Cash Count</button>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Recent Cash Counts</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Date</th><th class="text-right">Counted</th><th class="text-right">System</th><th class="text-right">Difference</th><th>Remarks</th><th>By</th><th></th></tr></thead>
                <tbody>
                    @forelse ($counts as $c)
                        <tr @if ($c->voided_at) class="text-muted" @endif>
                            <td>{{ \Carbon\Carbon::parse($c->date)->format('M d, Y') }}</td>
                            <td class="text-right">{{ number_format($c->total, 2) }}</td>
                            <td class="text-right">{{ $c->system_cash === null ? '-' : number_format($c->system_cash, 2) }}</td>
                            <td class="text-right">
                                @if ($c->difference === null) -
                                @elseif ((float) $c->difference == 0) <span class="text-success">Balanced</span>
                                @else <span class="{{ $c->difference < 0 ? 'text-danger' : 'text-warning' }}">{{ $c->difference > 0 ? '+' : '' }}{{ number_format($c->difference, 2) }} {{ $c->difference < 0 ? '(short)' : '(over)' }}</span>
                                @endif
                            </td>
                            <td>{{ $c->remarks }}</td>
                            <td>{{ optional($c->user)->name ?: '-' }}</td>
                            <td>
                                @if ($c->voided_at)
                                    Voided: {{ $c->void_reason }}
                                @else
                                    <form method="POST" action="{{ route('cashcount.void', $c->id) }}"
                                          data-action-type="reason" data-action-title="Void cash count"
                                          data-action-message="Please provide a reason for voiding this cash count."
                                          data-action-field="void_reason" data-action-maxlength="200" data-action-confirm="Void cash count">
                                        @csrf
                                        <input type="hidden" name="void_reason">
                                        <button class="btn btn-sm btn-outline-danger">Void</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">No cash counts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    var system = {{ $system === null ? 'null' : (float) $system }};
    var inputs = document.querySelectorAll('.cc-qty');
    function fmt(n) { return n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
    function calc() {
        var total = 0;
        inputs.forEach(function (i) {
            var amt = (parseInt(i.value, 10) || 0) * parseFloat(i.getAttribute('data-d'));
            i.closest('tr').querySelector('.cc-amt').textContent = fmt(amt);
            total += amt;
        });
        document.getElementById('ccTotal').textContent = fmt(total);
        if (system !== null) {
            var d = Math.round((total - system) * 100) / 100;
            document.getElementById('ccDiff').textContent = (d > 0 ? '+' : '') + fmt(d);
        }
    }
    inputs.forEach(function (i) { i.addEventListener('input', calc); });
    calc();
})();
</script>
@endsection
