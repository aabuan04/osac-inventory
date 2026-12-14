@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-address-card mr-1"></i> Supplier Directory</span>
        <a href="{{ route('supplier.create') }}" class="btn btn-sm btn-success">+ Add supplier</a>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <p class="small text-muted">The list of suppliers. It does not change stock or money. New suppliers are also added automatically when you save a Receiving or a Past Delivery. "Unique suppliers" counts each supplier once, however many times it delivered.</p>

        <div class="row mb-3">
            <div class="col-6 col-md-3 mb-2"><div class="border rounded p-2"><small class="text-muted">All suppliers</small><div class="h4 mb-0">{{ $total }}</div></div></div>
            <div class="col-6 col-md-3 mb-2"><div class="border rounded p-2"><small class="text-muted">Unique suppliers with deliveries {{ $year ? 'in ' . $year : '(all years)' }}</small><div class="h4 mb-0">{{ $unique }}</div></div></div>
        </div>

        <form method="GET" action="{{ route('supplier.directory') }}" class="form-inline mb-3">
            <input type="text" name="q" class="form-control mr-2 mb-2" placeholder="Search name, association or address" value="{{ $q }}">
            <select name="year" class="form-control mr-2 mb-2">
                <option value="">All years</option>
                @foreach ($years as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
            <select name="type" class="form-control mr-2 mb-2">
                <option value="">All types</option>
                @foreach (\App\Models\Supplier::TYPES as $t)
                    <option value="{{ $t }}" {{ $type === $t ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary mb-2">Search</button>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr><th>Supplier</th><th>Type</th><th>Association / Cooperative</th><th>Address</th><th>Contact</th><th class="text-right">Deliveries</th><th>Last delivery</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $s)
                        @php $st = $stats[$s->id] ?? null; @endphp
                        <tr>
                            <td>{{ $s->name }}</td>
                            <td>{{ $s->type }}</td>
                            <td>{{ $s->association }}</td>
                            <td>{{ $s->address }}</td>
                            <td>{{ $s->contact_no }}</td>
                            <td class="text-right">{{ $st ? $st['deliveries'] : 0 }}</td>
                            <td class="text-nowrap">{{ $st ? \Carbon\Carbon::parse($st['last'])->format('M d, Y') : '-' }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('supplier.edit', $s->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <a href="{{ route('supplier.show', $s->id) }}" class="btn btn-sm btn-outline-info">Payables</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No suppliers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
