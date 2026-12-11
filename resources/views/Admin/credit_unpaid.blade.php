@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-file-invoice-dollar mr-1"></i> Unpaid Credit
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')

        <div class="alert alert-warning">
            <b>Total Outstanding: Php {{ number_format($total, 2) }}</b>
            ({{ $sales->count() }} transaction(s))
        </div>

        <h6>Balance per Buyer</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm" style="max-width:800px">
                <thead class="thead-light">
                    <tr>
                        <th>Buyer</th>
                        <th>Office/Division</th>
                        <th class="text-right">No. of Transactions</th>
                        <th class="text-right">Balance (Php)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($byBuyer as $b)
                        <tr>
                            <td>
                                @if ($b['id'])
                                    <a href="{{ route('ledger.show', $b['id']) }}">{{ $b['name'] }}</a>
                                @else
                                    {{ $b['name'] }}
                                @endif
                            </td>
                            <td>{{ $b['office'] }}</td>
                            <td class="text-right">{{ $b['count'] }}</td>
                            <td class="text-right">{{ number_format($b['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No outstanding balances.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h6>Transactions</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Buyer</th>
                        <th>Items Purchased</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Paid</th>
                        <th class="text-right">Balance</th>
                        <th class="text-right">Days</th>
                        <th>Record Payment (amount, method, date, reference)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $s)
                        @php
                            $summary = $s->items->map(function ($i) {
                                return ($i->quantity + 0) . ' ' . $i->unit . ' ' . optional($i->product)->name;
                            })->implode(', ');
                            $days = \Carbon\Carbon::parse($s->sale_date)->startOfDay()->diffInDays(now()->startOfDay());
                        @endphp
                        <tr>
                            <td><a href="{{ route('sale.show', $s->id) }}">{{ $s->id }}</a></td>
                            <td>{{ \Carbon\Carbon::parse($s->sale_date)->format('M d, Y') }}</td>
                            <td>{{ optional($s->buyer)->name }}<div class="small text-muted">{{ optional($s->buyer)->office_division }}</div></td>
                            <td>{{ $summary }}</td>
                            <td class="text-right">{{ number_format($s->total, 2) }}</td>
                            <td class="text-right">{{ number_format($s->paidAmount(), 2) }}</td>
                            <td class="text-right"><b>{{ number_format($s->balance(), 2) }}</b></td>
                            <td class="text-right">{{ $days }}</td>
                            <td>
                                <form method="POST" action="{{ route('sale.payment', $s->id) }}" class="form-inline">
                                    @csrf
                                    <input type="hidden" name="return_to" value="unpaid">
                                    @include('Admin.partials.payment_fields', ['balance' => $s->balance()])
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted">No unpaid credit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="text-muted small mb-0">Payments appear in the Daily Cash Report on the payment date.</p>
    </div>
</div>
@endsection
