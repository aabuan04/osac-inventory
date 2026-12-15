@extends('layouts.admin_master')
@section('own_letterhead', '1')
@section('content')
@php
    $modes = ['cash' => 'Cash', 'credit' => 'Credit', 'gcash' => 'GCash', 'bank_transfer' => 'Bank Transfer'];
    $encoder = $sale->created_by ? (optional($sale->creator)->name ?: '(deleted account)') : '-';
    $voidedBy = $sale->voided_by ? (optional($sale->voider)->name ?: '(deleted account)') : '-';
    $date = \Carbon\Carbon::parse($sale->sale_date);
@endphp
@include('Admin.partials.paper_style')

<div class="no-print mb-3">

    <button class="btn btn-success"
            onclick="window.print()">

        Print

    </button>

    <a href="{{ route('sale.create') }}"
       class="btn btn-outline-success">

        + New Sale

    </a>

    @if ($sale->status != 'void')

        <a href="{{ route('sale.edit', $sale->id) }}"
           class="btn btn-info">

            Edit Sale

        </a>

    @endif

    <a href="{{ route('supplier-settlement.index', $sale->id) }}"
       class="btn btn-outline-success">

        <i class="fas fa-hand-holding-usd mr-1"></i>

        Supplier Payment

    </a>

</div>s

<div class="text-muted small mb-3 no-print">
    Paper Ref: <b>{{ $sale->paper_ref ?: '-' }}</b> &middot; Encoded by: {{ $encoder }}
    @if ($sale->created_at)
        &middot; {{ $sale->created_at->format('M d, Y h:i A') }}
    @endif
</div>

@include('Admin.partials.messages')

@if ($sale->status == 'void')
    <div class="alert alert-danger">
        <b>VOID</b>: This sale has been cancelled
        @if ($sale->voided_at)
            on {{ \Carbon\Carbon::parse($sale->voided_at)->format('M d, Y h:i A') }}.
        @endif
        <br>Voided by: {{ $voidedBy }}
        <br>Reason: {{ $sale->void_reason }}
    </div>
@endif

@if ($sale->payment_mode == 'credit' && $sale->status != 'void')
<div class="card mb-3 no-print">
    <div class="card-body">
        <b>Status: {{ strtoupper($sale->status) }} (Credit)</b>
        &middot; Total: Php {{ number_format($sale->total, 2) }}
        &middot; Paid: Php {{ number_format($sale->paidAmount(), 2) }}
        &middot; <b>Balance: Php {{ number_format($sale->balance(), 2) }}</b>
        @if ($sale->buyer_id)
            &middot; <a href="{{ route('ledger.show', $sale->buyer_id) }}">Customer Ledger</a>
        @endif

        @if ($sale->balance() > 0)
            <form method="POST" action="{{ route('sale.payment', $sale->id) }}" class="form-inline mt-3">
                @csrf
                @include('Admin.partials.payment_fields', ['balance' => $sale->balance()])
            </form>
            <div class="small text-muted">For a partial payment, change the amount.</div>
        @endif
    </div>
</div>
@endif

@if ($sale->payments->count())
<div class="card mb-3 no-print">
    <div class="card-header">Payments</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Date</th><th class="text-right">Amount</th><th>Method</th><th>Reference No.</th><th>By</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach ($sale->payments->sortBy('paid_date') as $payment)
                        <tr @if ($payment->voided_at) class="text-muted" @endif>
                            <td>{{ \Carbon\Carbon::parse($payment->paid_date)->format('M d, Y') }}</td>
                            <td class="text-right">
                                @if ($payment->voided_at) <del>{{ number_format($payment->amount, 2) }}</del> @else {{ number_format($payment->amount, 2) }} @endif
                            </td>
                            <td>{{ $modes[$payment->method] ?? $payment->method }}</td>
                            <td>{{ $payment->reference_no }}</td>
                            <td>{{ optional($payment->user)->name ?: '-' }}</td>
                            <td>
                                @if ($payment->voided_at)
                                    Voided: {{ $payment->void_reason }}
                                @else
                                    <form method="POST" action="{{ route('payment.void', $payment->id) }}"
                                          data-action-type="reason" data-action-title="Void payment"
                                          data-action-message="Please provide a reason for voiding this payment."
                                          data-action-field="void_reason" data-action-maxlength="200" data-action-confirm="Void payment">
                                        @csrf
                                        <input type="hidden" name="void_reason">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Void</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@if ($sale->status != 'void')
<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="POST" action="{{ route('sale.void', $sale->id) }}" class="form-inline"
              data-action-type="confirm" data-action-title="Void this sale?"
              data-action-message="The stock will be returned and this sale will be removed from reports.">
            @csrf
            <label class="mr-2">Reason for voiding</label>
            <input type="text" name="void_reason" class="form-control mr-2" style="min-width:300px" maxlength="255" required>
            <button type="submit" class="btn btn-outline-danger">Void Sale</button>
        </form>
    </div>
</div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <div class="paper">
            <div class="paper-head mb-3" style="justify-content:center">
                @if (file_exists(public_path('images/da-logo.png')))
                    <img src="{{ asset('images/da-logo.png') }}" alt="DA logo" style="margin-right:14px">
                @endif
                <div class="text-center">
                    Republic of the Philippines<br>
                    <b>DEPARTMENT OF AGRICULTURE</b><br>
                    Regional Field Office I<br>
                    Aguila Road, Sevilla, City of San Fernando, La Union<br>
                    Telephone No. (072) 242 1045/1046
                </div>
            </div>
            <div class="text-center mb-2"><b>ONE STOP AGRIBUSINESS CENTER (OSAC)<br>SALES FORM</b></div>

            <div class="paper-line ml-auto" style="width:300px"><b>Date:</b><span>{{ $date->format('F d, Y') }}</span></div>
            <div class="paper-line" style="max-width:85%"><b>Name of buyer:</b><span>{{ optional($sale->buyer)->name }}</span></div>
            <div class="paper-line" style="max-width:85%"><b>Office/Division/Unit:</b><span>{{ optional($sale->buyer)->office_division }}</span></div>
            <div><b>Mode of payment:</b></div>
            <div class="d-flex flex-wrap justify-content-around my-2">
                @foreach ($modes as $value => $label)
                    <div><span class="box">{{ $sale->payment_mode == $value ? 'X' : '' }}</span>{{ $label }}</div>
                @endforeach
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width:11%">Qty.</th>
                        <th style="width:11%">Unit</th>
                        <th>Item</th>
                        <th style="width:15%">Unit price</th>
                        <th style="width:15%">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td class="text-center">{{ $item->quantity + 0 }}</td>
                            <td class="text-center">{{ $item->unit }}</td>
                            <td>{{ $item->product->name }}</td>
                            <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-right">{{ number_format($item->total, 2) }}</td>
                        </tr>
                    @endforeach
                    @for ($i = $sale->items->count(); $i < 10; $i++)
                        <tr><td></td><td></td><td></td><td></td><td></td></tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" style="text-align:right">TOTAL</th>
                        <th style="text-align:right">{{ number_format($sale->total, 2) }}</th>
                    </tr>
                </tfoot>
            </table>

            <div class="row mt-4">
                <div class="col-6"><div class="sign">Signature (purchaser)</div></div>
                <div class="col-6"><div class="sign ml-auto">Signature (AMAD staff)</div></div>
            </div>

            <div class="small mt-4">FM-AMD-007 Rev.02 Eff. Date 10/07/24</div>
        </div>
    </div>
</div>
@endsection
