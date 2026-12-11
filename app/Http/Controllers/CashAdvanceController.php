<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CashAdvance;
use App\Models\CashAdvanceRepayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Cash borrowed (cash advances) and their repayments
class CashAdvanceController extends Controller
{
    public function index(Request $request)
    {
        $all = $request->boolean('all');

        $advances = CashAdvance::with('activeRepayments')->orderBy('date')->orderBy('id')->get();
        $outstanding = round($advances->sum(function ($a) {
            return $a->balance();
        }), 2);

        if (!$all) {
            $advances = $advances->filter(function ($a) {
                return $a->balance() > 0;
            })->values();
        }

        $names = CashAdvance::distinct()->orderBy('name')->pluck('name');

        return view('Admin.advance_index', compact('advances', 'outstanding', 'names', 'all'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date'    => 'required|date',
            'name'    => 'required|string|max:100',
            'amount'  => 'required|numeric|min:0.01',
            'purpose' => 'nullable|string|max:200',
        ]);

        CashAdvance::create($data + ['user_id' => auth()->id()]);
        session(['last_cash_date' => $request->date]);

        return redirect()->route('advance.index')->with('success', 'Cash advance saved.');
    }

    public function show($id)
    {
        $advance = CashAdvance::with('repayments.user', 'activeRepayments', 'user')->findOrFail($id);

        return view('Admin.advance_show', compact('advance'));
    }

    public function repay(Request $request, $id)
    {
        $advance = CashAdvance::findOrFail($id);

        $request->validate([
            'date'   => 'required|date|after_or_equal:' . substr($advance->date, 0, 10),
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,gcash,bank_transfer',
        ]);

        DB::transaction(function () use ($request, $id) {
            $advance = CashAdvance::lockForUpdate()->findOrFail($id);
            $amount = round((float) $request->amount, 2);

            if ($amount > $advance->balance()) {
                throw ValidationException::withMessages(['amount' => 'The repayment is more than the balance (Php ' . number_format($advance->balance(), 2) . ').']);
            }

            CashAdvanceRepayment::create([
                'cash_advance_id' => $advance->id,
                'date'            => $request->date,
                'amount'          => $amount,
                'method'          => $request->input('method'),
                'user_id'         => auth()->id(),
            ]);
        });

        session(['last_cash_date' => $request->date]);

        return redirect()->route('advance.show', $id)->with('success', 'Repayment saved.');
    }

    public function void(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        DB::transaction(function () use ($request, $id) {
            $advance = CashAdvance::lockForUpdate()->findOrFail($id);

            if ($advance->voided_at) {
                return;
            }

            if ($advance->activeRepayments()->exists()) {
                throw ValidationException::withMessages(['void_reason' => 'This cash advance has repayments. Void them first.']);
            }

            $advance->markVoid($request->void_reason);
            AuditLog::record('void', $advance, [
                'date'   => substr($advance->date, 0, 10),
                'name'   => $advance->name,
                'amount' => number_format((float) $advance->amount, 2),
            ], null, $request->void_reason);
        });

        return redirect()->route('advance.show', $id)->with('success', 'The cash advance has been voided.');
    }

    public function voidRepayment(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        $advanceId = DB::transaction(function () use ($request, $id) {
            $repayment = CashAdvanceRepayment::findOrFail($id);
            $advance = CashAdvance::lockForUpdate()->findOrFail($repayment->cash_advance_id);

            if (!$repayment->voided_at) {
                $repayment->markVoid($request->void_reason);
                AuditLog::record('payment_void', $advance, [
                    'repayment date' => substr($repayment->date, 0, 10),
                    'amount'         => number_format((float) $repayment->amount, 2),
                ], null, $request->void_reason);
            }

            return $advance->id;
        });

        return redirect()->route('advance.show', $advanceId)->with('success', 'The repayment has been voided.');
    }
}
