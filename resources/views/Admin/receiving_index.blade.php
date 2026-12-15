@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-table mr-1"></i> Product Receiving Records</span>
        <a href="{{ route('receiving.create') }}" class="btn btn-sm btn-success">+ New Receiving</a>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <form method="GET" action="{{ route('receiving.index') }}" class="form-inline mb-3">
            <input type="text" name="q" class="form-control mr-2 mb-2" placeholder="Paper Ref or supplier" value="{{ $q }}">
            <label class="mr-1 mb-2">From</label><input type="date" name="from" class="form-control mr-2 mb-2" value="{{ $from }}">
            <label class="mr-1 mb-2">To</label><input type="date" name="to" class="form-control mr-2 mb-2" value="{{ $to }}">
            <select name="terms" class="form-control mr-2 mb-2">
                <option value="">All terms</option>
                <option value="cod" {{ $terms === 'cod' ? 'selected' : '' }}>COD</option>
                <option value="consignment" {{ $terms === 'consignment' ? 'selected' : '' }}>Consignment</option>
            </select>
            <select name="status" class="form-control mr-2 mb-2">
                <option value="">All status</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                <option value="void" {{ $status === 'void' ? 'selected' : '' }}>Void</option>
            </select>
            <button type="submit" class="btn btn-primary mr-2 mb-2">Filter</button>
            @if ($q !== '' || $from || $to || $terms || $status)
                <a href="{{ route('receiving.index') }}" class="btn btn-light mb-2">Clear</a>
            @endif
        </form>
        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Paper Ref</th>
                        <th>Supplier</th>
                        <th>Terms</th>
                        <th>Items</th>
                        <th>Notes</th>
                        <th>Total (Php)</th>
                        <th>Status</th>
                        <th>Encoded By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($receivings as $r)
                        <tr @if ($r->status == 'void') class="text-muted" @endif>
                            <td>{{ $r->id }}</td>
                            <td>{{ \Carbon\Carbon::parse($r->received_date)->format('M d, Y') }}</td>
                            <td>{{ $r->paper_ref }}</td>
                            <td>{{ $r->supplier->name }}</td>
                            <td>{{ $r->terms == 'cod' ? 'COD' : 'Consignment' }}</td>
                            <td>{{ $r->items_count }}</td>
                            <td>{{ $r->notes }}</td>
                            <td>
                                @if ($r->status == 'void')
                                    <del>{{ number_format((float) $r->items_total, 2) }}</del>
                                @else
                                    {{ number_format((float) $r->items_total, 2) }}
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-{{ $r->status == 'void' ? 'secondary' : 'success' }}">{{ $r->status == 'void' ? 'Void' : 'Active' }}</span>
                            </td>
                            <td>{{ $r->created_by ? (optional($r->creator)->name ?: '(deleted account)') : '-' }}</td>
                            <td><a href="{{ route('receiving.show', $r->id) }}" class="btn btn-sm btn-view"><i class="fas fa-eye mr-1" aria-hidden="true"></i>View / Print</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center">
            <div class="small text-muted">Showing {{ $receivings->firstItem() ?: 0 }} to {{ $receivings->lastItem() ?: 0 }} of {{ $receivings->total() }}</div>
            {{ $receivings->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
