<?php

namespace App\Services;

use App\Models\CashAdvance;
use App\Models\CashAdvanceRepayment;
use App\Models\CashOpening;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SupplierPayment;

// Movement of CASH only, by transaction date
class CashService
{
    const SIGNS = [
        'cash_sales'        => 1,
        'collections'       => 1,
        'repayments'        => 1,
        'advances'          => -1,
        'expenses'          => -1,
        'supplier_payments' => -1,
    ];

    // Totals between two dates (inclusive). $from may be null.
    public function totals($from, $to)
    {
        $sources = [
            'cash_sales' => [Sale::where('payment_mode', 'cash')->where('status', '!=', 'void'), 'sale_date', 'total'],
            'collections' => [SalePayment::active()->where('method', 'cash'), 'paid_date', 'amount'],
            'repayments' => [CashAdvanceRepayment::active()->where('method', 'cash'), 'date', 'amount'],
            'advances' => [CashAdvance::active(), 'date', 'amount'],
            'expenses' => [Expense::active()->where('method', 'cash'), 'date', 'amount'],
            'supplier_payments' => [SupplierPayment::active()->where('method', 'cash'), 'date', 'amount'],
        ];

        $totals = [];

        foreach ($sources as $key => [$query, $dateColumn, $amountColumn]) {
            if ($from) {
                $query->whereDate($dateColumn, '>=', $from);
            }
            $totals[$key] = round((float) $query->whereDate($dateColumn, '<=', $to)->sum($amountColumn), 2);
        }

        return $totals;
    }

    public function net(array $totals)
    {
        $net = 0;

        foreach (self::SIGNS as $key => $sign) {
            $net += $sign * $totals[$key];
        }

        return round($net, 2);
    }

    // Beginning and ending cash of one day. Both are null before the opening date.
    public function day($date)
    {
        $opening = CashOpening::orderByDesc('id')->first();
        $flows = $this->totals($date, $date);
        $beginning = $ending = null;

        if ($opening && $date >= substr($opening->date, 0, 10)) {
            $start = substr($opening->date, 0, 10);
            $before = date('Y-m-d', strtotime($date . ' -1 day'));
            $beginning = (float) $opening->amount;

            if ($before >= $start) {
                $beginning += $this->net($this->totals($start, $before));
            }

            $beginning = round($beginning, 2);
            $ending = round($beginning + $this->net($flows), 2);
        }

        return compact('opening', 'flows', 'beginning', 'ending');
    }
}
