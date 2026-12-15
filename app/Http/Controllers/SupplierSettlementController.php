<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierSettlement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierSettlementController extends Controller
{
    public function index($saleId)
    {
        $sale = Sale::with('items.product')
            ->findOrFail($saleId);

        $suppliers = Supplier::orderBy('name')->get();

        $settlements = SupplierSettlement::with([
            'supplier',
            'payments.user',
        ])
            ->where('sale_id', $sale->id)
            ->orderByDesc('id')
            ->get();

        return view('Admin.supplier_settlement', compact(
            'sale',
            'suppliers',
            'settlements'
        ));
    }

    public function store(Request $request, $saleId)
    {
        $data = $request->validate([
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'payable_amount' => 'required|numeric|min:0.01|max:9999999999.99',
            'document_ref' => 'required|string|max:150',
            'confirmed' => 'accepted',
        ]);

        DB::transaction(function () use ($data, $saleId) {

            $sale = Sale::lockForUpdate()->findOrFail($saleId);

            if ($sale->status === 'void') {
                throw ValidationException::withMessages([
                    'sale' => 'A voided sale cannot have a settlement.',
                ]);
            }

            Supplier::findOrFail($data['supplier_id']);

            $existing = SupplierSettlement::where('sale_id', $sale->id)
                ->where('supplier_id', $data['supplier_id'])
                ->whereNull('voided_at')
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'This supplier already has a settlement for this sale. Record the next payment in the existing settlement.',
                ]);
            }

            $settlement = SupplierSettlement::create([
                'sale_id' => $sale->id,
                'supplier_id' => $data['supplier_id'],
                'payable_amount' => round($data['payable_amount'], 2),
                'document_ref' => trim($data['document_ref']),
                'user_id' => auth()->id(),
            ]);

            AuditLog::record(
                'supplier_settlement_created',
                $settlement,
                null,
                $settlement->toArray()
            );
        });

        return redirect()
            ->route('supplier-settlement.index', $saleId)
            ->with('success', 'Supplier payable recorded.');
    }

    public function pay(Request $request, $id)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:9999999999.99',
            'date' => 'required|date|before_or_equal:today',
            'method' => 'required|in:cash,gcash,bank_transfer',
            'received_by' => 'required|string|max:150',
            'reference_no' => 'required|string|max:100',
            'request_key' => 'required|string|max:100',
        ]);

        $saleId = DB::transaction(function () use ($data, $id) {

            $record = SupplierSettlement::findOrFail($id);

            $sale = Sale::lockForUpdate()
                ->findOrFail($record->sale_id);

            $settlement = SupplierSettlement::lockForUpdate()
                ->findOrFail($id);

            if ($sale->status === 'void' || $settlement->voided_at) {
                throw ValidationException::withMessages([
                    'amount' => 'This settlement is no longer active.',
                ]);
            }

            $duplicate = SupplierPayment::where(
                'request_key',
                $data['request_key']
            )->first();

            if ($duplicate) {
                if ((int) $duplicate->settlement_id !== (int) $id) {
                    throw ValidationException::withMessages([
                        'amount' => 'Invalid payment request.',
                    ]);
                }

                return $sale->id;
            }

            if (substr($data['date'], 0, 10) < substr($sale->sale_date, 0, 10)) {
                throw ValidationException::withMessages([
                    'date' => 'Payment date cannot be earlier than the sale date.',
                ]);
            }

            $balance = $settlement->balance();

            $amount = round((float) $data['amount'], 2);

            if ($balance <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This supplier settlement is already fully paid.',
                ]);
            }

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot exceed the remaining balance of Php '
                        . number_format($balance, 2) . '.',
                ]);
            }

            $payment = SupplierPayment::create([
                'settlement_id' => $settlement->id,
                'supplier_id' => $settlement->supplier_id,
                'date' => $data['date'],
                'amount' => $amount,
                'method' => $data['method'],
                'reference_no' => trim($data['reference_no']),
                'received_by' => trim($data['received_by']),
                'request_key' => $data['request_key'],
                'notes' => 'Supplier settlement for Sale #' . $sale->id,
                'user_id' => auth()->id(),
            ]);

            AuditLog::record(
                'supplier_payment',
                $payment,
                ['balance' => $balance],
                [
                    'amount' => $amount,
                    'balance' => $settlement->balance(),
                    'method' => $payment->method,
                    'reference' => $payment->reference_no,
                ]
            );

            return $sale->id;
        });

        return redirect()
            ->route('supplier-settlement.index', $saleId)
            ->with('success', 'Supplier payment successfully recorded.');
    }

    public function voidPayment(Request $request, $id)
    {
        $request->validate([
            'void_reason' => 'required|string|max:200',
        ]);

        $saleId = DB::transaction(function () use ($request, $id) {

            $payment = SupplierPayment::whereNotNull('settlement_id')
                ->findOrFail($id);

            $record = SupplierSettlement::findOrFail(
                $payment->settlement_id
            );

            Sale::lockForUpdate()->findOrFail($record->sale_id);

            $settlement = SupplierSettlement::lockForUpdate()
                ->findOrFail($record->id);

            $payment = SupplierPayment::lockForUpdate()
                ->findOrFail($id);

            if (!$payment->voided_at) {

                $old = $payment->toArray();

                $payment->markVoid($request->void_reason);

                AuditLog::record(
                    'supplier_payment_void',
                    $payment,
                    $old,
                    ['balance' => $settlement->balance()],
                    $request->void_reason
                );
            }

            return $settlement->sale_id;
        });

        return redirect()
            ->route('supplier-settlement.index', $saleId)
            ->with('success', 'Payment voided. Balance updated.');
    }

    public function voidSettlement(Request $request, $id)
    {
        $request->validate([
            'void_reason' => 'required|string|max:200',
        ]);

        $saleId = DB::transaction(function () use ($request, $id) {

            $record = SupplierSettlement::findOrFail($id);

            Sale::lockForUpdate()->findOrFail($record->sale_id);

            $settlement = SupplierSettlement::lockForUpdate()
                ->findOrFail($id);

            if ($settlement->voided_at) {
                return $settlement->sale_id;
            }

            if ($settlement->activePayments()->exists()) {
                throw ValidationException::withMessages([
                    'settlement' => 'Void the recorded supplier payments first.',
                ]);
            }

            $old = $settlement->toArray();

            $settlement->update([
                'voided_at' => now(),
                'void_reason' => trim($request->void_reason),
            ]);

            AuditLog::record(
                'supplier_settlement_void',
                $settlement,
                $old,
                $settlement->toArray(),
                $request->void_reason
            );

            return $settlement->sale_id;
        });

        return redirect()
            ->route('supplier-settlement.index', $saleId)
            ->with('success', 'Supplier settlement voided.');
    }

    public function printPayment($id)
    {
        $payment = SupplierPayment::with(['supplier', 'user'])
            ->whereNotNull('settlement_id')
            ->findOrFail($id);

        abort_if($payment->voided_at, 404);

        $settlement = SupplierSettlement::with(['sale.items.product'])
            ->findOrFail($payment->settlement_id);

        abort_if($settlement->voided_at, 404);

        $previousPaid = $settlement->activePayments()
            ->where('id', '<', $payment->id)
            ->sum('amount');

        $remaining = round(
            $settlement->payable_amount
            - $previousPaid
            - $payment->amount,
            2
        );

        return view('Admin.supplier_payment_print', compact(
            'payment',
            'settlement',
            'previousPaid',
            'remaining'
        ));
    }
}
