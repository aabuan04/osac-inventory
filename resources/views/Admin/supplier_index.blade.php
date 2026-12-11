@extends('layouts.admin_master')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
    $lastDate = old('date', session('last_cash_date', date('Y-m-d')));
@endphp
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-truck mr-1"></i> Supplier Payables</div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <p class="small text-muted">COD: the whole delivery is owed. Consignment: only what has been sold (oldest stock is counted as sold first).</p>
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light"><tr><th>Supplier</th><th class="text-right">COD</th><th class="text-right">Consignment (sold)</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r['supplier']->name }}</td>
                            <td class="text-right">{{ number_format($r['cod'], 2) }}</td>
                            <td class="text-right">{{ number_format($r['consignment'], 2) }}</td>
                            <td class="text-right">{{ number_format($r['paid'], 2) }}</td>
                            <td class="text-right"><b>{{ number_format($r['balance'], 2) }}</b></td>
                            <td><a href="{{ route('supplier.show', $r['supplier']->id) }}" class="btn btn-sm btn-info">View / Pay</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No suppliers yet.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th class="text-right">TOTAL</th><th class="text-right">{{ number_format($rows->sum('cod'), 2) }}</th><th class="text-right">{{ number_format($rows->sum('consignment'), 2) }}</th><th class="text-right">{{ number_format($rows->sum('paid'), 2) }}</th><th class="text-right">{{ number_format($rows->sum('balance'), 2) }}</th><th></th></tr></tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
