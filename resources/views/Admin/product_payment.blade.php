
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

@include('Admin.partials.paper_style')

<div class="no-print">
    @include('Admin.partials.messages')
</div>

@php

    $receiving = $receiving ?? null;
    $sale = $sale ?? null;
    $settlement = $settlement ?? null;
    $payment = $payment ?? null;

    $supplier = $settlement
        ? $settlement->supplier
        : ($receiving ? $receiving->supplier : null);

    $totalPayable = $settlement
        ? (float) $settlement->payable_amount
        : 0;

    $totalPaid = $settlement
        ? $settlement->paidAmount()
        : 0;

    $outstanding = $settlement
        ? $settlement->balance()
        : 0;

    $status = $settlement
        ? $settlement->paymentStatus()
        : 'Not yet recorded';

    $statusClass = 'secondary';

    if ($status === 'Paid in Full') {
        $statusClass = 'success';
    } elseif ($status === 'Partial Payment') {
        $statusClass = 'warning';
    }

    $items = $receiving
        ? $receiving->items
        : collect();

    $selectedReceivingId = $receiving
        ? $receiving->id
        : null;

    $deliveryTotal = $receiving
        ? round((float) $items->sum('total'), 2)
        : 0;

    $canPrint = $payment &&
        $receiving &&
        $settlement &&
        !$payment->voided_at &&
        (int) $receiving->supplier_id ===
            (int) $settlement->supplier_id;

@endphp

{{-- =========================================
     SELECT RECEIVING AND SALES RECORD
     SCREEN ONLY
     ========================================= --}}

<div class="card mb-3 no-print">

    <div class="card-header">

        <i class="fas fa-file-invoice-dollar mr-1"></i>

        Product Payment Form

    </div>

    <div class="card-body">

        <p class="small text-muted mb-3">

            Select the receiving and sales records to prepare
            the supplier payment form.

        </p>

        <form method="GET"
              action="{{ route('product-payment.index') }}">

            <div class="form-row align-items-end">

                <div class="form-group col-md-5">

                    <label for="receiving_id">

                        Receiving Record

                    </label>

                    <select name="receiving_id"
                            id="receiving_id"
                            class="form-control">

                        <option value="">

                            Select receiving record

                        </option>

                        @foreach ($receivings as $record)

                            <option
                                value="{{ $record->id }}"
                                {{ $receiving && (int) $receiving->id === (int) $record->id ? 'selected' : '' }}
                            >

                                {{ \Carbon\Carbon::parse(
                                    $record->received_date
                                )->format('M d, Y') }}

                                -

                                {{ optional($record->supplier)->name ?: 'Unknown Supplier' }}

                                -

                                {{ $record->paper_ref ?: 'Receiving #' . $record->id }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="form-group col-md-5">

                    <label for="sale_id">

                        Sales Record

                    </label>

                    <select name="sale_id"
                            id="sale_id"
                            class="form-control">

                        <option value="">

                            Select sales record

                        </option>

                        @foreach ($sales as $record)

                            <option
                                value="{{ $record->id }}"
                                {{ $sale && (int) $sale->id === (int) $record->id ? 'selected' : '' }}
                            >

                                {{ \Carbon\Carbon::parse(
                                    $record->sale_date
                                )->format('M d, Y') }}

                                -

                                {{ $record->paper_ref ?: 'Sale #' . $record->id }}

                                -

                                Php {{ number_format(
                                    (float) $record->total,
                                    2
                                ) }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="form-group col-md-2">

                    <button
                        type="submit"
                        class="btn btn-success btn-block"
                    >

                        Load Record

                    </button>

                </div>

            </div>

        </form>

        @if ($settlements->count() > 0)

            <form method="GET"
                  action="{{ route('product-payment.index') }}">

                <input
                    type="hidden"
                    name="receiving_id"
                    value="{{ $selectedReceivingId }}"
                >

                <div class="form-row align-items-end">

                    <div class="form-group col-md-9 mb-md-0">

                        <label for="settlement_id">

                            Existing Supplier Payable

                        </label>

                        <select
                            name="settlement_id"
                            id="settlement_id"
                            class="form-control"
                            required
                        >

                            <option value="">

                                Select supplier payable

                            </option>

                            @foreach ($settlements as $record)

                                <option
                                    value="{{ $record->id }}"
                                    {{ $settlement && (int) $settlement->id === (int) $record->id ? 'selected' : '' }}
                                >

                                    {{ optional($record->supplier)->name }}

                                    -

                                    Sale #{{ $record->sale_id }}

                                    -

                                    Balance: Php {{ number_format(
                                        $record->balance(),
                                        2
                                    ) }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="form-group col-md-3 mb-md-0">

                        <button
                            type="submit"
                            class="btn btn-success"
                        >

                            Load Payment

                        </button>

                        <a
                            href="{{ route('product-payment.index') }}"
                            class="btn btn-outline-secondary"
                        >

                            Clear

                        </a>

                    </div>

                </div>

            </form>

        @endif

    </div>

</div>

{{-- =========================================
     REGISTER SUPPLIER PAYABLE
     SCREEN ONLY
     ========================================= --}}

@if (!$settlement && $sale)

    <div class="card mb-3 no-print">

        <div class="card-header">

            Supplier Payable Information

        </div>

        <div class="card-body">

            <form
                method="POST"
                action="{{ route('product-payment.settlement') }}"
            >

                @csrf

                <input
                    type="hidden"
                    name="sale_id"
                    value="{{ $sale->id }}"
                >

                <input
                    type="hidden"
                    name="receiving_id"
                    value="{{ $selectedReceivingId }}"
                >

                <div class="form-row">

                    <div class="form-group col-md-4">

                        <label for="supplier_id">

                            Supplier Name

                        </label>

                        <select
                            name="supplier_id"
                            id="supplier_id"
                            class="form-control"
                            required
                        >

                            <option value="">

                                Select supplier

                            </option>

                            @foreach ($suppliers as $record)

                                @if (!$receiving || (int) $receiving->supplier_id === (int) $record->id)

                                    <option
                                        value="{{ $record->id }}"
                                        {{ (string) old('supplier_id', $receiving ? $receiving->supplier_id : '') === (string) $record->id ? 'selected' : '' }}
                                    >

                                        {{ $record->name }}

                                    </option>

                                @endif

                            @endforeach

                        </select>

                    </div>

                    <div class="form-group col-md-4">

                        <label for="payable_amount">

                            Verified Payable Amount (Php)

                        </label>

                        <input
                            type="number"
                            name="payable_amount"
                            id="payable_amount"
                            class="form-control"
                            min="0.01"
                            step="0.01"
                            value="{{ old('payable_amount') }}"
                            required
                        >

                    </div>

                    <div class="form-group col-md-4">

                        <label for="document_ref">

                            Supporting Document Reference

                        </label>

                        <input
                            type="text"
                            name="document_ref"
                            id="document_ref"
                            class="form-control"
                            maxlength="150"
                            value="{{ old('document_ref') }}"
                            required
                        >

                    </div>

                </div>

                <div class="form-check mb-3">

                    <input
                        type="checkbox"
                        name="confirmed"
                        value="1"
                        id="confirmed"
                        class="form-check-input"
                        required
                    >

                    <label
                        for="confirmed"
                        class="form-check-label"
                    >

                        I have verified the supplier payable
                        and checked that it has not already
                        been recorded or paid.

                    </label>

                </div>

                <button
                    type="submit"
                    class="btn btn-success"
                >

                    Save Supplier Payable

                </button>

                <p class="small text-muted mt-2 mb-0">

                    Enter the actual verified amount payable to
                    the supplier. The entire delivery amount
                    may not yet be payable for consignment products.

                </p>

            </form>

        </div>

    </div>

@endif

{{-- =========================================
     PARTIAL OR FULL PAYMENT
     SCREEN ONLY
     ========================================= --}}

@if ($settlement)

    <div class="card mb-3 no-print">

        <div class="card-header d-flex justify-content-between align-items-center">

            <span>

                <i class="fas fa-money-bill-wave mr-1"></i>

                Payment Details

            </span>

            <span class="badge badge-{{ $statusClass }}">

                {{ $status }}

            </span>

        </div>

        <div class="card-body">

            <div class="mb-3">

                <strong>Supplier:</strong>

                {{ optional($settlement->supplier)->name }}

            </div>

            <div class="row mb-3">

                <div class="col-md-4 mb-2">

                    <div class="payment-metric">

                        <div class="payment-metric-label">

                            Total Payable

                        </div>

                        <div class="payment-metric-value">

                            Php {{ number_format(
                                $totalPayable,
                                2
                            ) }}

                        </div>

                    </div>

                </div>

                <div class="col-md-4 mb-2">

                    <div class="payment-metric">

                        <div class="payment-metric-label">

                            Previous Payments

                        </div>

                        <div class="payment-metric-value">

                            Php {{ number_format(
                                $totalPaid,
                                2
                            ) }}

                        </div>

                    </div>

                </div>

                <div class="col-md-4 mb-2">

                    <div class="payment-metric">

                        <div class="payment-metric-label">

                            Outstanding Balance

                        </div>

                        <div class="payment-metric-value">

                            Php {{ number_format(
                                $outstanding,
                                2
                            ) }}

                        </div>

                    </div>

                </div>

            </div>

            @if ($outstanding > 0 && $receiving)

                <form
                    method="POST"
                    action="{{ route('product-payment.pay', $settlement->id) }}"
                    id="payment-form"
                >

                    @csrf

                    <input
                        type="hidden"
                        name="receiving_id"
                        value="{{ $selectedReceivingId }}"
                    >

                    <input
                        type="hidden"
                        name="request_key"
                        value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}"
                    >

                    <div class="form-row">

                        <div class="form-group col-md-4">

                            <label for="payment_type">

                                Payment Type

                            </label>

                            <select
                                name="payment_type"
                                id="payment_type"
                                class="form-control"
                            >

                                <option value="partial"
                                    {{ old('payment_type', 'partial') === 'partial' ? 'selected' : '' }}>

                                    Partial Payment

                                </option>

                                <option value="full"
                                    {{ old('payment_type') === 'full' ? 'selected' : '' }}>

                                    Full Payment

                                </option>

                            </select>

                        </div>

                        <div class="form-group col-md-4">

                            <label for="payment_amount">

                                Amount Paid (Php)

                            </label>

                            <input
                                type="number"
                                name="amount"
                                id="payment_amount"
                                class="form-control"
                                min="0.01"
                                step="0.01"
                                max="{{ number_format($outstanding, 2, '.', '') }}"
                                value="{{ old('amount') }}"
                                required
                            >

                        </div>

                        <div class="form-group col-md-4">

                            <label for="payment_date">

                                Date Received

                            </label>

                            <input
                                type="date"
                                name="date"
                                id="payment_date"
                                class="form-control"
                                min="{{ substr($settlement->sale->sale_date, 0, 10) }}"
                                max="{{ now()->format('Y-m-d') }}"
                                value="{{ old('date', now()->format('Y-m-d')) }}"
                                required
                            >

                        </div>

                    </div>

                    <div class="form-row">

                        <div class="form-group col-md-4">

                            <label for="received_by">

                                Payment Received By

                            </label>

                            <input
                                type="text"
                                name="received_by"
                                id="received_by"
                                class="form-control"
                                maxlength="150"
                                value="{{ old('received_by') }}"
                                required
                            >

                        </div>

                        <div class="form-group col-md-4">

                            <label for="payment_method">

                                Payment Method

                            </label>

                            <select
                                name="method"
                                id="payment_method"
                                class="form-control"
                                required
                            >

                                <option value="cash"
                                    {{ old('method', 'cash') === 'cash' ? 'selected' : '' }}>

                                    Cash

                                </option>

                                <option value="gcash"
                                    {{ old('method') === 'gcash' ? 'selected' : '' }}>

                                    GCash

                                </option>

                                <option value="bank_transfer"
                                    {{ old('method') === 'bank_transfer' ? 'selected' : '' }}>

                                    Bank Transfer

                                </option>

                            </select>

                        </div>

                        <div class="form-group col-md-4">

                            <label for="reference_no">

                                Payment Reference

                            </label>

                            <input
                                type="text"
                                name="reference_no"
                                id="reference_no"
                                class="form-control"
                                maxlength="100"
                                value="{{ old('reference_no') }}"
                                required
                            >

                        </div>

                    </div>

                    <div class="payment-balance-preview">

                        <div class="payment-metric-label">

                            Remaining Balance After Payment

                        </div>

                        <div
                            id="balance-preview"
                            class="payment-metric-value"
                        >

                            Php {{ number_format(
                                $outstanding,
                                2
                            ) }}

                        </div>

                        <small id="status-preview">

                            {{ $status }}

                        </small>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-success"
                        id="save-payment-button"
                    >

                        <i class="fas fa-save mr-1"></i>

                        Save Payment

                    </button>

                    <small class="d-block text-muted mt-2">

                        Record only the actual amount paid
                        to the supplier.

                    </small>

                </form>

            @elseif ($outstanding > 0)

                <div class="alert alert-warning mb-0">

                    Select the verified receiving record
                    before recording a payment.

                </div>

            @else

                <div class="alert alert-success mb-0">

                    This supplier payable has been fully paid.

                </div>

            @endif

        </div>

    </div>

@endif

{{-- =========================================
     PRINT CONTROLS
     SCREEN ONLY
     ========================================= --}}

<div class="card mb-3 no-print">

    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">

        <div>

            <strong>

                Product Payment Form Preview

            </strong>

            <div class="small text-muted">

                @if ($canPrint)

                    Payment #{{ $payment->id }}

                    -

                    Php {{ number_format(
                        (float) $payment->amount,
                        2
                    ) }}

                @else

                    Select or save a payment with its verified
                    receiving record before printing.

                @endif

            </div>

        </div>

        <button
            type="button"
            class="btn btn-success"
            onclick="window.print()"
            {{ !$canPrint ? 'disabled' : '' }}
        >

            <i class="fas fa-print mr-1"></i>

            Print Payment Form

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

                    @foreach ($items as $item)

                        <tr>

                            <td>

                                {{ optional($item->product)->name }}

                            </td>

                            <td class="payment-center">

                                {{ $item->unit }}

                            </td>

                            <td class="payment-center">

                                {{ $item->quantity + 0 }}

                            </td>

                            <td class="payment-number">

                                {{ number_format(
                                    (float) $item->unit_price,
                                    2
                                ) }}

                            </td>

                            <td class="payment-number">

                                {{ number_format(
                                    (float) $item->total,
                                    2
                                ) }}

                            </td>

                        </tr>

                    @endforeach

                    {{-- ORIGINAL BLANK ROWS --}}

                    @for ($i = $items->count(); $i < 9; $i++)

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
                                    $deliveryTotal,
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

{{-- =========================================
     PAYMENT HISTORY
     SCREEN ONLY
     ========================================= --}}

@if ($settlement)

    <div class="card mb-4 no-print">

        <div class="card-header">

            <i class="fas fa-history mr-1"></i>

            Payment History

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered mb-0">

                    <thead>

                        <tr>

                            <th>Date</th>

                            <th>Amount Paid</th>

                            <th>Method</th>

                            <th>Received By</th>

                            <th>Reference</th>

                            <th>Status</th>

                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($settlement->payments->sortByDesc('id') as $record)

                            <tr>

                                <td>

                                    {{ \Carbon\Carbon::parse(
                                        $record->date
                                    )->format('M d, Y') }}

                                </td>

                                <td>

                                    {{ number_format(
                                        (float) $record->amount,
                                        2
                                    ) }}

                                </td>

                                <td>

                                    {{ ucfirst(str_replace(
                                        '_',
                                        ' ',
                                        $record->method
                                    )) }}

                                </td>

                                <td>

                                    {{ $record->received_by }}

                                </td>

                                <td>

                                    {{ $record->reference_no }}

                                </td>

                                <td>

                                    @if ($record->voided_at)

                                        <span class="badge badge-danger">

                                            Voided

                                        </span>

                                        <small class="d-block text-muted">

                                            {{ $record->void_reason }}

                                        </small>

                                    @else

                                        <span class="badge badge-success">

                                            Recorded

                                        </span>

                                    @endif

                                </td>

                                <td>

                                    @if (!$record->voided_at)

                                        <a
                                            href="{{ route('product-payment.index', [
                                                'receiving_id' => $selectedReceivingId,
                                                'settlement_id' => $settlement->id,
                                                'payment_id' => $record->id
                                            ]) }}"
                                            class="btn btn-sm btn-outline-success"
                                        >

                                            View Form

                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('product-payment.void', $record->id) }}"
                                            class="mt-2"
                                        >

                                            @csrf

                                            <input
                                                type="hidden"
                                                name="receiving_id"
                                                value="{{ $selectedReceivingId }}"
                                            >

                                            <input
                                                type="text"
                                                name="void_reason"
                                                class="form-control form-control-sm mb-1"
                                                maxlength="200"
                                                placeholder="Reason for voiding"
                                                required
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('Void this payment?')"
                                            >

                                                Void

                                            </button>

                                        </form>

                                    @else

                                        -

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center text-muted"
                                >

                                    No payments recorded yet.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

@endif

{{-- =========================================
     AUTOMATIC PAYMENT COMPUTATION
     ========================================= --}}

@if ($settlement && $outstanding > 0 && $receiving)

<script>
(function () {

    'use strict';

    const balance = Math.round(
        Number(@json($outstanding)) * 100
    );

    const type = document.getElementById(
        'payment_type'
    );

    const amount = document.getElementById(
        'payment_amount'
    );

    const preview = document.getElementById(
        'balance-preview'
    );

    const status = document.getElementById(
        'status-preview'
    );

    const form = document.getElementById(
        'payment-form'
    );

    const saveButton = document.getElementById(
        'save-payment-button'
    );

    function money(cents) {

        return 'Php ' + (cents / 100).toLocaleString(
            'en-PH',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );

    }

    function updatePayment() {

        amount.setCustomValidity('');

        if (amount.value.trim() === '') {

            preview.textContent = money(balance);

            status.textContent = 'Enter payment amount';

            saveButton.disabled = true;

            return false;

        }

        const enteredAmount = Number(amount.value);

        const paid = Math.round(
            enteredAmount * 100
        );

        if (
            !Number.isFinite(enteredAmount) ||
            !amount.validity.valid ||
            paid <= 0 ||
            paid > balance
        ) {

            amount.setCustomValidity(
                'Enter a valid payment amount that does not exceed the outstanding balance.'
            );

            preview.textContent = 'Invalid amount';

            status.textContent = 'Check payment amount';

            saveButton.disabled = true;

            return false;

        }

        if (type.value === 'partial' && paid === balance) {

            amount.setCustomValidity(
                'Select Full Payment to pay the entire remaining balance.'
            );

            preview.textContent = money(0);

            status.textContent = 'Select Full Payment';

            saveButton.disabled = true;

            return false;

        }

        const remaining = balance - paid;

        preview.textContent = money(remaining);

        if (remaining === 0) {

            status.textContent = 'Paid in Full';

        } else {

            status.textContent = 'Partial Payment';

        }

        saveButton.disabled = false;

        return true;

    }

    function changePaymentType(clearPartialAmount) {

        if (type.value === 'full') {

            amount.value = (
                balance / 100
            ).toFixed(2);

            amount.readOnly = true;

        } else {

            amount.readOnly = false;

            if (clearPartialAmount) {

                amount.value = '';

            }

        }

        updatePayment();

    }

    type.addEventListener(
        'change',
        function () {

            changePaymentType(true);

        }
    );

    amount.addEventListener(
        'input',
        updatePayment
    );

    form.addEventListener(
        'submit',
        function (event) {

            if (!updatePayment() || !form.checkValidity()) {

                event.preventDefault();

                form.reportValidity();

                return;

            }

            if (!confirm(
                'Save this actual supplier payment?'
            )) {

                event.preventDefault();

                return;

            }

            saveButton.disabled = true;

            saveButton.textContent = 'Saving...';

        }
    );

    changePaymentType(false);

})();
</script>

@endif

@endsection
