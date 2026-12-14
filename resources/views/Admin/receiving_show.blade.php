@extends('layouts.admin_master')
@section('own_letterhead', '1')
@section('content')
@include('Admin.partials.paper_style')

<div class="no-print mb-3">
    <button class="btn btn-success" onclick="window.print()">Print</button>
    <a href="{{ route('receiving.index') }}" class="btn btn-secondary">Back</a>
    <a href="{{ route('receiving.create') }}" class="btn btn-outline-success">+ New Receiving</a>
    @if ($receiving->status != 'void')
        <a href="{{ route('receiving.edit', $receiving->id) }}" class="btn btn-info">Edit Receiving</a>
    @endif
</div>

<div class="text-muted small mb-3 no-print">
    Paper Ref: <b>{{ $receiving->paper_ref ?: '-' }}</b> &middot;
    Encoded by: {{ $receiving->created_by ? (optional($receiving->creator)->name ?: '(deleted account)') : '-' }}
    @if ($receiving->created_at)
        &middot; {{ $receiving->created_at->format('M d, Y h:i A') }}
    @endif
</div>

@include('Admin.partials.messages')

@if ($receiving->status == 'void')
    <div class="alert alert-danger">
        <b>VOID</b>: This receiving has been cancelled
        @if ($receiving->voided_at)
            on {{ \Carbon\Carbon::parse($receiving->voided_at)->format('M d, Y h:i A') }}.
        @endif
        <br>Voided by: {{ optional($receiving->voider)->name ?: '-' }}
        <br>Reason: {{ $receiving->void_reason }}
    </div>
@else
    <div class="card mb-3 no-print">
        <div class="card-body">
            <form method="POST" action="{{ route('receiving.void', $receiving->id) }}" class="form-inline"
                  data-action-type="confirm" data-action-title="Void this receiving?"
                  data-action-message="The received quantities will be taken out of stock.">
                @csrf
                <label class="mr-2">Reason for voiding</label>
                <input type="text" name="void_reason" class="form-control mr-2" style="min-width:300px" maxlength="200" required>
                <button type="submit" class="btn btn-outline-danger">Void Receiving</button>
            </form>
        </div>
    </div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <div class="paper">
            <div class="paper-head mb-2" style="justify-content:center">
                @if (file_exists(public_path('images/da-logo.png')))
                    <img src="{{ asset('images/da-logo.png') }}" alt="DA logo" style="margin-right:14px">
                @endif
                <div class="text-center">
                    Agribusiness and Marketing Assistance Division<br>
                    ONE-STOP AGRIBUSINESS CENTER (OSAC)
                    <h5 class="mt-3 mb-0"><b>PRODUCT RECEIVING FORM</b></h5>
                </div>
            </div>

            <div class="paper-line ml-auto" style="width:300px"><b>Date:</b><span>{{ \Carbon\Carbon::parse($receiving->received_date)->format('F d, Y') }}</span></div>
            <div class="paper-line"><b>Name of Supplier :</b><span>{{ $receiving->supplier->name }}</span></div>
            <div class="paper-line"><b>Address :</b><span>{{ $receiving->supplier->address }}</span></div>
            <div class="paper-line"><b>Tel. / Mobile No :</b><span>{{ $receiving->supplier->contact_no }}</span></div>
            <div class="paper-line"><b>Name of Association/Cooperative :</b><span>{{ $receiving->supplier->association }}</span></div>

            <div class="d-flex justify-content-between mt-3">
                <div>Terms of Payment/Transaction Type (please check one):</div>
                <div>
                    <div class="mb-1"><span class="box">{{ $receiving->terms == 'consignment' ? 'X' : '' }}</span>Consignment</div>
                    <div><span class="box">{{ $receiving->terms == 'cod' ? 'X' : '' }}</span>Cash-on-Delivery (COD)</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width:13%">QUANTITY</th>
                        <th style="width:13%">UNIT OF MEASURE</th>
                        <th>PRODUCT NAME/DESCRIPTION</th>
                        <th style="width:12%">UNIT PRICE (Php)</th>
                        <th style="width:18%">TOTAL AMOUNT</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($receiving->items as $item)
                        <tr>
                            <td class="text-center">{{ $item->quantity + 0 }}</td>
                            <td class="text-center">{{ $item->unit }}</td>
                            <td>{{ $item->product->name }}</td>
                            <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-right">{{ number_format($item->total, 2) }}</td>
                        </tr>
                    @endforeach
                    @for ($i = $receiving->items->count(); $i < 20; $i++)
                        <tr><td></td><td></td><td></td><td></td><td></td></tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" style="text-align:right">TOTAL</th>
                        <th style="text-align:right">{{ number_format($receiving->items->sum('total'), 2) }}</th>
                    </tr>
                </tfoot>
            </table>

            @if ($receiving->notes)
                <p class="mt-2 mb-0"><b>Note:</b> {{ $receiving->notes }}</p>
            @endif

            <div class="row mt-3">
                <div class="col-6">
                    <b>Received from:</b>
                    <div class="sign">{{ $receiving->supplier->name }}<br><i>Signature Over Printed Name<br>(Supplier)</i></div>
                </div>
                <div class="col-6">
                    <b>Received by:</b>
                    <div class="sign">{{ $receiving->received_by }}<br><i>Signature Over Printed Name<br>(AMAD Staff)</i></div>
                </div>
            </div>

            <div class="small mt-4">FM-08 Rev.02 Eff. Date 09/25/24</div>
        </div>
    </div>
</div>
@endsection
