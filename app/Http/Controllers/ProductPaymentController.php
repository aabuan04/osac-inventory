<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Receiving;
use App\Services\ReceivingPayableService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierSettlement;
use Illuminate\Http\Request;

class ProductPaymentController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'receiving_id' => 'nullable|integer',
            'payment_id' => 'nullable|integer',
        ]);

        $service = app(ReceivingPayableService::class);

        $receivings = Receiving::with('supplier')
            ->where(function ($query) {
                $query->whereNull('status')->orWhere('status', '!=', 'void');
            })
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $receiving = null;
        $lines = [];
        $payable = $paid = $balance = 0;
        $status = '';
        $payments = collect();
        $payment = null;

        if ($request->filled('receiving_id')) {
            $receiving = Receiving::with(['supplier', 'items.product'])
                ->where(function ($query) {
                    $query->whereNull('status')->orWhere('status', '!=', 'void');
                })
                ->findOrFail($request->receiving_id);

            $lines = $service->lines($receiving);
            $payable = round(array_sum(array_map(function ($l) { return $l->amount; }, $lines)), 2);
            $paid = $service->paid($receiving);
            $balance = round($payable - $paid, 2);
            $status = $service->status($payable, $paid);

            $payments = SupplierPayment::with('user')
                ->where('receiving_id', $receiving->id)
                ->orderByDesc('id')
                ->get();

            if ($request->filled('payment_id')) {
                $payment = $payments->where('id', (int) $request->payment_id)->whereNull('voided_at')->first();
            }
        }

        $supplier = $receiving ? $receiving->supplier : null;

        return view('Admin.product_payment_sales', compact(
            'receivings', 'receiving', 'supplier', 'lines', 'payable', 'paid',
            'balance', 'status', 'payments', 'payment'
        ));
    }

    // Partial or full payment against what the supplier has earned so far from the sales of one delivery
    public function payReceiving(Request $request, $id)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:9999999999.99',
            'date' => 'required|date|before_or_equal:today',
            'method' => 'required|in:cash,gcash,bank_transfer',
            'received_by' => 'required|string|max:150',
            'reference_no' => 'nullable|string|max:100',
            'request_key' => 'required|string|max:100',
        ]);

        $paymentId = DB::transaction(function () use ($data, $id) {
            $receiving = Receiving::lockForUpdate()->with('items.product')->findOrFail($id);

            if ($receiving->status === 'void') {
                throw ValidationException::withMessages(['amount' => 'This receiving record is void.']);
            }

            if (!$receiving->supplier_id) {
                throw ValidationException::withMessages(['amount' => 'This receiving record has no supplier.']);
            }

            $duplicate = SupplierPayment::where('request_key', $data['request_key'])->first();
            if ($duplicate) {
                return $duplicate->id;
            }

            if (substr($data['date'], 0, 10) < substr($receiving->received_date, 0, 10)) {
                throw ValidationException::withMessages(['date' => 'Payment date cannot be earlier than the delivery date.']);
            }

            $service = app(ReceivingPayableService::class);
            $payable = $service->payable($receiving);
            $balance = round($payable - $service->paid($receiving), 2);
            $amount = round((float) $data['amount'], 2);

            if ($balance <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nothing to pay yet. The balance is Php 0.00.']);
            }

            if ($amount > $balance + 0.004) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot be more than the balance of Php ' . number_format($balance, 2) . '.',
                ]);
            }

            $payment = SupplierPayment::create([
                'supplier_id' => $receiving->supplier_id,
                'receiving_id' => $receiving->id,
                'date' => $data['date'],
                'amount' => $amount,
                'method' => $data['method'],
                'reference_no' => !empty($data['reference_no']) ? trim($data['reference_no']) : null,
                'received_by' => trim($data['received_by']),
                'request_key' => $data['request_key'],
                'notes' => 'Product Payment Form, Receiving #' . $receiving->id,
                'user_id' => auth()->id(),
            ]);

            AuditLog::record(
                'supplier_payment',
                $payment,
                ['balance' => $balance],
                ['amount' => $amount, 'balance' => round($balance - $amount, 2), 'method' => $payment->method]
            );

            return $payment->id;
        });

        return redirect()
            ->route('product-payment.index', ['receiving_id' => $id, 'payment_id' => $paymentId])
            ->with('success', 'Supplier payment recorded.');
    }

    public function voidReceivingPayment(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        $payment = DB::transaction(function () use ($request, $id) {
            $payment = SupplierPayment::whereNotNull('receiving_id')->lockForUpdate()->findOrFail($id);

            if (!$payment->voided_at) {
                $old = $payment->toArray();
                $payment->markVoid($request->void_reason);
                AuditLog::record('supplier_payment_void', $payment, $old, null, $request->void_reason);
            }

            return $payment;
        });

        return redirect()
            ->route('product-payment.index', ['receiving_id' => $payment->receiving_id])
            ->with('success', 'Payment voided. The balance is updated.');
    }

    private function validateReceivingReference(
        Request $request,
        $supplierId
    ) {
        $request->validate([
            'receiving_id' => 'nullable|integer',
        ]);

        if (!$request->filled('receiving_id')) {
            return;
        }

        $receiving = Receiving::findOrFail(
            $request->receiving_id
        );

        abort_if(
            $receiving->status === 'void' ||
            (int) $receiving->supplier_id !== (int) $supplierId,
            422,
            'Invalid receiving reference for this supplier.'
        );
    }

    public function createSettlement(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|integer|exists:sales,id',
            'supplier_id' => 'required|integer|exists:suppliers,id',
        ]);

        $this->validateReceivingReference(
            $request,
            $request->supplier_id
        );

        app(SupplierSettlementController::class)
            ->store($request, $request->sale_id);

        $settlement = SupplierSettlement::where(
            'sale_id',
            $request->sale_id
        )
            ->where('supplier_id', $request->supplier_id)
            ->whereNull('voided_at')
            ->firstOrFail();

        return redirect()
            ->route('product-payment.index', [
                'receiving_id' => $request->receiving_id,
                'settlement_id' => $settlement->id,
            ])
            ->with('success', 'Supplier payable recorded.');
    }

    public function pay(Request $request, $id)
    {
        $settlement = SupplierSettlement::findOrFail($id);

        $this->validateReceivingReference(
            $request,
            $settlement->supplier_id
        );

        app(SupplierSettlementController::class)
            ->pay($request, $id);

        $payment = SupplierPayment::where(
            'settlement_id',
            $id
        )
            ->where('request_key', $request->request_key)
            ->whereNull('voided_at')
            ->firstOrFail();

        return redirect()
            ->route('product-payment.index', [
                'receiving_id' => $request->receiving_id,
                'settlement_id' => $id,
                'payment_id' => $payment->id,
            ])
            ->with('success', 'Supplier payment recorded.');
    }

    public function voidPayment(Request $request, $id)
    {
        $payment = SupplierPayment::whereNotNull(
            'settlement_id'
        )->findOrFail($id);

        $this->validateReceivingReference(
            $request,
            $payment->supplier_id
        );

        app(SupplierSettlementController::class)
            ->voidPayment($request, $id);

        return redirect()
            ->route('product-payment.index', [
                'receiving_id' => $request->receiving_id,
                'settlement_id' => $payment->settlement_id,
            ])
            ->with('success', 'Payment voided.');
    }
}
