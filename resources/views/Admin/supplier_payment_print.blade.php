@extends('layouts.admin_master')

@section('own_letterhead', '1')

@section('content')

@include('Admin.partials.paper_style')

<div class="no-print mb-3">

    <button type="button"
            class="btn btn-success"
            onclick="window.print()">

        <i class="fas fa-print mr-1"></i>

        Print Payment Form

    </button>

    <a href="{{ route('product-payment.index', ['settlement_id' => $settlement->id]) }}"
       class="btn btn-outline-secondary">

        Payment History

    </a>

</div>

<div class="card mb-4">

    <div class="card-body">

        <div class="paper">

            <div class="paper-head mb-3"
                 style="justify-content:center">

                @if (file_exists(public_path('images/da-logo.png')))

                    <img src="{{ asset('images/da-logo.png') }}"
                         alt="DA Logo"
                         style="margin-right:14px">

                @endif

                <div class="text-center">

                    Agribusiness and Marketing Assistance Division

                    <br>

                    ONE-STOP AGRIBUSINESS CENTER (OSAC)

                    <h5 class="mt-3 mb-0">

                        <b>PRODUCT PAYMENT FORM</b>

                    </h5>

                </div>

            </div>

            <div class="paper-line">

                <b>Name of Enterprise/Supplier:</b>

                <span>

                    {{ optional($payment->supplier)->name }}

                </span>

            </div>

            <div class="paper-line">

                <b>Address:</b>

                <span>

                    {{ optional($payment->supplier)->address }}

                </span>

            </div>

            <div class="paper-line">

                <b>Sales Reference:</b>

                <span>

                    {{ $settlement->sale->paper_ref ?: 'Sale #' . $settlement->sale_id }}

                </span>

            </div>

            <div class="paper-line">

                <b>Supporting Document:</b>

                <span>

                    {{ $settlement->document_ref }}

                </span>

            </div>

            <table>

                <thead>

                    <tr>

                        <th>DESCRIPTION</th>

                        <th style="width:35%">

                            AMOUNT (Php)

                        </th>

                    </tr>

                </thead>

                <tbody>

                    <tr>

                        <td>Total Verified Supplier Payable</td>

                        <td class="text-right">

                            {{ number_format($settlement->payable_amount, 2) }}

                        </td>

                    </tr>

                    <tr>

                        <td>Less: Previous Payments</td>

                        <td class="text-right">

                            {{ number_format($previousPaid, 2) }}

                        </td>

                    </tr>

                    <tr>

                        <td>Balance Before Payment</td>

                        <td class="text-right">

                            {{ number_format($settlement->payable_amount - $previousPaid, 2) }}

                        </td>

                    </tr>

                    <tr>

                        <td>

                            <b>Current Payment</b>

                        </td>

                        <td class="text-right">

                            <b>

                                {{ number_format($payment->amount, 2) }}

                            </b>

                        </td>

                    </tr>

                    <tr>

                        <td>

                            <b>Remaining Balance</b>

                        </td>

                        <td class="text-right">

                            <b>

                                {{ number_format($remaining, 2) }}

                            </b>

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="mt-3">

                <b>Payment Status:</b>

                {{ $remaining <= 0
                    ? 'PAID IN FULL'
                    : 'PARTIAL PAYMENT' }}

            </div>

            <div class="small mt-2">

                This balance reflects active payments through
                this payment's recording sequence.

            </div>

            <div class="row mt-5 mb-4">

                <div class="col-6">

                    <div class="text-center"
                         style="border-bottom:1px solid #000;min-height:25px">

                        {{ optional($payment->supplier)->name }}

                    </div>

                    <div class="text-center small">

                        Signature over printed name of supplier

                    </div>

                </div>

                <div class="col-6">

                    <div class="text-center"
                         style="border-bottom:1px solid #000;min-height:25px">

                        {{ optional($payment->user)->name }}

                    </div>

                    <div class="text-center small">

                        Name and signature of AMAD staff

                    </div>

                </div>

            </div>

            <div class="paper-line">

                <b>Payment received by:</b>

                <span>{{ $payment->received_by }}</span>

            </div>

            <div class="paper-line">

                <b>Amount received (Php):</b>

                <span>

                    {{ number_format($payment->amount, 2) }}

                </span>

            </div>

            <div class="paper-line">

                <b>Date received:</b>

                <span>

                    {{ \Carbon\Carbon::parse($payment->date)->format('F d, Y') }}

                </span>

            </div>

            <div class="paper-line">

                <b>Payment Method:</b>

                <span>

                    {{ ucfirst(str_replace('_', ' ', $payment->method)) }}

                </span>

            </div>

            <div class="paper-line">

                <b>Payment Reference:</b>

                <span>{{ $payment->reference_no }}</span>

            </div>

        </div>

    </div>

</div>

@endsection