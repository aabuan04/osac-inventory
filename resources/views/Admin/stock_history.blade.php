@extends('layouts.admin_master')
@section('content')
@php
    $types = ['opening' => 'Opening balance', 'receiving' => 'Receiving', 'sale' => 'Sale', 'void' => 'Voided sale', 'adjustment' => 'Adjustment', 'pullout' => 'Pull out'];
@endphp
<div class="mb-3"><a href="{{ route('all.product') }}" class="btn btn-secondary">Back</a></div>
<div class="card mb-4">
    <div class="card-header">Stock History: {{ $product->name }} (current: {{ round((float) $product->stock, 2) }} {{ $product->unit }})</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Date</th><th>Type</th><th class="text-right">Change</th><th>Reference / Reason</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($m->movement_date)->format('M d, Y') }}</td>
                            <td>{{ $types[$m->type] ?? $m->type }}</td>
                            <td class="text-right">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity + 0 }}</td>
                            <td>
                                @if ($m->reference_type == 'sale')
                                    <a href="{{ route('sale.show', $m->reference_id) }}">Sale #{{ $m->reference_id }}</a>
                                @elseif ($m->reference_type == 'receiving')
                                    <a href="{{ route('receiving.show', $m->reference_id) }}">Receiving #{{ $m->reference_id }}</a>
                                @endif
                                {{ $m->reason }}
                                @if ($m->supplier) <a href="{{ route('supplier.show', $m->supplier_id) }}">{{ $m->supplier->name }}</a> @endif
                            </td>
                            <td>{{ optional($m->user)->name ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No stock movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
