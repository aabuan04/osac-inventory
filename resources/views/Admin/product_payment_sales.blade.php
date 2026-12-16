
@extends('layouts.admin_master')

@section('own_letterhead', '1')

@section('print_page_size')
<style>
    @@page {
        size: A4 portrait;
        margin: 12mm;
    }

    /* SCREEN PAYMENT DETAILS */

    .payment-metric {
        background: #f5f6f5;
        border-radius: 8px;
        padding: 14px;
        height: 100%;
    }

    .payment-metric-label {
        font-size: 12px;
        color: #6c757d;
        margin-bottom: 5px;
    }

    .payment-metric-value {
        font-size: 22px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .payment-balance-preview {
        background: #f5f6f5;
        border-radius: 8px;
        padding: 12px 15px;
        margin-bottom: 15px;
    }

    /* ORIGINAL PRODUCT PAYMENT FORM */

    .original-payment-paper {
        max-width: 760px;
        margin: 0 auto;
        padding: 20px 25px;
        color: #000;
        background: #fff;
    }

    .original-payment-paper * {
        box-sizing: border-box;
        font-family: inherit;
    }

    .original-payment-header {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 14px;
        margin-bottom: 25px;
    }

    .original-payment-header img {
        width: 75px;
        height: 75px;
        object-fit: contain;
        flex-shrink: 0;
    }

    .original-payment-heading {
        text-align: center;
        font-size: 13px;
        line-height: 1.3;
    }

    .original-payment-title {
        font-size: 16px;
        font-weight: 700;
        margin-top: 12px;
        margin-bottom: 0;
    }

    .original-payment-line {
        display: flex;
        align-items: baseline;
        gap: 5px;
        margin-bottom: 5px;
        font-size: 12px;
    }

    .original-payment-label {
        white-space: nowrap;
        font-size: 11px;
    }

    .original-payment-value {
        flex: 1;
        min-width: 0;
        min-height: 20px;
        border-bottom: 1px solid #000;
        padding: 0 4px;
        overflow-wrap: anywhere;
    }

    /* COMMODITY TABLE */

    .original-payment-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin: 15px 0 0;
    }

    .original-payment-table th,
    .original-payment-table td {
        border: 1px solid #000 !important;
        padding: 3px 5px !important;
        height: 24px;
        font-size: 11px;
        vertical-align: middle;
        overflow-wrap: break-word;
        background: #fff !important;
        color: #000 !important;
    }

    .original-payment-table th {
        font-weight: 700;
        text-align: center;
        line-height: 1.2;
    }

    .original-payment-table .payment-number {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .original-payment-table .payment-center {
        text-align: center;
    }

    /* SIGNATURES */

    .original-payment-signature {
        width: 48%;
        font-size: 11px;
        text-align: center;
    }

    .original-payment-signature-line {
        min-height: 24px;
        border-bottom: 1px solid #000;
        margin-bottom: 4px;
    }

    .original-payment-signature-caption {
        font-size: 10px;
        font-style: italic;
    }

    .original-supplier-signature {
        margin-top: 16px;
    }

    .original-staff-signature {
        margin-top: 25px;
        margin-left: auto;
    }

    /* PAYMENT ACKNOWLEDGMENT */

    .original-payment-acknowledgment {
        width: 65%;
        margin-top: 25px;
    }

    .original-payment-acknowledgment
    .original-payment-line {
        margin-bottom: 4px;
        font-size: 11px;
    }

    .original-payment-acknowledgment
    .original-payment-value {
        min-height: 18px;
    }

    .original-payment-document-code {
        font-size: 9px;
        font-style: italic;
        margin-top: 10px;
    }

    .payment-draft-notice {
        display: none;
    }

    /* RESPONSIVE SCREEN */

    @@media screen and (max-width: 768px) {

        .original-payment-paper {
            padding: 12px;
        }

        .original-payment-header img {
            width: 50px;
            height: 50px;
        }

        .original-payment-heading {
            font-size: 11px;
        }

        .original-payment-acknowledgment {
            width: 100%;
        }

        .payment-metric {
            margin-bottom: 8px;
        }

        .payment-metric-value {
            font-size: 19px;
        }
    }

    /* PRINT ONLY THE ORIGINAL FORM */

    @@media print {

        .no-print,
        .amad-topbar,
        .amad-skip-link,
        .sb-topnav,
        #layoutSidenav_nav,
        footer,
        .amad-foot {
            display: none !important;
        }

        html,
        body {
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            overflow: visible !important;
        }

        .amad-wrap,
        #layoutSidenav,
        #layoutSidenav_content,
        .amad-main,
        main {
            display: block !important;
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            max-height: none !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible !important;
        }

        table.pgt,
        thead.pgh,
        tbody.pgb,
        tfoot.pgf,
        tr.pgr,
        td.pgc {
            display: block !important;
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
        }

        .pgh,
        .pgf,
        .pgh .sp,
        .pgf .sp {
            display: none !important;
        }

        .payment-paper-card,
        .payment-paper-card .card-body {
            border: none !important;
            box-shadow: none !important;
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .original-payment-paper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            color: #000 !important;
        }

        .original-payment-paper * {
            color: #000 !important;
        }

        .original-payment-header {
            margin-bottom: 8mm !important;
            gap: 4mm !important;
        }

        .original-payment-header img {
            width: 20mm !important;
            height: 20mm !important;
        }

        .original-payment-heading {
            font-size: 11pt !important;
        }

        .original-payment-title {
            font-size: 13pt !important;
            margin-top: 3mm !important;
        }

        .original-payment-line {
            font-size: 10pt !important;
            margin-bottom: 1mm !important;
        }

        .original-payment-label {
            font-size: 10pt !important;
        }

        .original-payment-value {
            min-height: 5mm !important;
        }

        .original-payment-table {
            margin-top: 4mm !important;
        }

        .original-payment-table th,
        .original-payment-table td {
            font-size: 10pt !important;
            height: 6mm !important;
            padding: 1mm 1.5mm !important;
            border: 1px solid #000 !important;
        }

        .original-payment-table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .original-payment-signature,
        .original-payment-acknowledgment {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .original-payment-signature-line {
            min-height: 6mm !important;
        }

        .original-payment-signature-caption {
            font-size: 9pt !important;
        }

        .original-supplier-signature {
            margin-top: 4mm !important;
        }

        .original-staff-signature {
            margin-top: 7mm !important;
        }

        .original-payment-acknowledgment {
            margin-top: 7mm !important;
            width: 65% !important;
        }

        .original-payment-acknowledgment
        .original-payment-line {
            font-size: 10pt !important;
        }

        .original-payment-document-code {
            font-size: 8pt !important;
        }

        .original-payment-paper.is-draft {
            display: none !important;
        }

        .original-payment-paper.is-draft
        + .payment-draft-notice {
            display: block !important;
        }
    }
</style>
@endsection

@section('content')

@php
    $printLines = collect($lines)->filter(function ($l) { return $l->sold > 0; })->values();
    $canPrint = $payment && $receiving;
    $statusClass = $status === 'Paid in Full' ? 'success' : ($status === 'Partial Payment' ? 'warning' : 'secondary');
@endphp

<div class="card mb-3 no-print">
    <div class="card-header">
        <i class="fas fa-file-invoice-dollar mr-1"></i>
        Product Payment Form
    </div>
    <div class="card-body">
        <p class="text-muted mb-3">
            Pick the receiving record (delivery) of the supplier. The amount to pay is the sales of that delivery
            so far, at the selling price. You can pay it in parts until it is fully paid. When more of the
            products are sold, the amount to pay goes up.
        </p>

        <form method="GET" action="{{ route('product-payment.index') }}">
            <div class="form-row align-items-end">
                <div class="form-group col-md-9">
                    <label for="receiving_id">Receiving Record</label>
                    <select name="receiving_id" id="receiving_id" class="form-control" required>
                        <option value="">Select receiving record</option>
                        @foreach ($receivings as $record)
                            <option value="{{ $record->id }}" {{ $receiving && $receiving->id === $record->id ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::parse($record->received_date)->format('M d, Y') }}
                                - {{ optional($record->supplier)->name ?: '(no supplier)' }}
                                @if ($record->paper_ref) - Ref {{ $record->paper_ref }} @endif
                                - #{{ $record->id }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <button type="submit" class="btn btn-success btn-block">Load Record</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if ($receiving)
    <div class="card mb-3 no-print">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-money-bill-wave mr-1"></i> Amount to Pay</span>
            <span class="badge badge-{{ $statusClass }}">{{ $status }}</span>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <strong>Supplier:</strong> {{ optional($supplier)->name ?: '(no supplier)' }}
                <span class="text-muted ml-2">
                    Delivery of {{ \Carbon\Carbon::parse($receiving->received_date)->format('M d, Y') }}
                </span>
            </div>

            <div class="row mb-3">
                <div class="col-md-4 mb-2">
                    <div class="payment-metric">
                        <div class="payment-metric-label">Total Payable (sales so far)</div>
                        <div class="payment-metric-value">Php {{ number_format($payable, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="payment-metric">
                        <div class="payment-metric-label">Previous Payments</div>
                        <div class="payment-metric-value">Php {{ number_format($paid, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="payment-metric">
                        <div class="payment-metric-label">Balance to Pay</div>
                        <div class="payment-metric-value">Php {{ number_format(max($balance, 0), 2) }}</div>
                    </div>
                </div>
            </div>

            <div class="table-responsive mb-3">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Commodity</th>
                            <th>Unit</th>
                            <th class="text-right">Delivered</th>
                            <th class="text-right">Sold</th>
                            <th class="text-right">Price (Php)</th>
                            <th class="text-right">Sales (Php)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lines as $l)
                            <tr>
                                <td>{{ $l->name }}</td>
                                <td>{{ $l->unit }}</td>
                                <td class="text-right">{{ $l->delivered + 0 }}</td>
                                <td class="text-right">{{ $l->sold + 0 }}</td>
                                <td class="text-right">{{ number_format($l->price, 2) }}</td>
                                <td class="text-right">{{ number_format($l->amount, 2) }}</td>
                            </tr>
                        @endforeach
                        <tr class="table-secondary">
                            <th colspan="5" class="text-right">Total</th>
                            <th class="text-right">{{ number_format($payable, 2) }}</th>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if ($balance > 0)
                <form method="POST" action="{{ route('product-payment.receiving.pay', $receiving->id) }}" id="payment-form">
                    @csrf
                    <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="payment_amount">Amount to pay now (Php)</label>
                            <input type="number" step="0.01" min="0.01" max="{{ $balance }}" name="amount" id="payment_amount"
                                   class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" required>
                            @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">Up to Php {{ number_format($balance, 2) }}</small>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="payment_date">Date</label>
                            <input type="date" name="date" id="payment_date" class="form-control @error('date') is-invalid @enderror"
                                   value="{{ old('date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                            @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-group col-md-3">
                            <label for="payment_method">Method</label>
                            <select name="method" id="payment_method" class="form-control" required>
                                <option value="cash" {{ old('method', 'cash') === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="gcash" {{ old('method') === 'gcash' ? 'selected' : '' }}>GCash</option>
                                <option value="bank_transfer" {{ old('method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="received_by">Payment received by</label>
                            <input type="text" name="received_by" id="received_by" maxlength="150"
                                   class="form-control @error('received_by') is-invalid @enderror" value="{{ old('received_by') }}" required>
                            @error('received_by') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="reference_no">Reference no. <span class="text-muted small">(optional)</span></label>
                            <input type="text" name="reference_no" id="reference_no" maxlength="100" class="form-control" value="{{ old('reference_no') }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label>&nbsp;</label>
                            <div>
                                <button type="button" class="btn btn-outline-secondary" id="pay-all">Pay full balance</button>
                                <button type="submit" class="btn btn-success" id="save-payment-button">Save Payment</button>
                            </div>
                        </div>
                    </div>
                </form>
            @elseif ($payable > 0)
                <div class="alert alert-success mb-0">Fully paid for the sales so far. If more products are sold, the balance will show here.</div>
            @else
                <div class="alert alert-info mb-0">Nothing to pay yet. The balance shows here once products from this delivery are sold.</div>
            @endif
        </div>
    </div>

    <div class="card mb-3 no-print">
        <div class="card-header"><i class="fas fa-history mr-1"></i> Payment History</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Date</th><th class="text-right">Amount Paid</th><th>Method</th><th>Received By</th><th>Reference</th><th>Status</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $record)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($record->date)->format('M d, Y') }}</td>
                                <td class="text-right">{{ number_format((float) $record->amount, 2) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $record->method)) }}</td>
                                <td>{{ $record->received_by }}</td>
                                <td>{{ $record->reference_no }}</td>
                                <td>
                                    @if ($record->voided_at)
                                        <span class="badge badge-danger">Voided</span>
                                        <small class="d-block text-muted">{{ $record->void_reason }}</small>
                                    @else
                                        <span class="badge badge-success">Recorded</span>
                                    @endif
                                </td>
                                <td>
                                    @if (!$record->voided_at)
                                        <a href="{{ route('product-payment.index', ['receiving_id' => $receiving->id, 'payment_id' => $record->id]) }}"
                                           class="btn btn-sm btn-outline-success">View Form</a>
                                        <form method="POST" action="{{ route('product-payment.receiving.void', $record->id) }}" class="mt-2">
                                            @csrf
                                            <input type="text" name="void_reason" class="form-control form-control-sm mb-1" maxlength="200" placeholder="Reason for voiding" required>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Void this payment?')">Void</button>
                                        </form>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

<div class="card mb-3 no-print">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <strong>Product Payment Form Preview</strong>
            <div class="small text-muted">
                @if ($canPrint)
                    Payment #{{ $payment->id }} - Php {{ number_format((float) $payment->amount, 2) }}
                @else
                    Save a payment, or click View Form on a payment, before printing.
                @endif
            </div>
        </div>
        <button type="button" class="btn btn-success" onclick="window.print()" {{ !$canPrint ? 'disabled' : '' }}>
            <i class="fas fa-print mr-1"></i> Print Payment Form
        </button>
    </div>
</div>

{{-- =========================================
     ORIGINAL PRODUCT PAYMENT FORM

     NO PAYMENT BREAKDOWN
     NO PAYMENT STATUS
     NO ADDITIONAL PRINTED FIELDS
     ========================================= --}}

<div class="card mb-4 payment-paper-card">

    <div class="card-body">

        <div class="paper original-payment-paper {{ !$canPrint ? 'is-draft' : '' }}">

            {{-- ORIGINAL LETTERHEAD --}}

            <div class="original-payment-header">

                @if (file_exists(public_path('images/da-logo.png')))

                    <img
                        src="{{ asset('images/da-logo.png') }}"
                        alt="Department of Agriculture"
                    >

                @endif

                <div class="original-payment-heading">

                    Agribusiness and Marketing Assistance Division

                    <br>

                    ONE-STOP AGRIBUSINESS CENTER (OSA)

                    <h1 class="original-payment-title">

                        PRODUCT PAYMENT FORM

                    </h1>

                </div>

            </div>

            {{-- DATE OF DELIVERY --}}

            <div class="original-payment-line">

                <span class="original-payment-label">

                    DATE OF DELIVERY:

                </span>

                <span class="original-payment-value">

                    @if ($receiving)

                        {{ \Carbon\Carbon::parse(
                            $receiving->received_date
                        )->format('F d, Y') }}

                    @endif

                </span>

            </div>

            {{-- NAME OF ENTERPRISE/SUPPLIER --}}

            <div class="original-payment-line">

                <span class="original-payment-label">

                    NAME OF ENTERPRISE/SUPPLIER:

                </span>

                <span class="original-payment-value">

                    {{ optional($supplier)->name }}

                </span>

            </div>

            {{-- ADDRESS --}}

            <div class="original-payment-line">

                <span class="original-payment-label">

                    ADDRESS:

                </span>

                <span class="original-payment-value">

                    {{ optional($supplier)->address }}

                </span>

            </div>

            {{-- ORIGINAL COMMODITY TABLE --}}

            <table class="original-payment-table">

                <colgroup>

                    <col style="width:35%">

                    <col style="width:22%">

                    <col style="width:14%">

                    <col style="width:14%">

                    <col style="width:15%">

                </colgroup>

                <thead>

                    <tr>

                        <th>

                            COMMODITY/COMMODITIES

                        </th>

                        <th>

                            UNIT OF<br>
                            MEASUREMENT

                        </th>

                        <th>

                            VOLUME

                        </th>

                        <th>

                            PRICE<br>(Php)

                        </th>

                        <th>

                            TOTAL

                        </th>

                    </tr>

                </thead>

                <tbody>

                    @foreach ($printLines as $item)

                        <tr>

                            <td>

                                {{ $item->name }}

                            </td>

                            <td class="payment-center">

                                {{ $item->unit }}

                            </td>

                            <td class="payment-center">

                                {{ $item->sold + 0 }}

                            </td>

                            <td class="payment-number">

                                {{ number_format(
                                    (float) $item->price,
                                    2
                                ) }}

                            </td>

                            <td class="payment-number">

                                {{ number_format(
                                    (float) $item->amount,
                                    2
                                ) }}

                            </td>

                        </tr>

                    @endforeach

                    {{-- ORIGINAL BLANK ROWS --}}

                    @for ($i = $printLines->count(); $i < 9; $i++)

                        <tr>

                            <td>&nbsp;</td>

                            <td>&nbsp;</td>

                            <td>&nbsp;</td>

                            <td>&nbsp;</td>

                            <td>&nbsp;</td>

                        </tr>

                    @endfor

                    {{-- ORIGINAL TOTAL ROW --}}

                    <tr>

                        <td>&nbsp;</td>

                        <td>&nbsp;</td>

                        <td>&nbsp;</td>

                        <th>

                            TOTAL

                        </th>

                        <td class="payment-number font-weight-bold">

                            @if ($receiving)

                                {{ number_format(
                                    $payable,
                                    2
                                ) }}

                            @endif

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- ORIGINAL SUPPLIER SIGNATURE --}}

            <div class="original-payment-signature original-supplier-signature">

                <div class="original-payment-signature-line">

                    {{ optional($supplier)->name }}

                </div>

                <div class="original-payment-signature-caption">

                    Signature over printed name of supplier

                </div>

            </div>

            {{-- ORIGINAL AMAD STAFF SIGNATURE --}}

            <div class="original-payment-signature original-staff-signature">

                <div class="original-payment-signature-line">

                    {{ $payment
                        ? optional($payment->user)->name
                        : '' }}

                </div>

                <div class="original-payment-signature-caption">

                    Name and signature of AMAD staff

                </div>

            </div>

            {{-- ORIGINAL PAYMENT ACKNOWLEDGMENT --}}

            <div class="original-payment-acknowledgment">

                <div class="original-payment-line">

                    <span>

                        Payment received by:

                    </span>

                    <span class="original-payment-value">

                        {{ $payment
                            ? $payment->received_by
                            : '' }}

                    </span>

                </div>

                <div class="original-payment-line">

                    <span>

                        Amount received (Php):

                    </span>

                    <span class="original-payment-value">

                        {{ $payment
                            ? number_format(
                                (float) $payment->amount,
                                2
                            )
                            : '' }}

                    </span>

                </div>

                <div class="original-payment-line">

                    <span>

                        Date received:

                    </span>

                    <span class="original-payment-value">

                        @if ($payment)

                            {{ \Carbon\Carbon::parse(
                                $payment->date
                            )->format('F d, Y') }}

                        @endif

                    </span>

                </div>

            </div>

            {{-- ORIGINAL DOCUMENT CODE --}}

            <div class="original-payment-document-code">

                {{-- Insert the verified official form code here. --}}

            </div>

        </div>

        <div class="payment-draft-notice">

            Select a saved payment and its verified receiving
            record before printing the official form.

        </div>

    </div>

</div>


@if ($receiving && $balance > 0)
<script>
    (function () {
        var all = document.getElementById('pay-all');
        var amount = document.getElementById('payment_amount');
        if (all && amount) {
            all.addEventListener('click', function () { amount.value = '{{ number_format($balance, 2, '.', '') }}'; });
        }
    })();
</script>
@endif

@endsection
