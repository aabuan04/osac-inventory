@extends('layouts.admin_master')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
    $lastDate = old('date', session('last_cash_date', date('Y-m-d')));
@endphp
<div class="mb-3"><a href="{{ route('supplier.index') }}" class="btn btn-secondary">Back</a></div>
@include('Admin.partials.messages')
<div class="card mb-4">
    <div class="card-header">Supplier: {{ $supplier->name }}</div>
    <div class="card-body">
        <div class="alert alert-warning">
            Payable: Php {{ number_format($payable, 2) }} &middot; Paid: Php {{ number_format($paid, 2) }} &middot; <b>Balance: Php {{ number_format($balance, 2) }}</b>
            @if ($balance < 0) <div class="small">A negative balance means more was paid than is now owed (for example after a receiving or sale was voided).</div> @endif
        </div>
        @if ($balance > 0)
            <form method="POST" action="{{ route('supplier.pay', $supplier->id) }}">
                @csrf
                <div class="form-row">
                    <div class="form-group col-md-2"><label>Date</label><input type="date" name="date" class="form-control" value="{{ $lastDate }}" required></div>
                    <div class="form-group col-md-2"><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
                    <div class="form-group col-md-2"><label>Method</label>
                    <select name="method" class="form-control" required>
                        @foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'] as $v => $l)
                            <option value="{{ $v }}" {{ old('method') == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                    </div>
                    <div class="form-group col-md-3"><label>Reference No.</label><input type="text" name="reference_no" class="form-control" maxlength="100" value="{{ old('reference_no') }}"></div>
                    <div class="form-group col-md-3"><label>Notes</label><input type="text" name="notes" class="form-control" maxlength="200" value="{{ old('notes') }}"></div>
                </div>
                <button type="submit" class="btn btn-success">Save Payment</button>
            </form>
        @endif
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Deliveries</div>
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>Date</th><th>Receiving</th><th>Terms</th><th>Product</th><th class="text-right">Received</th><th class="text-right">Sold</th><th class="text-right">Unit price</th><th class="text-right">Payable</th></tr></thead>
            <tbody>
                @forelse ($lines as $l)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($l['item']->receiving->received_date)->format('M d, Y') }}</td>
                        <td><a href="{{ route('receiving.show', $l['item']->receiving_id) }}">#{{ $l['item']->receiving_id }}</a></td>
                        <td>{{ $l['item']->receiving->terms == 'cod' ? 'COD' : 'Consignment' }}</td>
                        <td>{{ $l['item']->product->name }}</td>
                        <td class="text-right">{{ $l['item']->quantity + 0 }}</td>
                        <td class="text-right">{{ $l['sold'] }}</td>
                        <td class="text-right">{{ number_format($l['item']->unit_price, 2) }}</td>
                        <td class="text-right">{{ number_format($l['payable'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">No deliveries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>

<div class="card mb-4">
    <div class="card-header">Payments</div>
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>Date</th><th class="text-right">Amount</th><th>Method</th><th>Reference No.</th><th>Notes</th><th>By</th><th>Action</th></tr></thead>
            <tbody>
                @forelse ($payments as $m)
                    <tr @if ($m->voided_at) class="text-muted" @endif>
                        <td>{{ \Carbon\Carbon::parse($m->date)->format('M d, Y') }}</td>
                        <td class="text-right">@if ($m->voided_at)<del>{{ number_format($m->amount, 2) }}</del>@else{{ number_format($m->amount, 2) }}@endif</td>
                        <td>{{ $modes[$m->method] ?? $m->method }}</td>
                        <td>{{ $m->reference_no }}</td>
                        <td>{{ $m->notes }}</td>
                        <td>{{ optional($m->user)->name ?: '-' }}</td>
                        <td>
                            @if ($m->voided_at)
                                Voided: {{ $m->void_reason }}
                            @else
                                <form method="POST" action="{{ route('supplier.payment.void', $m->id) }}"
                                      data-action-type="reason" data-action-title="Void supplier payment"
                                      data-action-message="Please provide a reason for voiding this supplier payment."
                                      data-action-field="void_reason" data-action-maxlength="200" data-action-confirm="Void payment">
                                    @csrf
                                    <input type="hidden" name="void_reason">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Void</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">No payments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
