<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    // Record a full or partial payment for a credit sale
    public function store(Request $request, $saleId)
    {
        $sale = Sale::findOrFail($saleId);
        $saleDate = substr($sale->sale_date, 0, 10);

        $request->merge(['paid_date' => $request->paid_date ?: date('Y-m-d')]);

        $request->validate([
            'amount'       => 'required|numeric|min:0.01',
            'method'       => 'required|in:cash,gcash,bank_transfer',
            'paid_date'    => 'required|date|after_or_equal:' . $saleDate,
            'reference_no' => 'nullable|string|max:100',
        ], [
            'paid_date.after_or_equal' => 'The payment date cannot be earlier than the sale date (' . $saleDate . ').',
        ]);

        DB::transaction(function () use ($request, $saleId) {
            $sale = Sale::lockForUpdate()->findOrFail($saleId);

            if ($sale->payment_mode !== 'credit' || $sale->status === 'void') {
                throw ValidationException::withMessages(['amount' => 'Payments can only be recorded for credit sales that are not voided.']);
            }

            $balance = $sale->balance();
            $amount = round((float) $request->amount, 2);

            if ($balance <= 0) {
                throw ValidationException::withMessages(['amount' => 'This sale is already fully paid.']);
            }

            if ($amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'The payment is more than the balance (Php ' . number_format($balance, 2) . ').']);
            }

            $payment = SalePayment::create([
                'sale_id'      => $sale->id,
                'paid_date'    => $request->paid_date,
                'amount'       => $amount,
                'method'       => $request->input('method'),
                'reference_no' => trim((string) $request->reference_no) ?: null,
                'user_id'      => auth()->id(),
            ]);

            $sale->refreshPaymentStatus();

            AuditLog::record('payment', $sale, ['balance' => number_format($balance, 2)], [
                'payment date' => $payment->paid_date,
                'amount'       => number_format($amount, 2),
                'method'       => $payment->method,
                'reference'    => $payment->reference_no,
                'balance'      => number_format($balance - $amount, 2),
            ]);
        });

        // Keep the date for the next payment slip
        session(['last_payment_date' => $request->paid_date]);

        if ($request->input('return_to') === 'unpaid') {
            return redirect()->route('credit.unpaid')->with('success', 'Payment recorded for Sale #' . $sale->id . '.');
        }

        return redirect()->route('sale.show', $sale->id)->with('success', 'Payment recorded.');
    }

    // Void a wrongly encoded payment
    public function void(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        $saleId = DB::transaction(function () use ($request, $id) {
            $payment = SalePayment::findOrFail($id);
            $sale = Sale::lockForUpdate()->findOrFail($payment->sale_id);
            $payment = SalePayment::lockForUpdate()->findOrFail($id);

            if (!$payment->voided_at) {
                $payment->update([
                    'voided_at'   => now(),
                    'voided_by'   => auth()->id(),
                    'void_reason' => trim($request->void_reason),
                ]);

                $sale->refreshPaymentStatus();

                AuditLog::record('payment_void', $sale, [
                    'payment date' => $payment->paid_date,
                    'amount'       => number_format((float) $payment->amount, 2),
                    'method'       => $payment->method,
                ], ['balance' => number_format($sale->balance(), 2)], $request->void_reason);
            }

            return $sale->id;
        });

        return redirect()->route('sale.show', $saleId)->with('success', 'The payment has been voided.');
    }
}
