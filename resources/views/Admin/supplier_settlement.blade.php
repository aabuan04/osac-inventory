
@extends('layouts.admin_master')

@section('content')

@include('Admin.partials.messages')

<div class="card mb-3">

    <div class="card-header">
        <i class="fas fa-hand-holding-usd mr-1"></i>
        Supplier Settlement
    </div>

    <div class="card-body">

        <div class="d-flex flex-wrap justify-content-between align-items-center">

            <div>

                <h5 class="mb-2">
                    Sale #{{ $sale->id }}
                </h5>

                <div class="small text-muted">

                    Sale Date:
                    {{ \Carbon\Carbon::parse($sale->sale_date)->format('M d, Y') }}

                    &middot;

                    Paper Reference:
                    {{ $sale->paper_ref ?: '-' }}

                </div>

                <div class="mt-2">

                    Total Sales Amount:

                    <strong>
                        Php {{ number_format($sale->total, 2) }}
                    </strong>

                </div>

            </div>

            <a href="{{ route('sale.show', $sale->id) }}"
               class="btn btn-outline-secondary">

                View Sales Form

            </a>

        </div>

    </div>

</div>

@if ($sale->status !== 'void')

<div class="card mb-3">

    <div class="card-header">
        New Supplier Settlement
    </div>

    <div class="card-body">

        <form method="POST"
              action="{{ route('supplier-settlement.store', $sale->id) }}">

            @csrf

            <div class="form-row">

                <div class="form-group col-md-4">

                    <label>Supplier Name</label>

                    <select name="supplier_id"
                            class="form-control"
                            required>

                        <option value="">Select supplier</option>

                        @foreach ($suppliers as $supplier)

                            <option value="{{ $supplier->id }}"
                                {{ (string) old('supplier_id') === (string) $supplier->id ? 'selected' : '' }}>

                                {{ $supplier->name }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="form-group col-md-4">

                    <label>Verified Supplier Payable (Php)</label>

                    <input type="number"
                           name="payable_amount"
                           class="form-control"
                           step="0.01"
                           min="0.01"
                           value="{{ old('payable_amount') }}"
                           required>

                </div>

                <div class="form-group col-md-4">

                    <label>Supporting Document Reference</label>

                    <input type="text"
                           name="document_ref"
                           class="form-control"
                           value="{{ old('document_ref') }}"
                           maxlength="150"
                           required>

                </div>

            </div>

            <div class="form-check mb-3">

                <input type="checkbox"
                       name="confirmed"
                       value="1"
                       id="confirmed"
                       class="form-check-input"
                       required>

                <label class="form-check-label" for="confirmed">

                    I have verified the supplier, actual payable amount,
                    and existing payment records.

                </label>

            </div>

            <button type="submit" class="btn btn-success">

                Save Supplier Payable

            </button>

            <p class="small text-muted mt-2 mb-0">

                The supplier payable is manually verified.
                It is not automatically equal to the sales amount.
                Do not create another settlement for an existing payable.

            </p>

        </form>

    </div>

</div>

@endif

@forelse ($settlements as $settlement)

    @php
        $paid = $settlement->paidAmount();
        $balance = $settlement->balance();
        $status = $settlement->paymentStatus();

        $statusClass = 'secondary';

        if ($status === 'Paid in Full') {
            $statusClass = 'success';
        } elseif ($status === 'Partial Payment') {
            $statusClass = 'warning';
        } elseif ($status === 'Voided') {
            $statusClass = 'danger';
        }
    @endphp

    <div class="card mb-3">

        <div class="card-header d-flex justify-content-between align-items-center">

            <strong>
                {{ optional($settlement->supplier)->name ?: 'Unknown Supplier' }}
            </strong>

            <span class="badge badge-{{ $statusClass }}">
                {{ $status }}
            </span>

        </div>

        <div class="card-body">

            <div class="small text-muted mb-3">

                Settlement #{{ $settlement->id }}

                &middot;

                Reference: {{ $settlement->document_ref }}

            </div>

            @if ($settlement->voided_at)

                <div class="alert alert-danger">

                    Voided: {{ $settlement->void_reason }}

                </div>

            @endif

            <div class="row mb-3">

                <div class="col-md-4 mb-2">

                    <div class="border rounded p-3">

                        <div class="small text-muted">
                            Total Payable
                        </div>

                        <h5 class="mb-0">

                            Php {{ number_format($settlement->payable_amount, 2) }}

                        </h5>

                    </div>

                </div>

                <div class="col-md-4 mb-2">

                    <div class="border rounded p-3">

                        <div class="small text-muted">
                            Total Paid
                        </div>

                        <h5 class="mb-0">

                            Php {{ number_format($paid, 2) }}

                        </h5>

                    </div>

                </div>

                <div class="col-md-4 mb-2">

                    <div class="border rounded p-3">

                        <div class="small text-muted">
                            Remaining Balance
                        </div>

                        <h5 class="mb-0">

                            Php {{ number_format($balance, 2) }}

                        </h5>

                    </div>

                </div>

            </div>

            @if (!$settlement->voided_at && $sale->status !== 'void' && $balance > 0)

                <h6>Record Supplier Payment</h6>

                <form method="POST"
                      action="{{ route('supplier-settlement.pay', $settlement->id) }}"
                      class="supplier-payment-form"
                      data-balance="{{ $balance }}">

                    @csrf

                    <input type="hidden"
                           name="request_key"
                           value="{{ \Illuminate\Support\Str::uuid() }}">

                    <div class="form-row">

                        <div class="form-group col-md-3">

                            <label>Payment Type</label>

                            <select class="form-control payment-type">

                                <option value="partial">
                                    Partial Payment
                                </option>

                                <option value="full">
                                    Full Payment
                                </option>

                            </select>

                        </div>

                        <div class="form-group col-md-3">

                            <label>Amount Paid (Php)</label>

                            <input type="number"
                                   name="amount"
                                   class="form-control payment-amount"
                                   step="0.01"
                                   min="0.01"
                                   max="{{ $balance }}"
                                   required>

                        </div>

                        <div class="form-group col-md-3">

                            <label>Payment Date</label>

                            <input type="date"
                                   name="date"
                                   class="form-control"
                                   min="{{ substr($sale->sale_date, 0, 10) }}"
                                   max="{{ now()->format('Y-m-d') }}"
                                   value="{{ now()->format('Y-m-d') }}"
                                   required>

                        </div>

                        <div class="form-group col-md-3">

                            <label>Payment Method</label>

                            <select name="method"
                                    class="form-control"
                                    required>

                                <option value="cash">Cash</option>

                                <option value="gcash">GCash</option>

                                <option value="bank_transfer">
                                    Bank Transfer
                                </option>

                            </select>

                        </div>

                    </div>

                    <div class="form-row">

                        <div class="form-group col-md-6">

                            <label>Payment Received By</label>

                            <input type="text"
                                   name="received_by"
                                   class="form-control"
                                   maxlength="150"
                                   required>

                        </div>

                        <div class="form-group col-md-6">

                            <label>Payment Reference</label>

                            <input type="text"
                                   name="reference_no"
                                   class="form-control"
                                   maxlength="100"
                                   required>

                        </div>

                    </div>

                    <div class="mb-3">

                        Remaining Balance After Payment:

                        <strong class="payment-preview">

                            Php {{ number_format($balance, 2) }}

                        </strong>

                    </div>

                    <button type="submit" class="btn btn-success">

                        Save Supplier Payment

                    </button>

                </form>

                <hr>

            @endif

            <h6>Payment History</h6>

            <div class="table-responsive">

                <table class="table table-bordered table-sm mb-0">

                    <thead>

                        <tr>

                            <th>Date</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Received By</th>
                            <th>Reference</th>
                            <th>Status</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($settlement->payments->sortByDesc('id') as $payment)

                            <tr>

                                <td>

                                    {{ \Carbon\Carbon::parse($payment->date)->format('M d, Y') }}

                                </td>

                                <td>

                                    {{ number_format($payment->amount, 2) }}

                                </td>

                                <td>

                                    {{ ucfirst(str_replace('_', ' ', $payment->method)) }}

                                </td>

                                <td>{{ $payment->received_by }}</td>

                                <td>{{ $payment->reference_no }}</td>

                                <td>

                                    @if ($payment->voided_at)

                                        <span class="badge badge-danger">
                                            Voided
                                        </span>

                                        <small class="d-block">
                                            {{ $payment->void_reason }}
                                        </small>

                                    @else

                                        <span class="badge badge-success">
                                            Recorded
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    @if (!$payment->voided_at)

                                        <a href="{{ route('supplier-settlement.print', $payment->id) }}"
                                           class="btn btn-sm btn-outline-success">

                                            Print

                                        </a>

                                        <form method="POST"
                                              action="{{ route('supplier-settlement.payment-void', $payment->id) }}"
                                              class="mt-2">

                                            @csrf

                                            <input type="text"
                                                   name="void_reason"
                                                   class="form-control form-control-sm mb-1"
                                                   placeholder="Reason for voiding"
                                                   maxlength="200"
                                                   required>

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger">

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

                                <td colspan="7"
                                    class="text-center text-muted">

                                    No supplier payments recorded.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            @if (!$settlement->voided_at && $paid == 0)

                <form method="POST"
                      class="mt-3"
                      action="{{ route('supplier-settlement.void', $settlement->id) }}">

                    @csrf

                    <div class="form-row align-items-center">

                        <div class="col-md-8 mb-2">

                            <input type="text"
                                   name="void_reason"
                                   class="form-control form-control-sm"
                                   placeholder="Reason for voiding settlement"
                                   maxlength="200"
                                   required>

                        </div>

                        <div class="col-md-4 mb-2">

                            <button class="btn btn-sm btn-outline-danger">

                                Void Settlement

                            </button>

                        </div>

                    </div>

                </form>

            @endif

        </div>

    </div>

@empty

    <div class="card">

        <div class="card-body text-center text-muted">

            No supplier settlement has been recorded for this sale.

        </div>

    </div>

@endforelse

<script>
document.querySelectorAll('.supplier-payment-form').forEach(function(form) {

    const balance = Math.round(Number(form.dataset.balance) * 100);

    const type = form.querySelector('.payment-type');

    const amount = form.querySelector('.payment-amount');

    const preview = form.querySelector('.payment-preview');

    function updatePreview() {

        const payment = Math.round(Number(amount.value || 0) * 100);

        if (!Number.isFinite(payment) || payment < 0 || payment > balance) {

            amount.setCustomValidity(
                'Payment cannot exceed the remaining balance.'
            );

            preview.textContent = 'Invalid amount';

            return;
        }

        amount.setCustomValidity('');

        preview.textContent = 'Php ' + (
            (balance - payment) / 100
        ).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    type.addEventListener('change', function() {

        if (type.value === 'full') {

            amount.value = (balance / 100).toFixed(2);

            amount.readOnly = true;

        } else {

            amount.readOnly = false;

            amount.value = '';
        }

        updatePreview();
    });

    amount.addEventListener('input', updatePreview);

    form.addEventListener('submit', function(event) {

        updatePreview();

        if (!form.checkValidity()) {

            event.preventDefault();

            form.reportValidity();

            return;
        }

        const button = form.querySelector('button[type="submit"]');

        button.disabled = true;

        button.textContent = 'Saving...';
    });

    updatePreview();
});
</script>

@endsection
