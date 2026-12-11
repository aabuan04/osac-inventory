<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\PayableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierController extends Controller
{
    public function index(PayableService $payables)
    {
        $totals = $payables->totals();
        $paid = SupplierPayment::active()->selectRaw('supplier_id, SUM(amount) as total')->groupBy('supplier_id')->pluck('total', 'supplier_id');

        $rows = Supplier::withTrashed()->orderBy('name')->get()->map(function ($s) use ($totals, $paid) {
            $t = $totals->get($s->id, ['cod' => 0, 'consignment' => 0]);
            $p = round((float) ($paid[$s->id] ?? 0), 2);

            return $t + ['supplier' => $s, 'paid' => $p, 'balance' => round($t['cod'] + $t['consignment'] - $p, 2)];
        })->sortByDesc('balance')->values();

        return view('Admin.supplier_index', compact('rows'));
    }

    public function show($id, PayableService $payables)
    {
        $supplier = Supplier::withTrashed()->findOrFail($id);

        $lines = $payables->lines()->filter(function ($l) use ($supplier) {
            return $l['item']->receiving->supplier_id == $supplier->id;
        })->values();

        $payments = SupplierPayment::with('user')->where('supplier_id', $supplier->id)->orderBy('date')->orderBy('id')->get();
        $payable = round($lines->sum('payable'), 2);
        $paid = round((float) $payments->whereNull('voided_at')->sum('amount'), 2);
        $balance = round($payable - $paid, 2);

        return view('Admin.supplier_show', compact('supplier', 'lines', 'payments', 'payable', 'paid', 'balance'));
    }

    public function pay(Request $request, $id, PayableService $payables)
    {
        $request->validate([
            'date'         => 'required|date',
            'amount'       => 'required|numeric|min:0.01',
            'method'       => 'required|in:cash,gcash,bank_transfer',
            'reference_no' => 'nullable|string|max:100',
            'notes'        => 'nullable|string|max:200',
        ]);

        DB::transaction(function () use ($request, $id, $payables) {
            $supplier = Supplier::withTrashed()->lockForUpdate()->findOrFail($id);
            $t = $payables->totals()->get($supplier->id, ['cod' => 0, 'consignment' => 0]);
            $paid = (float) SupplierPayment::active()->where('supplier_id', $supplier->id)->sum('amount');
            $balance = round($t['cod'] + $t['consignment'] - $paid, 2);
            $amount = round((float) $request->amount, 2);

            if ($amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'The payment is more than the balance (Php ' . number_format(max(0, $balance), 2) . ').']);
            }

            SupplierPayment::create([
                'supplier_id'  => $supplier->id,
                'date'         => $request->date,
                'amount'       => $amount,
                'method'       => $request->input('method'),
                'reference_no' => $request->reference_no,
                'notes'        => $request->notes,
                'user_id'      => auth()->id(),
            ]);
        });

        session(['last_cash_date' => $request->date]);

        return redirect()->route('supplier.show', $id)->with('success', 'Supplier payment saved.');
    }

    public function voidPayment(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        $supplierId = DB::transaction(function () use ($request, $id) {
            $payment = SupplierPayment::lockForUpdate()->findOrFail($id);

            if (!$payment->voided_at) {
                $payment->markVoid($request->void_reason);
                AuditLog::record('payment_void', $payment->supplier, [
                    'supplier payment date' => substr($payment->date, 0, 10),
                    'amount'                => number_format((float) $payment->amount, 2),
                    'method'                => $payment->method,
                ], null, $request->void_reason);
            }

            return $payment->supplier_id;
        });

        return redirect()->route('supplier.show', $supplierId)->with('success', 'The payment has been voided.');
    }
}
