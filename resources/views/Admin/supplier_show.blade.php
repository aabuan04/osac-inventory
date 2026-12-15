
@extends('layouts.admin_master')

@section('content')

@include('Admin.partials.messages')

{{-- Supplier information --}}
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <span>
            <i class="fas fa-address-card mr-1"></i>
            {{ $supplier->name }}
        </span>

        <div>
            <a href="{{ route('supplier.directory') }}" class="btn btn-sm btn-light">
                Back to Suppliers
            </a>

            @unless ($supplier->trashed())
                <a href="{{ route('supplier.edit', $supplier->id) }}"
                   class="btn btn-sm btn-success">
                    Edit Supplier
                </a>
            @endunless
        </div>
    </div>

    <div class="card-body">
        <div class="row">
            @foreach ([
                'Supplier ID' => $supplier->supplier_code,
                'Category' => $supplier->category_label,
                'Address' => $supplier->address,
                'Telephone / Mobile' => $supplier->contact_no,
                'Association / Cooperative' => $supplier->association
            ] as $label => $value)

                <div class="col-md-4 mb-3">
                    <small class="text-muted">{{ $label }}</small>
                    <div>{{ $value ?: 'Not recorded' }}</div>
                </div>

            @endforeach
        </div>
    </div>
</div>

{{-- Receiving history --}}
<div class="card mb-4">
    <div class="card-header">Receiving history</div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receiving / Paper Ref</th>
                        <th>Terms</th>
                        <th>Total (Php)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($receivings as $r)
                        <tr>
                            <td>
                                {{ \Carbon\Carbon::parse($r->received_date)->format('M d, Y') }}
                            </td>
                            <td>#{{ $r->id }} {{ $r->paper_ref }}</td>
                            <td>{{ $r->terms === 'cod' ? 'COD' : 'Consignment' }}</td>
                            <td>{{ number_format((float) $r->items_total, 2) }}</td>
                            <td>
                                <span class="badge badge-{{ $r->status === 'void' ? 'secondary' : 'success' }}">
                                    {{ ucfirst($r->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('receiving.show', $r->id) }}"
                                   class="btn btn-sm btn-view">
                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View / Print
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No receiving records yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $receivings->links('pagination::bootstrap-4') }}
    </div>
</div>

{{-- Opening stock --}}
@if ($opening->count())
    <div class="card mb-4">
        <div class="card-header">
            Opening stock attributed to this supplier
        </div>

        <div class="card-body">
            <p class="small text-muted">
                Verified opening stock only. These are not new deliveries.
            </p>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($opening as $m)
                            <tr>
                                <td>
                                    {{ \Carbon\Carbon::parse($m->movement_date)->format('M d, Y') }}
                                </td>
                                <td>{{ optional($m->product)->name }}</td>
                                <td>
                                    {{ $m->quantity + 0 }}
                                    {{ optional($m->product)->unit }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

{{-- Historical deliveries --}}
@if ($history->total())
    <div class="card mb-4">
        <div class="card-header">
            Historical Deliveries (Read-only Reference)
        </div>

        <div class="card-body">
            <p class="small text-muted">
                Previously encoded records; no past encoding is required for the new system.
            </p>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Delivered</th>
                            <th>Sold</th>
                            <th>Notes</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($history as $r)
                            <tr>
                                <td>
                                    {{ \Carbon\Carbon::parse($r->delivery_date)->format('M d, Y') }}
                                </td>
                                <td>{{ $r->commodity }}</td>
                                <td>{{ $r->delivered + 0 }} {{ $r->unit }}</td>
                                <td>{{ $r->sold_qty + 0 }}</td>
                                <td>{{ $r->notes }}</td>
                                <td>
                                    {{ $r->voided_at ? 'Voided' : 'Active' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $history->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endif

{{-- Historical payments --}}
@if ($payments->count())
    <div class="card mb-4">
        <div class="card-header">
            Historical payments (Read-only)
        </div>

        <div class="card-body">
            <p class="small text-muted">
                Previously recorded payments are retained for audit and cash reports.
            </p>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount (Php)</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Notes</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($payments as $p)
                            <tr>
                                <td>
                                    {{ \Carbon\Carbon::parse($p->date)->format('M d, Y') }}
                                </td>
                                <td>{{ number_format($p->amount, 2) }}</td>
                                <td>{{ $p->method }}</td>
                                <td>{{ $p->reference_no }}</td>
                                <td>{{ $p->notes }}</td>
                                <td>
                                    {{ $p->voided_at ? 'Voided: ' . $p->void_reason : 'Recorded' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

@endsection
