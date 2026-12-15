<?php

namespace App\Http\Controllers;

use App\Models\Receiving;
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
            'sale_id' => 'nullable|integer',
            'settlement_id' => 'nullable|integer',
            'payment_id' => 'nullable|integer',
        ]);

        $receivings = Receiving::with('supplier')
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'void');
            })
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->get();

        $sales = Sale::where('status', '!=', 'void')
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        $suppliers = Supplier::orderBy('name')->get();

        $receiving = null;
        $sale = null;
        $settlement = null;
        $payment = null;
        $deliveryTotal = 0;

        if ($request->filled('receiving_id')) {
            $receiving = Receiving::with([
                'supplier',
                'items.product',
            ])
                ->where(function ($query) {
                    $query->whereNull('status')
                        ->orWhere('status', '!=', 'void');
                })
                ->findOrFail($request->receiving_id);

            $deliveryTotal = round(
                (float) $receiving->items->sum('total'),
                2
            );
        }

        if ($request->filled('sale_id')) {
            $sale = Sale::where('status', '!=', 'void')
                ->findOrFail($request->sale_id);
        }

        if ($request->filled('settlement_id')) {
            $settlement = SupplierSettlement::with([
                'supplier',
                'sale',
                'payments.user',
            ])
                ->whereNull('voided_at')
                ->findOrFail($request->settlement_id);

            abort_if(
                !$settlement->sale ||
                $settlement->sale->status === 'void',
                422,
                'This supplier payable is no longer active.'
            );

            abort_if(
                $receiving &&
                (int) $receiving->supplier_id !==
                    (int) $settlement->supplier_id,
                422,
                'The receiving record belongs to another supplier.'
            );

            $sale = $settlement->sale;
        }

        $settlements = SupplierSettlement::with([
            'supplier',
            'sale',
        ])
            ->whereNull('voided_at')
            ->whereHas('sale', function ($query) {
                $query->where('status', '!=', 'void');
            })
            ->when($receiving, function ($query) use ($receiving) {
                $query->where(
                    'supplier_id',
                    $receiving->supplier_id
                );
            })
            ->when($sale, function ($query) use ($sale) {
                $query->where('sale_id', $sale->id);
            })
            ->orderByDesc('id')
            ->get();

        if ($settlement && $request->filled('payment_id')) {
            $payment = SupplierPayment::with([
                'supplier',
                'user',
            ])
                ->where('settlement_id', $settlement->id)
                ->whereNull('voided_at')
                ->findOrFail($request->payment_id);
        }

        $previousPaid = $settlement
            ? $settlement->paidAmount()
            : 0;

        $remainingBalance = $settlement
            ? $settlement->balance()
            : 0;

        if ($payment) {
            $previousPaid = round(
                (float) $settlement->activePayments()
                    ->where('id', '<', $payment->id)
                    ->sum('amount'),
                2
            );

            $remainingBalance = round(
                $settlement->payable_amount
                    - $previousPaid
                    - $payment->amount,
                2
            );
        }

        return view('Admin.product_payment', compact(
            'receivings',
            'receiving',
            'deliveryTotal',
            'sales',
            'sale',
            'suppliers',
            'settlements',
            'settlement',
            'payment',
            'previousPaid',
            'remainingBalance'
        ));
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