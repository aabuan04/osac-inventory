@extends('layouts.admin_master')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
    $lastDate = old('date', session('last_cash_date', date('Y-m-d')));
@endphp
<div class="mb-3"><a href="{{ route('advance.index') }}" class="btn btn-secondary">Back</a></div>
@include('Admin.partials.messages')
<div class="card mb-4">
    <div class="card-header">Cash Advance: {{ $advance->name }}</div>
    <div class="card-body">
        <p class="mb-2">
            {{ \Carbon\Carbon::parse($advance->date)->format('M d, Y') }} &middot; Amount: Php {{ number_format($advance->amount, 2) }}
            &middot; <b>Balance: Php {{ number_format($advance->balance(), 2) }}</b>
            <br>Purpose: {{ $advance->purpose ?: '-' }} &middot; Encoded by: {{ optional($advance->user)->name ?: '-' }}
        </p>
        @if ($advance->voided_at)
            <div class="alert alert-danger">VOID: {{ $advance->void_reason }}</div>
        @else
            @if ($advance->balance() > 0)
                <form method="POST" action="{{ route('advance.repay', $advance->id) }}">
                    @csrf
                    <div class="form-row">
                        <div class="form-group col-md-3"><label>Repayment date</label><input type="date" name="date" class="form-control" value="{{ $lastDate }}" required></div>
                        <div class="form-group col-md-3"><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ number_format($advance->balance(), 2, '.', '') }}" required></div>
                        <div class="form-group col-md-3"><label>Method</label>
                    <select name="method" class="form-control" required>
                        @foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'] as $v => $l)
                            <option value="{{ $v }}" {{ old('method') == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success">Save Repayment</button>
                </form>
                <hr>
            @endif
            <form method="POST" action="{{ route('advance.void', $advance->id) }}"
                  data-action-type="reason" data-action-title="Void cash advance"
                  data-action-message="Please provide a reason for voiding this cash advance."
                  data-action-field="void_reason" data-action-maxlength="200" data-action-confirm="Void cash advance">
                @csrf
                <input type="hidden" name="void_reason">
                <button type="submit" class="btn btn-sm btn-outline-danger">Void Cash Advance</button>
            </form>
        @endif
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Repayments</div>
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>Date</th><th class="text-right">Amount</th><th>Method</th><th>By</th><th>Action</th></tr></thead>
            <tbody>
                @forelse ($advance->repayments->sortBy('date') as $m)
                    <tr @if ($m->voided_at) class="text-muted" @endif>
                        <td>{{ \Carbon\Carbon::parse($m->date)->format('M d, Y') }}</td>
                        <td class="text-right">@if ($m->voided_at)<del>{{ number_format($m->amount, 2) }}</del>@else{{ number_format($m->amount, 2) }}@endif</td>
                        <td>{{ $modes[$m->method] ?? $m->method }}</td>
                        <td>{{ optional($m->user)->name ?: '-' }}</td>
                        <td>
                            @if ($m->voided_at)
                                Voided: {{ $m->void_reason }}
                            @else
                                <form method="POST" action="{{ route('advance.repayment.void', $m->id) }}"
                                      data-action-type="reason" data-action-title="Void repayment"
                                      data-action-message="Please provide a reason for voiding this cash-advance repayment."
                                      data-action-field="void_reason" data-action-maxlength="200" data-action-confirm="Void repayment">
                                    @csrf
                                    <input type="hidden" name="void_reason">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Void</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">No repayments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
