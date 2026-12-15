@extends('layouts.admin_master')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
    $lastDate = old('date', session('last_cash_date', date('Y-m-d')));
@endphp
@include('Admin.partials.messages')
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-hand-holding-usd mr-1"></i> New Cash Advance (Cash Borrowed)</div>
    <div class="card-body">
        <form method="POST" action="{{ route('advance.store') }}">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-2"><label>Date</label><input type="date" name="date" class="form-control" value="{{ $lastDate }}" required></div>
                <div class="form-group col-md-3"><label>Name</label><input type="text" name="name" list="nameList" class="form-control" maxlength="100" value="{{ old('name') }}" required autocomplete="off" autofocus></div>
                <div class="form-group col-md-2"><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
                <div class="form-group col-md-5"><label>Purpose</label><input type="text" name="purpose" class="form-control" maxlength="200" value="{{ old('purpose') }}"></div>
            </div>
            <datalist id="nameList">@foreach ($names as $n)<option value="{{ $n }}">@endforeach</datalist>
            <button type="submit" class="btn btn-success">Save Cash Advance</button>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ $all ? 'All Cash Advances' : 'Unpaid Cash Advances' }}</span>
        <a href="{{ route('advance.index', $all ? [] : ['all' => 1]) }}" class="btn btn-sm btn-outline-secondary">{{ $all ? 'Show unpaid only' : 'Show all' }}</a>
    </div>
    <div class="card-body">
        <div class="alert alert-warning"><b>Total unpaid: Php {{ number_format($outstanding, 2) }}</b></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Date</th><th>Name</th><th>Purpose</th><th class="text-right">Amount</th><th class="text-right">Balance</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($advances as $a)
                        <tr @if ($a->voided_at) class="text-muted" @endif>
                            <td>{{ \Carbon\Carbon::parse($a->date)->format('M d, Y') }}</td>
                            <td>{{ $a->name }}</td>
                            <td>{{ $a->purpose }}</td>
                            <td class="text-right">{{ number_format($a->amount, 2) }}</td>
                            <td class="text-right">{{ $a->voided_at ? 'Void' : number_format($a->balance(), 2) }}</td>
                            <td><a href="{{ route('advance.show', $a->id) }}" class="btn btn-sm btn-view"><i class="fas fa-eye mr-1" aria-hidden="true"></i>View / Repay</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
