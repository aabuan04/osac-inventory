@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-address-book mr-1"></i> Customer Ledger</div>
    <div class="card-body">
        <form method="GET" action="{{ route('ledger.index') }}" class="form-inline mb-3">
            <input type="text" name="q" class="form-control mr-2" placeholder="Search buyer or office" value="{{ $q }}">
            <button type="submit" class="btn btn-primary mr-2">Search</button>
            @if ($q !== '')
                <a href="{{ route('ledger.index') }}" class="btn btn-light">Clear</a>
            @endif
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr><th>Buyer</th><th>Office/Division</th><th class="text-right">Total Credit</th><th class="text-right">Total Paid</th><th class="text-right">Balance</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r['buyer']->name }}</td>
                            <td>{{ $r['buyer']->office_division }}</td>
                            <td class="text-right">{{ number_format($r['credit'], 2) }}</td>
                            <td class="text-right">{{ number_format($r['paid'], 2) }}</td>
                            <td class="text-right"><b>{{ number_format($r['balance'], 2) }}</b></td>
                            <td><a href="{{ route('ledger.show', $r['buyer']->id) }}" class="btn btn-sm btn-view"><i class="fas fa-eye mr-1" aria-hidden="true"></i>View Ledger</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No credit records.</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->count())
                    <tfoot>
                        <tr>
                            <th colspan="2" class="text-right">TOTAL</th>
                            <th class="text-right">{{ number_format($rows->sum('credit'), 2) }}</th>
                            <th class="text-right">{{ number_format($rows->sum('paid'), 2) }}</th>
                            <th class="text-right">{{ number_format($rows->sum('balance'), 2) }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
