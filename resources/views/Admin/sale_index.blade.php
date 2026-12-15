@extends('layouts.admin_master')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'credit' => 'Credit', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
@endphp
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-table mr-1"></i> Sales List</span>
        <a href="{{ route('sale.create') }}" class="btn btn-sm btn-success">+ New Sale</a>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <form method="GET" action="{{ route('sale.index') }}" class="form-inline mb-3">
            <input type="text" name="q" class="form-control mr-2 mb-2" placeholder="Paper Ref or buyer name" value="{{ $q }}">
            <label class="mr-1 mb-2">From</label><input type="date" name="from" class="form-control mr-2 mb-2" value="{{ $from }}">
            <label class="mr-1 mb-2">To</label><input type="date" name="to" class="form-control mr-2 mb-2" value="{{ $to }}">
            <select name="mode" class="form-control mr-2 mb-2">
                <option value="">All modes</option>
                @foreach ($modes as $k => $label)
                    <option value="{{ $k }}" {{ $mode === $k ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="form-control mr-2 mb-2">
                <option value="">All status</option>
                @foreach (['paid' => 'Paid', 'partial' => 'Partial', 'unpaid' => 'Unpaid', 'void' => 'Void'] as $k => $label)
                    <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary mr-2 mb-2">Filter</button>
            @if ($q !== '' || $from || $to || $mode || $status)
                <a href="{{ route('sale.index') }}" class="btn btn-light mb-2">Clear</a>
            @endif
        </form>
        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Paper Ref</th>
                        <th>Buyer</th>
                        <th>Office/Division</th>
                        <th>Mode</th>
                        <th>Total (Php)</th>
                        <th>Status</th>
                        <th>Encoded By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sales as $s)
                        <tr @if ($s->status == 'void') class="text-muted" @endif>
                            <td>{{ $s->id }}</td>
                            <td>{{ \Carbon\Carbon::parse($s->sale_date)->format('M d, Y') }}</td>
                            <td>{{ $s->paper_ref }}</td>
                            <td>{{ optional($s->buyer)->name }}</td>
                            <td>{{ optional($s->buyer)->office_division }}</td>
                            <td>{{ $modes[$s->payment_mode] ?? $s->payment_mode }}</td>
                            <td>
                                @if ($s->status == 'void')
                                    <del>{{ number_format($s->total, 2) }}</del>
                                @else
                                    {{ number_format($s->total, 2) }}
                                @endif
                            </td>
                            <td>
                                @if ($s->status == 'paid')
                                    <span class="badge badge-success">Paid</span>
                                @elseif ($s->status == 'void')
                                    <span class="badge badge-secondary">Void</span>
                                @elseif ($s->status == 'partial')
                                    <span class="badge badge-info">Partial</span>
                                    <div class="small">Balance: {{ number_format($s->balance(), 2) }}</div>
                                @else
                                    <span class="badge badge-warning">Unpaid</span>
                                @endif
                            </td>
                            <td>{{ $s->created_by ? (optional($s->creator)->name ?: '(deleted account)') : '-' }}</td>
                            <td><a href="{{ route('sale.show', $s->id) }}" class="btn btn-sm btn-view"><i class="fas fa-eye mr-1" aria-hidden="true"></i>View / Print</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center">
            <div class="small text-muted">Showing {{ $sales->firstItem() ?: 0 }} to {{ $sales->lastItem() ?: 0 }} of {{ $sales->total() }}</div>
            {{ $sales->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
