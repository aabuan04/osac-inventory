<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Models\Sale;
use Illuminate\Http\Request;

class LedgerController extends Controller
{
    // Credit, payments, and balance of every buyer
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $rows = Sale::with('buyer', 'activePayments')
            ->where('payment_mode', 'credit')
            ->where('status', '!=', 'void')
            ->whereNotNull('buyer_id')
            ->get()
            ->groupBy('buyer_id')
            ->map(function ($sales) {
                $credit = round((float) $sales->sum('total'), 2);
                $paid = round($sales->sum(function ($s) {
                    return $s->paidAmount();
                }), 2);

                return [
                    'buyer'   => $sales->first()->buyer,
                    'credit'  => $credit,
                    'paid'    => $paid,
                    'balance' => round($credit - $paid, 2),
                ];
            })
            ->filter(function ($row) use ($q) {
                return $q === '' || stripos($row['buyer']->name . ' ' . $row['buyer']->office_division, $q) !== false;
            })
            ->sortByDesc('balance')
            ->values();

        return view('Admin.ledger_index', compact('rows', 'q'));
    }

    // Every credit and payment of one buyer, oldest first, with a running balance
    public function show($id)
    {
        $buyer = Buyer::withTrashed()->findOrFail($id);

        $sales = Sale::with('items.product', 'activePayments')
            ->where('buyer_id', $buyer->id)
            ->where('payment_mode', 'credit')
            ->where('status', '!=', 'void')
            ->get();

        $entries = collect();

        foreach ($sales as $sale) {
            $entries->push([
                'date'    => substr($sale->sale_date, 0, 10),
                'order'   => 0,
                'sale_id' => $sale->id,
                'details' => $sale->items->map(function ($i) {
                    return ($i->quantity + 0) . ' ' . $i->unit . ' ' . $i->product->name;
                })->implode(', '),
                'credit'  => (float) $sale->total,
                'payment' => 0,
            ]);

            foreach ($sale->activePayments as $payment) {
                $entries->push([
                    'date'    => substr($payment->paid_date, 0, 10),
                    'order'   => 1,
                    'sale_id' => $sale->id,
                    'details' => 'Payment (' . ucwords(str_replace('_', ' ', $payment->method)) . ')' . ($payment->reference_no ? ' Ref. ' . $payment->reference_no : ''),
                    'credit'  => 0,
                    'payment' => (float) $payment->amount,
                ]);
            }
        }

        $balance = 0;
        $entries = $entries->sortBy(function ($e) {
            return $e['date'] . '-' . $e['order'] . '-' . str_pad($e['sale_id'], 10, '0', STR_PAD_LEFT);
        })->values()->map(function ($e) use (&$balance) {
            $balance = round($balance + $e['credit'] - $e['payment'], 2);

            return $e + ['balance' => $balance];
        });

        $unpaid = $sales->filter(function ($s) {
            return $s->balance() > 0;
        })->sortBy('sale_date')->values();

        return view('Admin.ledger_show', compact('buyer', 'entries', 'balance', 'unpaid'));
    }
}
