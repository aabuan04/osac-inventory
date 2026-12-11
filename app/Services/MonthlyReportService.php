<?php

namespace App\Services;

use App\Models\CashAdvance;
use App\Models\CashAdvanceRepayment;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SupplierPayment;

// Monthly Report: same columns as the Excel sheet, one row per transaction
class MonthlyReportService
{
    const COLUMNS = ['Date', 'Particulars', 'Cash Sales', 'Credit Sales', 'Total Sales', 'Credit Balance', 'Credit Collections', 'Cash Borrowed', 'Payments/Expenses', 'Running Balance Cash Only'];

    protected $cash;

    public function __construct(CashService $cash)
    {
        $this->cash = $cash;
    }

    public function build($month)
    {
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $events = [];

        $sales = Sale::with('buyer', 'items.product')->where('status', '!=', 'void')
            ->whereDate('sale_date', '>=', $start)->whereDate('sale_date', '<=', $end)->get();

        foreach ($sales as $s) {
            $items = $s->items->map(function ($i) {
                return $i->product->name . ' x ' . ($i->quantity + 0);
            })->implode(', ');
            $who = optional($s->buyer)->name ?: 'Walk-in';
            $office = optional($s->buyer)->office_division;
            $mode = ['cash' => '', 'credit' => '', 'gcash' => ' [GCash]', 'bank_transfer' => ' [Bank Transfer]'][$s->payment_mode] ?? '';
            $isCredit = $s->payment_mode === 'credit';

            $events[] = [
                'date' => substr($s->sale_date, 0, 10), 'order' => 1, 'id' => $s->id,
                'text' => $who . ($office ? ' (' . $office . ')' : '') . ' - ' . $items . $mode,
                'cash_sales' => $isCredit ? 0 : (float) $s->total,
                'credit_sales' => $isCredit ? (float) $s->total : 0,
                'collections' => 0, 'borrowed' => 0, 'payments' => 0,
                'credit_delta' => $isCredit ? (float) $s->total : 0,
                'cash_delta' => $s->payment_mode === 'cash' ? (float) $s->total : 0,
            ];
        }

        $collections = SalePayment::active()->with('sale.buyer')
            ->whereHas('sale', function ($q) { $q->where('status', '!=', 'void'); })
            ->whereDate('paid_date', '>=', $start)->whereDate('paid_date', '<=', $end)->get();

        foreach ($collections as $p) {
            $events[] = [
                'date' => substr($p->paid_date, 0, 10), 'order' => 2, 'id' => $p->id,
                'text' => 'Collection - ' . (optional($p->sale->buyer)->name ?: 'Walk-in') . ($p->method !== 'cash' ? ' [' . ($p->method === 'gcash' ? 'GCash' : 'Bank Transfer') . ']' : ''),
                'cash_sales' => 0, 'credit_sales' => 0, 'collections' => (float) $p->amount, 'borrowed' => 0, 'payments' => 0,
                'credit_delta' => -(float) $p->amount,
                'cash_delta' => $p->method === 'cash' ? (float) $p->amount : 0,
            ];
        }

        foreach (CashAdvance::active()->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get() as $a) {
            $events[] = [
                'date' => substr($a->date, 0, 10), 'order' => 3, 'id' => $a->id,
                'text' => 'Cash advance - ' . $a->name . ($a->purpose ? ' (' . $a->purpose . ')' : ''),
                'cash_sales' => 0, 'credit_sales' => 0, 'collections' => 0, 'borrowed' => (float) $a->amount, 'payments' => 0,
                'credit_delta' => 0, 'cash_delta' => -(float) $a->amount,
            ];
        }

        // A repayment shows as a negative amount in Cash Borrowed
        foreach (CashAdvanceRepayment::active()->with('advance')->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get() as $r) {
            $events[] = [
                'date' => substr($r->date, 0, 10), 'order' => 4, 'id' => $r->id,
                'text' => 'Cash advance repayment - ' . optional($r->advance)->name . ($r->method !== 'cash' ? ' [' . ($r->method === 'gcash' ? 'GCash' : 'Bank Transfer') . ']' : ''),
                'cash_sales' => 0, 'credit_sales' => 0, 'collections' => 0, 'borrowed' => -(float) $r->amount, 'payments' => 0,
                'credit_delta' => 0, 'cash_delta' => $r->method === 'cash' ? (float) $r->amount : 0,
            ];
        }

        foreach (Expense::active()->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get() as $e) {
            $events[] = [
                'date' => substr($e->date, 0, 10), 'order' => 5, 'id' => $e->id,
                'text' => 'Expense - ' . $e->category . ($e->description ? ': ' . $e->description : '') . ($e->method !== 'cash' ? ' [' . ($e->method === 'gcash' ? 'GCash' : 'Bank Transfer') . ']' : ''),
                'cash_sales' => 0, 'credit_sales' => 0, 'collections' => 0, 'borrowed' => 0, 'payments' => (float) $e->amount,
                'credit_delta' => 0, 'cash_delta' => $e->method === 'cash' ? -(float) $e->amount : 0,
            ];
        }

        foreach (SupplierPayment::active()->with('supplier')->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get() as $p) {
            $events[] = [
                'date' => substr($p->date, 0, 10), 'order' => 6, 'id' => $p->id,
                'text' => 'Payment to supplier - ' . optional($p->supplier)->name . ($p->method !== 'cash' ? ' [' . ($p->method === 'gcash' ? 'GCash' : 'Bank Transfer') . ']' : ''),
                'cash_sales' => 0, 'credit_sales' => 0, 'collections' => 0, 'borrowed' => 0, 'payments' => (float) $p->amount,
                'credit_delta' => 0, 'cash_delta' => $p->method === 'cash' ? -(float) $p->amount : 0,
            ];
        }

        usort($events, function ($a, $b) {
            return [$a['date'], $a['order'], $a['id']] <=> [$b['date'], $b['order'], $b['id']];
        });

        // Credit still unpaid before the first day of the month
        $creditBefore = (float) Sale::where('payment_mode', 'credit')->where('status', '!=', 'void')->whereDate('sale_date', '<', $start)->sum('total')
            - (float) SalePayment::active()->whereHas('sale', function ($q) { $q->where('status', '!=', 'void'); })->whereDate('paid_date', '<', $start)->sum('amount');
        $credit = round($creditBefore, 2);

        $days = [];
        $dayCash = [];
        $rows = [];
        $sum = ['cash_sales' => 0, 'credit_sales' => 0, 'collections' => 0, 'borrowed' => 0, 'payments' => 0];

        foreach ($events as $e) {
            $d = $e['date'];

            if (!isset($days[$d])) {
                $days[$d] = $this->cash->day($d)['beginning'];
                $dayCash[$d] = 0;
            }

            $dayCash[$d] += $e['cash_delta'];
            $credit = round($credit + $e['credit_delta'], 2);

            foreach ($sum as $k => $v) {
                $sum[$k] += $e[$k];
            }

            $rows[] = [
                'date' => $d,
                'text' => $e['text'],
                'cash_sales' => $e['cash_sales'], 'credit_sales' => $e['credit_sales'],
                'total_sales' => $e['cash_sales'] + $e['credit_sales'],
                'credit_balance' => $credit,
                'collections' => $e['collections'], 'borrowed' => $e['borrowed'], 'payments' => $e['payments'],
                'running' => $days[$d] === null ? null : round($days[$d] + $dayCash[$d], 2),
            ];
        }

        $endDay = $this->cash->day($end);
        $startDay = $this->cash->day($start);

        $total = [
            'cash_sales' => round($sum['cash_sales'], 2), 'credit_sales' => round($sum['credit_sales'], 2),
            'total_sales' => round($sum['cash_sales'] + $sum['credit_sales'], 2),
            'credit_balance' => $credit,
            'collections' => round($sum['collections'], 2), 'borrowed' => round($sum['borrowed'], 2), 'payments' => round($sum['payments'], 2),
            'running' => $endDay['ending'],
        ];

        return [
            'month' => $month, 'start' => $start, 'end' => $end,
            'rows' => $rows, 'total' => $total,
            'beginning_cash' => $startDay['beginning'], 'beginning_credit' => round($creditBefore, 2),
        ];
    }
}
