<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->input('from', date('Y-m-01'));
        $to = $request->input('to', date('Y-m-d'));

        $expenses = Expense::with('user')
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $total = $expenses->whereNull('voided_at')->sum('amount');
        $categories = Expense::distinct()->orderBy('category')->pluck('category');

        return view('Admin.expense_index', compact('expenses', 'total', 'categories', 'from', 'to'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date'        => 'required|date',
            'category'    => 'required|string|max:60',
            'description' => 'required|string|max:200',
            'amount'      => 'required|numeric|min:0.01',
            'method'      => 'required|in:cash,gcash,bank_transfer',
        ]);

        Expense::create($data + ['user_id' => auth()->id()]);
        session(['last_cash_date' => $request->date]);

        return redirect()->route('expense.index', ['from' => substr($request->date, 0, 8) . '01', 'to' => max($request->date, date('Y-m-d'))])
            ->with('success', 'Expense saved.');
    }

    public function void(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        DB::transaction(function () use ($request, $id) {
            $expense = Expense::lockForUpdate()->findOrFail($id);

            if (!$expense->voided_at) {
                $expense->markVoid($request->void_reason);
                AuditLog::record('void', $expense, [
                    'date'        => substr($expense->date, 0, 10),
                    'category'    => $expense->category,
                    'description' => $expense->description,
                    'amount'      => number_format((float) $expense->amount, 2),
                ], null, $request->void_reason);
            }
        });

        return back()->with('success', 'The expense has been voided.');
    }
}
