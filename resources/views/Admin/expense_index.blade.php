@extends('layouts.admin_master')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
    $lastDate = old('date', session('last_cash_date', date('Y-m-d')));
@endphp
@include('Admin.partials.messages')
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-receipt mr-1"></i> New Expense</div>
    <div class="card-body">
        <form method="POST" action="{{ route('expense.store') }}">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-2"><label>Date</label><input type="date" name="date" class="form-control" value="{{ $lastDate }}" required></div>
                <div class="form-group col-md-2"><label>Category</label><input type="text" name="category" list="categoryList" class="form-control" maxlength="60" value="{{ old('category') }}" required autocomplete="off" autofocus></div>
                <div class="form-group col-md-4"><label>Description</label><input type="text" name="description" class="form-control" maxlength="200" value="{{ old('description') }}" required></div>
                <div class="form-group col-md-2"><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
                <div class="form-group col-md-2"><label>Method</label>
                    <select name="method" class="form-control" required>
                        @foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'] as $v => $l)
                            <option value="{{ $v }}" {{ old('method') == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <datalist id="categoryList">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
            <button type="submit" class="btn btn-success">Save Expense</button>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Expenses</div>
    <div class="card-body">
        <form method="GET" action="{{ route('expense.index') }}" class="form-inline mb-3">
            <label class="mr-2">From</label><input type="date" name="from" class="form-control mr-3" value="{{ $from }}">
            <label class="mr-2">To</label><input type="date" name="to" class="form-control mr-3" value="{{ $to }}">
            <button type="submit" class="btn btn-primary">Show</button>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th class="text-right">Amount</th><th>Method</th><th>By</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($expenses as $e)
                        <tr @if ($e->voided_at) class="text-muted" @endif>
                            <td>{{ \Carbon\Carbon::parse($e->date)->format('M d, Y') }}</td>
                            <td>{{ $e->category }}</td>
                            <td>{{ $e->description }}</td>
                            <td class="text-right">@if ($e->voided_at)<del>{{ number_format($e->amount, 2) }}</del>@else{{ number_format($e->amount, 2) }}@endif</td>
                            <td>{{ $modes[$e->method] ?? $e->method }}</td>
                            <td>{{ optional($e->user)->name ?: '-' }}</td>
                            <td>
                                @if ($e->voided_at)
                                    Voided: {{ $e->void_reason }}
                                @else
                                    <form method="POST" action="{{ route('expense.void', $e->id) }}"
                                          data-action-type="reason" data-action-title="Void expense"
                                          data-action-message="Please provide a reason for voiding this expense."
                                          data-action-field="void_reason" data-action-maxlength="200" data-action-confirm="Void expense">
                                        @csrf
                                        <input type="hidden" name="void_reason">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Void</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">No expenses in this period.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th colspan="3" class="text-right">TOTAL</th><th class="text-right">{{ number_format($total, 2) }}</th><th colspan="3"></th></tr></tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
