<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CashCount;
use App\Services\CashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashCountController extends Controller
{
    public function index(Request $request, CashService $cash)
    {
        $date = $request->input('date');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) ? $date : ($request->session()->get('last_cash_date') ?: date('Y-m-d'));
        $system = $cash->day($date)['ending'];
        $counts = CashCount::with('user')->orderByDesc('date')->orderByDesc('id')->take(30)->get();

        return view('Admin.cash_count', compact('date', 'system', 'counts'));
    }

    public function store(Request $request, CashService $cash)
    {
        $request->validate([
            'date'    => 'required|date|before_or_equal:today',
            'qty'     => 'nullable|array',
            'qty.*'   => 'nullable|integer|min:0|max:100000',
            'remarks' => 'nullable|string|max:200',
        ]);

        $counts = [];
        $total = 0;

        // A dot in a field name means nesting, so 0.25 is sent as 0_25
        $qty = (array) $request->input('qty', []);

        foreach (CashCount::DENOMINATIONS as $d) {
            $n = (int) ($qty[str_replace('.', '_', $d)] ?? 0);
            if ($n > 0) {
                $counts[$d] = $n;
                $total += $n * (float) $d;
            }
        }

        if (!$counts) {
            return back()->withInput()->withErrors(['qty' => 'Enter at least one bill or coin.']);
        }

        $total = round($total, 2);

        DB::transaction(function () use ($request, $cash, $counts, $total) {
            $system = $cash->day($request->date)['ending'];

            $count = CashCount::create([
                'date' => $request->date, 'denominations' => json_encode($counts), 'total' => $total,
                'system_cash' => $system, 'difference' => $system === null ? null : round($total - $system, 2),
                'remarks' => $request->remarks, 'user_id' => auth()->id(),
            ]);

            AuditLog::record('cash_count', $count, null, [
                'date' => $request->date, 'counted' => number_format($total, 2),
                'system' => $system === null ? 'not set' : number_format($system, 2),
            ], $request->remarks ?: null);
        });

        return redirect()->route('cashcount.index', ['date' => $request->date])->with('success', 'Cash count saved.');
    }

    public function void(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        DB::transaction(function () use ($request, $id) {
            $count = CashCount::lockForUpdate()->findOrFail($id);

            if (!$count->voided_at) {
                $count->markVoid($request->void_reason);
                AuditLog::record('void', $count, [
                    'date' => substr($count->date, 0, 10), 'counted' => number_format((float) $count->total, 2),
                ], null, $request->void_reason);
            }
        });

        return back()->with('success', 'The cash count has been voided.');
    }
}
