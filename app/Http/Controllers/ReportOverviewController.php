<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Expense;
use App\Services\CashService;
use App\Services\SalesAnalysisService;
use App\Services\XlsxWriter;
use Carbon\Carbon;

class ReportOverviewController extends Controller
{
    public function salesCash(
        Request $request,
        CashService $cash,
        SalesAnalysisService $analysis
    ) {
        $data = $this->build($request, $cash, $analysis);

        return view('Admin.report_sales', $data);
    }

    public function export(
        Request $request,
        CashService $cash,
        SalesAnalysisService $analysis
    ) {
        $data = $this->build($request, $cash, $analysis);

        $rows = [
            [
                [
                    'v' => 'OSAC SALES AND CASH REPORT',
                    'style' => 'title'
                ]
            ],

            [
                'Period: ' . $data['from']
                . ' to ' . $data['to']
            ],

            [],

            ['Total Sales', $data['totalSales']],

            ['Cash Sales', $data['cashSales']],

            ['Credit Sales', $data['creditSales']],

            ['GCash Sales', $data['gcashSales']],

            ['Bank Transfer Sales', $data['bankSales']],

            ['Credit Collections', $data['creditCollections']],

            ['Total Expenses', $data['totalExpenses']],

            ['Physical Cash Received', $data['cashReceived']],

            ['Net Physical Cash Movement', $data['netCash']],

            ['Expected Ending Cash', $data['endingCash']],

            [],

            [
                'Date',
                'Total Sales',
                'Cash Received',
                'Expenses'
            ],
        ];

        foreach ($data['dailyRows'] as $row) {
            $rows[] = [
                $row['date'],
                $row['sales'],
                $row['cash'],
                $row['expenses'],
            ];
        }

        $rows[] = [];

        $rows[] = [
            'Product',
            'Unit',
            'Quantity Sold',
            'Sales Amount'
        ];

        foreach ($data['productRows'] as $product) {
            $rows[] = [
                $product['name'],
                $product['unit'],
                $product['qty'],
                $product['amount'],
            ];
        }

        $path = tempnam(sys_get_temp_dir(), 'osac');

        XlsxWriter::make(
            'Sales and Cash',
            $rows,
            [32, 22, 20, 20],
            $path
        );

        return response()->download(
            $path,
            'OSAC_Sales_Cash_'
                . $data['from']
                . '_to_'
                . $data['to']
                . '.xlsx',
            [
                'Content-Type' =>
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ]
        )->deleteFileAfterSend(true);
    }

    protected function build(
        Request $request,
        CashService $cash,
        SalesAnalysisService $analysis
    ) {
        $request->validate([
            'period' => 'nullable|in:today,week,month,year,custom',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);

        $today = Carbon::today();

        $period = $request->input(
            'period',
            $request->filled('from') || $request->filled('to')
                ? 'custom'
                : 'month'
        );

        $from = $today->copy()
            ->startOfMonth()
            ->toDateString();

        $to = $today->toDateString();

        switch ($period) {

            case 'today':

                $from = $today->toDateString();

                break;

            case 'week':

                $from = $today->copy()
                    ->startOfWeek()
                    ->toDateString();

                break;

            case 'year':

                $from = $today->copy()
                    ->startOfYear()
                    ->toDateString();

                break;

            case 'custom':

                $from = $request->input('from') ?: $from;

                $to = $request->input('to') ?: $to;

                break;
        }

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 366) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'to' => 'Please select a period of up to 367 days.'
            ]);
        }

        // All non-void sales.

        $sales = Sale::where('status', '!=', 'void')
            ->whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to)
            ->get();

        $totalSales = (float) $sales->sum('total');

        $cashSales = (float) $sales
            ->where('payment_mode', 'cash')
            ->sum('total');

        $creditSales = (float) $sales
            ->where('payment_mode', 'credit')
            ->sum('total');

        $gcashSales = (float) $sales
            ->where('payment_mode', 'gcash')
            ->sum('total');

        $bankSales = (float) $sales
            ->where('payment_mode', 'bank_transfer')
            ->sum('total');

        // Credit payments received during the selected period.

        $collections = SalePayment::active()
            ->whereHas('sale', function ($query) {
                $query->where('status', '!=', 'void');
            })
            ->whereDate('paid_date', '>=', $from)
            ->whereDate('paid_date', '<=', $to)
            ->get();

        $creditCollections = (float) $collections
            ->sum('amount');

        // Expenses across payment methods.

        $expenses = Expense::active()
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->get();

        $totalExpenses = (float) $expenses
            ->sum('amount');

        // Preserve the existing cash accounting rules.

        $flows = $cash->totals($from, $to);

        $cashReceived = (float) $flows['cash_sales']
            + (float) $flows['collections'];

        $netCash = $cash->net($flows);

        $beginningCash = $cash->day($from)['beginning'];

        $endingCash = $cash->day($to)['ending'];

        // Group transactions for charts without mixing units.

        $salesByDate = $sales->groupBy(function ($sale) {
            return substr($sale->sale_date, 0, 10);
        });

        $collectionsByDate = $collections->groupBy(function ($payment) {
            return substr($payment->paid_date, 0, 10);
        });

        $expensesByDate = $expenses->groupBy(function ($expense) {
            return substr($expense->date, 0, 10);
        });

        $dailyRows = [];

        $cursor = Carbon::parse($from);

        $lastDay = Carbon::parse($to);

        while ($cursor->lte($lastDay)) {

            $date = $cursor->toDateString();

            $daySales = $salesByDate->get(
                $date,
                collect()
            );

            $dayCollections = $collectionsByDate->get(
                $date,
                collect()
            );

            $dayExpenses = $expensesByDate->get(
                $date,
                collect()
            );

            $physicalCash = $daySales
                ->where('payment_mode', 'cash')
                ->sum('total')

                + $dayCollections
                    ->where('method', 'cash')
                    ->sum('amount');

            $dailyRows[] = [
                'date' => $date,

                'sales' => round(
                    (float) $daySales->sum('total'),
                    2
                ),

                'cash' => round(
                    (float) $physicalCash,
                    2
                ),

                'expenses' => round(
                    (float) $dayExpenses->sum('amount'),
                    2
                ),
            ];

            $cursor->addDay();
        }

        $analysisData = $analysis->build(
            $from,
            $to,
            'product'
        );

        $productRows = collect($analysisData['rows'])
            ->filter(function ($row) {
                return $row['qty'] > 0;
            })
            ->sortByDesc('amount')
            ->values();

        $topProducts = $productRows
            ->take(5)
            ->values();

        return compact(
            'period',
            'from',
            'to',
            'totalSales',
            'cashSales',
            'creditSales',
            'gcashSales',
            'bankSales',
            'creditCollections',
            'totalExpenses',
            'cashReceived',
            'netCash',
            'beginningCash',
            'endingCash',
            'flows',
            'dailyRows',
            'productRows',
            'topProducts'
        );
    }
}