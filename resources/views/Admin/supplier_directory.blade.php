@extends('layouts.admin_master')
@section('content')
<style>
    .supplier-summary-card { background:#fff; border-radius:17px; padding:22px; height:100%; }
    .supplier-summary-label { font-size:12px; font-weight:600; color:#75847a; text-transform:uppercase; }
    .supplier-summary-value { font-size:28px; font-weight:700; color:#172b22; }
</style>
<h1 class="mt-2 mb-1" style="font-size:27px;font-weight:700">Supplier Management</h1>
<p class="small text-muted mb-4">Manage supplier information and delivery history.</p>
@include('Admin.partials.messages')
<div class="row mb-3">
    <div class="col-md-4 col-sm-6 mb-3"><div class="supplier-summary-card"><div class="supplier-summary-label">Total suppliers</div><div class="supplier-summary-value">{{ number_format($total) }}</div><small class="text-muted">All registered suppliers</small></div></div>
    <div class="col-md-4 col-sm-6 mb-3"><div class="supplier-summary-card"><div class="supplier-summary-label">Suppliers with deliveries</div><div class="supplier-summary-value">{{ number_format($unique) }}</div><small class="text-muted">{{ $year ? 'Year ' . $year : 'All years' }}</small></div></div>
    <div class="col-md-4 col-sm-6 mb-3"><div class="supplier-summary-card"><div class="supplier-summary-label">Matching suppliers</div><div class="supplier-summary-value">{{ number_format($suppliers->count()) }}</div><small class="text-muted">Current filters</small></div></div>
</div>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-table mr-1"></i> Supplier Records</span>
        <a href="{{ route('supplier.create') }}" class="btn btn-sm btn-success">+ Add Supplier</a>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('supplier.directory') }}" class="form-inline mb-3">
            <input type="text" name="q" class="form-control mr-2 mb-2" placeholder="ID, name, address or contact" value="{{ $q }}" aria-label="Search suppliers">
            <select name="year" class="form-control mr-2 mb-2" aria-label="Year"><option value="">All years</option>@foreach ($years as $y)<option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>@endforeach</select>
            <select name="type" class="form-control mr-2 mb-2" aria-label="Category"><option value="">All categories</option>@foreach (\App\Models\Supplier::TYPES as $t)<option value="{{ $t }}" {{ $type === $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach<option value="unclassified" {{ $type === 'unclassified' ? 'selected' : '' }}>Needs review</option></select>
            <button type="submit" class="btn btn-primary mr-2 mb-2">Filter</button>
            @if ($q !== '' || $year || $type)<a href="{{ route('supplier.directory') }}" class="btn btn-light mb-2">Clear</a>@endif
        </form>
        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0">
                <thead><tr><th>Supplier ID</th><th>Supplier Name</th><th>Category</th><th>Association / Cooperative</th><th>Address</th><th>Contact Number</th><th>Deliveries</th><th>Last Delivery</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($suppliers as $s)
                        @php $st = $stats[$s->id] ?? null; @endphp
                        <tr>
                            <td class="text-nowrap">{{ $s->supplier_code }}</td>
                            <td>{{ $s->name }} @if (!$s->name_key)<small class="text-warning d-block">Possible duplicate</small>@endif</td>
                            <td>{{ $s->category_label ?: 'Needs review' }}</td>
                            <td>{{ $s->association ?: '—' }}</td><td>{{ $s->address ?: '—' }}</td><td>{{ $s->contact_no ?: '—' }}</td>
                            <td>{{ $st ? $st['deliveries'] : 0 }}</td><td>{{ $st ? \Carbon\Carbon::parse($st['last'])->format('M d, Y') : '—' }}</td>
                            <td><a href="{{ route('supplier.show', $s->id) }}" class="btn btn-sm btn-view d-block mb-1"><i class="fas fa-eye mr-1" aria-hidden="true"></i>View History</a><a href="{{ route('supplier.edit', $s->id) }}" class="btn btn-sm btn-light d-block">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted">No suppliers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="small text-muted">Showing {{ $suppliers->count() ? 1 : 0 }} to {{ $suppliers->count() }} of {{ $suppliers->count() }}</div>
    </div>
</div>
@endsection
