@extends('layouts.admin_master')
@section('content')
@include('Admin.partials.paper_style')
<div class="no-print mb-3">
    <button class="btn btn-success" onclick="window.print()">Print</button>
    <a href="{{ route('ledger.index') }}" class="btn btn-secondary">Back</a>
</div>
<div class="card mb-4">
    <div class="card-header">
        Customer Ledger: {{ $buyer->name }} {{ $buyer->office_division ? '(' . $buyer->office_division . ')' : '' }}
    </div>
    <div class="card-body">
        <div class="alert alert-warning"><b>Balance: Php {{ number_format($balance, 2) }}</b></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr><th>Date</th><th>Sale #</th><th>Details</th><th class="text-right">Credit</th><th class="text-right">Payment</th><th class="text-right">Balance</th></tr>
                </thead>
                <tbody>
                    @forelse ($entries as $e)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($e['date'])->format('M d, Y') }}</td>
                            <td><a href="{{ route('sale.show', $e['sale_id']) }}">{{ $e['sale_id'] }}</a></td>
                            <td>{{ $e['details'] }}</td>
                            <td class="text-right">{{ $e['credit'] ? number_format($e['credit'], 2) : '' }}</td>
                            <td class="text-right">{{ $e['payment'] ? number_format($e['payment'], 2) : '' }}</td>
                            <td class="text-right">{{ number_format($e['balance'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No credit records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($unpaid->count())
            <div class="no-print">
                <h6>Sales with a balance (open one to record a payment)</h6>
                @foreach ($unpaid as $s)
                    <a href="{{ route('sale.show', $s->id) }}" class="btn btn-sm btn-outline-warning mb-1">Sale #{{ $s->id }}: Php {{ number_format($s->balance(), 2) }}</a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
