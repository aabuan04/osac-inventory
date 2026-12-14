<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\CashService;
use App\Services\MonthlyReportService;
use App\Services\OsacSalesReportService;
use App\Services\WeeklyInventoryService;
use App\Services\ControlSheetService;
use App\Services\SupplierStatementService;
use App\Services\PayableService;
use App\Models\Supplier;
use App\Services\XlsxWriter;
use App\Services\SalesAnalysisService;
use App\Models\AuditLog;
use App\Models\CashAdvance;
use App\Models\CashAdvanceRepayment;
use App\Models\CashOpening;
use App\Models\Expense;
use App\Models\SupplierPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SaleItem;
use App\Models\ReceivingItem;
use App\Models\StockMovement;

class ReportController extends Controller
{
    // Daily Cash Report
    public function dailyCash(Request $request, CashService $cash)
    {
        $date = $request->input('date', date('Y-m-d'));

        // Direct (non-credit) sales on this date, excluding void
        $direct = Sale::whereDate('sale_date', $date)->where('status', '!=', 'void')->where('payment_mode', '!=', 'credit')->get();

        $cashSales  = $direct->where('payment_mode', 'cash')->sum('total');
        $gcashSales = $direct->where('payment_mode', 'gcash')->sum('total');
        $bankSales  = $direct->where('payment_mode', 'bank_transfer')->sum('total');

        // Credit collections received on this date, by payment method
        $collections = SalePayment::active()->with('sale.buyer')->whereDate('paid_date', $date)->orderBy('id')->get();
        $creditCash  = $collections->where('method', 'cash')->sum('amount');
        $creditGcash = $collections->where('method', 'gcash')->sum('amount');
        $creditBank  = $collections->where('method', 'bank_transfer')->sum('amount');

        // Expected cash on hand
        $totalCash = $cashSales + $creditCash;

        // Credit sales made on this date
        $creditSold = Sale::whereDate('sale_date', $date)
            ->where('payment_mode', 'credit')
            ->where('status', '!=', 'void')
            ->sum('total');

        // Total outstanding credit (all dates)
        $unpaidCredit = Sale::with('activePayments')
            ->where('payment_mode', 'credit')
            ->whereIn('status', ['unpaid', 'partial'])
            ->get()
            ->sum(function ($s) {
                return $s->balance();
            });

        // Sales made on this date (excluding void)
        $transactions = Sale::with('buyer')
            ->where('status', '!=', 'void')
            ->whereDate('sale_date', $date)
            ->orderBy('id')
            ->get();

        // Running cash balance
        $day = $cash->day(\Carbon\Carbon::parse($date)->toDateString());
        $flows = $day['flows'];
        $opening = $day['opening'];
        $beginning = $day['beginning'];
        $ending = $day['ending'];

        $expenses = Expense::active()->whereDate('date', $date)->orderBy('id')->get();
        $supplierPayments = SupplierPayment::active()->with('supplier')->whereDate('date', $date)->orderBy('id')->get();
        $advances = CashAdvance::active()->whereDate('date', $date)->orderBy('id')->get();
        $repayments = CashAdvanceRepayment::active()->with('advance')->whereDate('date', $date)->orderBy('id')->get();

        // Balancing: actual cash counted against the expected cash on hand
        $counted = $request->filled('counted') ? (float) $request->counted : null;
        $difference = $counted !== null && $ending !== null ? $counted - $ending : null;

        return view('Admin.report_daily', compact(
            'date', 'cashSales', 'gcashSales', 'bankSales',
            'creditCash', 'creditGcash', 'creditBank',
            'totalCash', 'creditSold', 'unpaidCredit',
            'transactions', 'collections', 'counted', 'difference',
            'flows', 'opening', 'beginning', 'ending',
            'expenses', 'supplierPayments', 'advances', 'repayments'
        ));
    }

    // Sales by product / category / supplier
    public function salesAnalysis(Request $request, SalesAnalysisService $service)
    {
        list($from, $to, $group) = $this->analysisInput($request);
        $data = $service->build($from, $to, $group);

        return view('Admin.report_sales', $data + compact('from', 'to', 'group'));
    }

    // Plain page (no menu, no buttons in the table) for printing
    public function salesAnalysisPrint(Request $request, SalesAnalysisService $service)
    {
        list($from, $to, $group) = $this->analysisInput($request);
        $data = $service->build($from, $to, $group);

        return view('Admin.report_sales_print', $data + compact('from', 'to', 'group'));
    }

    public function salesAnalysisExcel(Request $request, SalesAnalysisService $service)
    {
        list($from, $to, $group) = $this->analysisInput($request);
        $data = $service->build($from, $to, $group);
        $m = function ($v) { return $v === null ? null : ['v' => (float) $v, 'style' => 'money']; };
        $h = function ($arr) { return array_map(function ($x) { return ['v' => $x, 'style' => 'bold']; }, $arr); };

        $rows = [[['v' => 'Sales by ' . $group . ': ' . $from . ' to ' . $to, 'style' => 'title']], []];

        if ($group === 'product') {
            $rows[] = $h(['Product', 'Unit', 'Category', 'Supplier', 'Qty sold', 'Sales', 'Cost', 'Margin', 'Margin %', 'Stock', 'Last sale', 'Movement']);
            foreach ($data['rows'] as $r) {
                $rows[] = [$r['name'], $r['unit'], $r['category'], $r['supplier'], (float) $r['qty'], $m($r['amount']), $m($r['cost']), $m($r['margin']),
                    $r['margin_pct'] === null ? '' : (float) $r['margin_pct'], (float) $r['stock'], $r['last_sale'], $r['movement']];
            }
        } else {
            $rows[] = $h([ucfirst($group), 'Products', 'Sales', 'Cost', 'Margin', 'Margin %']);
            foreach ($data['rows'] as $r) {
                $rows[] = [$r['name'], (float) $r['products'], $m($r['amount']), $m($r['cost']), $m($r['margin']), $r['margin_pct'] === null ? '' : (float) $r['margin_pct']];
            }
        }

        $t = $data['total'];
        $tb = function ($v) { return ['v' => (float) $v, 'style' => 'moneybold']; };
        $rows[] = $group === 'product'
            ? [['v' => 'TOTAL', 'style' => 'bold'], null, null, null, null, $tb($t['amount']), $tb($t['cost']), $tb($t['margin'])]
            : [['v' => 'TOTAL', 'style' => 'bold'], null, $tb($t['amount']), $tb($t['cost']), $tb($t['margin'])];

        $path = tempnam(sys_get_temp_dir(), 'osac');
        XlsxWriter::make('Sales by ' . $group, $rows, [34, 10, 18, 22, 12, 14, 14, 14, 10, 10, 12, 10], $path);

        return response()->download($path, 'OSAC_Sales_by_' . $group . '_' . $from . '_' . $to . '.xlsx')->deleteFileAfterSend(true);
    }

    protected function analysisInput(Request $request)
    {
        $valid = function ($d) { return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) !== false; };
        $from = $valid($request->input('from')) ? $request->input('from') : date('Y-m-01');
        $to = $valid($request->input('to')) ? $request->input('to') : date('Y-m-d');

        if ($from > $to) {
            list($from, $to) = [$to, $from];
        }

        $group = in_array($request->input('group'), ['product', 'category', 'supplier']) ? $request->input('group') : 'product';

        return [$from, $to, $group];
    }

    // Monthly Report (same columns as the Excel sheet)
    public function monthly(Request $request, MonthlyReportService $service)
    {
        $month = $this->monthInput($request);
        $report = $service->build($month);

        return view('Admin.report_monthly', compact('report', 'month'));
    }

    // Plain page (no menu) for printing. Paper size is chosen in the browser's print window.
    public function monthlyPrint(Request $request, MonthlyReportService $service)
    {
        $month = $this->monthInput($request);
        $report = $service->build($month);

        return view('Admin.report_monthly_print', compact('report', 'month'));
    }

    public function monthlyExcel(Request $request, MonthlyReportService $service)
    {
        $month = $this->monthInput($request);
        $r = $service->build($month);
        $money = function ($v) { return $v === null ? null : ['v' => (float) $v, 'style' => 'money']; };

        $rows = [
            [['v' => 'OSAC Sales - ' . date('F Y', strtotime($r['start'])), 'style' => 'title']],
            [],
            array_map(function ($h) { return ['v' => $h, 'style' => 'bold']; }, MonthlyReportService::COLUMNS),
        ];

        foreach ($r['rows'] as $x) {
            $rows[] = [
                date('m/d/Y', strtotime($x['date'])), $x['text'],
                $x['cash_sales'] ? $money($x['cash_sales']) : null, $x['credit_sales'] ? $money($x['credit_sales']) : null,
                $x['total_sales'] ? $money($x['total_sales']) : null, $money($x['credit_balance']),
                $x['collections'] ? $money($x['collections']) : null, $x['borrowed'] ? $money($x['borrowed']) : null,
                $x['payments'] ? $money($x['payments']) : null, $money($x['running']),
            ];
        }

        $t = $r['total'];
        $b = function ($v) { return $v === null ? null : ['v' => (float) $v, 'style' => 'moneybold']; };
        $rows[] = [
            null, ['v' => 'TOTAL', 'style' => 'bold'], $b($t['cash_sales']), $b($t['credit_sales']), $b($t['total_sales']),
            $b($t['credit_balance']), $b($t['collections']), $b($t['borrowed']), $b($t['payments']), $b($t['running']),
        ];

        $path = tempnam(sys_get_temp_dir(), 'osac');
        XlsxWriter::make('OSAC ' . $month, $rows, [12, 60, 14, 14, 14, 16, 18, 14, 18, 22], $path);

        return response()->download($path, 'OSAC_Monthly_Report_' . $month . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // Monthly Sales Report in the OSAC logbook format (Enterprise / Product / Volume / Price / Sales / Remarks)
    public function osacSales(Request $request, OsacSalesReportService $service)
    {
        $month = $this->monthInput($request);
        $report = $service->build($month);

        return view('Admin.report_osac_sales', compact('report', 'month'));
    }

    public function osacSalesPrint(Request $request, OsacSalesReportService $service)
    {
        $month = $this->monthInput($request);
        $report = $service->build($month);

        return view('Admin.report_osac_sales_print', compact('report', 'month'));
    }

    public function osacSalesExcel(Request $request, OsacSalesReportService $service)
    {
        $month = $this->monthInput($request);
        $r = $service->build($month);

        $rows = [
            [['v' => 'ONE STOP AGRIBUSINESS CENTER (OSAC)', 'style' => 'title']],
            [['v' => 'MONTHLY SALES REPORT - ' . strtoupper(date('F Y', strtotime($r['start']))), 'style' => 'bold']],
            [],
            array_map(function ($h) { return ['v' => $h, 'style' => 'bold']; }, OsacSalesReportService::COLUMNS),
        ];

        foreach ($r['rows'] as $x) {
            $rows[] = [
                date('m/d/Y', strtotime($x['date'])), $x['enterprise'], $x['product'], $x['unit'],
                (float) $x['volume'], $x['price'] === null ? null : ['v' => (float) $x['price'], 'style' => 'money'], $x['price'] === null ? null : ['v' => (float) $x['sales'], 'style' => 'money'], $x['remarks'],
            ];
        }

        $rows[] = [null, null, null, null, null, ['v' => 'TOTAL', 'style' => 'bold'], ['v' => (float) $r['total_sales'], 'style' => 'moneybold'], null];

        $path = tempnam(sys_get_temp_dir(), 'osac');
        XlsxWriter::make('Sales ' . $month, $rows, [12, 28, 30, 18, 10, 12, 14, 24], $path);

        return response()->download($path, 'OSAC_Monthly_Sales_Report_' . $month . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // Weekly Inventory: Beginning and Ending stock per week
    public function weeklyInventory(Request $request, WeeklyInventoryService $service)
    {
        $month = $this->monthInput($request);
        $report = $service->build($month);

        return view('Admin.report_weekly_inventory', compact('report', 'month'));
    }

    public function weeklyInventoryPrint(Request $request, WeeklyInventoryService $service)
    {
        $month = $this->monthInput($request);
        $report = $service->build($month);

        return view('Admin.report_weekly_inventory_print', compact('report', 'month'));
    }

    public function weeklyInventoryExcel(Request $request, WeeklyInventoryService $service)
    {
        $month = $this->monthInput($request);
        $r = $service->build($month);

        $head1 = ['Enterprise Name', 'Product', 'Unit', 'Price'];
        $head2 = ['', '', '', ''];
        foreach ($r['weeks'] as $w) {
            $head1[] = $w['label'] . ' (' . $w['range'] . ')';
            $head1[] = '';
            $head2[] = 'Beginning';
            $head2[] = 'Ending';
        }
        array_push($head1, 'Month', '', '');
        array_push($head2, 'Received', 'Sold', 'Pull out');

        $bold = function ($row) { return array_map(function ($h) { return ['v' => $h, 'style' => 'bold']; }, $row); };
        $rows = [
            [['v' => 'ONE STOP AGRIBUSINESS CENTER (OSAC)', 'style' => 'title']],
            [['v' => 'INVENTORY REPORT - ' . strtoupper(date('F Y', strtotime($r['start']))), 'style' => 'bold']],
            [],
            $bold($head1),
            $bold($head2),
        ];

        foreach ($r['rows'] as $x) {
            $line = [$x['enterprise'], $x['product'], $x['unit'], ['v' => $x['price'], 'style' => 'money']];
            foreach ($x['weeks'] as $c) {
                $line[] = (float) $c['beginning'];
                $line[] = (float) $c['ending'];
            }
            array_push($line, (float) $x['received'], (float) $x['sold'], (float) $x['pulled']);
            $rows[] = $line;
        }

        $widths = [26, 30, 12, 12];
        foreach ($r['weeks'] as $w) {
            $widths[] = 11;
            $widths[] = 11;
        }
        array_push($widths, 11, 11, 11);

        $path = tempnam(sys_get_temp_dir(), 'osac');
        XlsxWriter::make('Inventory ' . $month, $rows, $widths, $path);

        return response()->download($path, 'OSAC_Weekly_Inventory_' . $month . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // Inventory Control Sheet of one supplier (FM-AMD-015)
    // Supplier Statement: one row per product of a supplier (like the head's sketch)
    public function statement(Request $request, SupplierStatementService $service, ControlSheetService $sheet, PayableService $payables)
    {
        $suppliers = Supplier::orderBy('name')->get();
        $supplierId = (int) $request->input('supplier_id');
        $report = $supplierId ? $service->build($supplierId, $sheet, $payables) : null;

        return view('Admin.report_supplier_statement', compact('suppliers', 'supplierId', 'report'));
    }

    public function statementPrint(Request $request, SupplierStatementService $service, ControlSheetService $sheet, PayableService $payables)
    {
        $report = $service->build((int) $request->input('supplier_id'), $sheet, $payables);

        return view('Admin.report_supplier_statement_print', compact('report'));
    }

    public function statementExcel(Request $request, SupplierStatementService $service, ControlSheetService $sheet, PayableService $payables)
    {
        $r = $service->build((int) $request->input('supplier_id'), $sheet, $payables);
        $sup = $r['supplier'];
        $bold = function ($row) { return array_map(function ($h) { return ['v' => $h, 'style' => 'bold']; }, $row); };

        $rows = [
            [['v' => 'ONE STOP AGRIBUSINESS CENTER (OSAC)', 'style' => 'title']],
            [['v' => 'SUPPLIER STATEMENT', 'style' => 'bold']],
            ['Supplier name: ' . $sup->name],
            ['Address: ' . $sup->address],
            ['Date: ' . date('m/d/Y', strtotime($r['date']))],
            [],
            $bold(['Products / Description', 'Unit of measurement', 'Quantity (beginning inventory)', 'Unit price', 'Sales (PHP)', 'Sales (unit)', 'Ending quantity']),
        ];

        foreach ($r['rows'] as $x) {
            $rows[] = [$x['product'], $x['unit'], (float) $x['quantity'], ['v' => (float) $x['price'], 'style' => 'money'],
                ['v' => (float) $x['sales'], 'style' => 'money'], (float) $x['sold'], (float) $x['ending']];
        }

        $rows[] = [null, null, null, ['v' => 'TOTAL', 'style' => 'bold'], ['v' => (float) $r['total_sales'], 'style' => 'moneybold']];

        $path = tempnam(sys_get_temp_dir(), 'osac');
        XlsxWriter::make('Supplier Statement', $rows, [30, 18, 26, 12, 14, 14, 16], $path);

        return response()->download($path, 'OSAC_Supplier_Statement_' . preg_replace('/[^A-Za-z0-9]+/', '_', $sup->name) . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function controlSheet(Request $request, ControlSheetService $service, PayableService $payables)
    {
        $suppliers = Supplier::orderBy('name')->get();
        $supplierId = (int) $request->input('supplier_id');
        $report = $supplierId ? $service->build($supplierId, $payables) : null;

        return view('Admin.report_control_sheet', compact('suppliers', 'supplierId', 'report'));
    }

    public function controlSheetPrint(Request $request, ControlSheetService $service, PayableService $payables)
    {
        $report = $service->build((int) $request->input('supplier_id'), $payables);

        return view('Admin.report_control_sheet_print', compact('report'));
    }

    public function controlSheetExcel(Request $request, ControlSheetService $service, PayableService $payables)
    {
        $r = $service->build((int) $request->input('supplier_id'), $payables);
        $sup = $r['supplier'];
        $bold = function ($row) { return array_map(function ($h) { return ['v' => $h, 'style' => 'bold']; }, $row); };

        $rows = [
            [['v' => 'ONE STOP AGRIBUSINESS CENTER (OSAC)', 'style' => 'title']],
            [['v' => 'INVENTORY CONTROL SHEET', 'style' => 'bold']],
            ['Name of Enterprise: ' . $sup->name],
            ['Address: ' . $sup->address],
            ['Contact Number: ' . $sup->contact_no],
            [],
            $bold(['Date', 'Commodity', 'Unit', 'Quantity delivered', 'Unit price', 'Sales (unit)', 'Sales (peso)', 'Quantity left', 'Date processed', 'Expiry date']),
        ];

        foreach ($r['rows'] as $x) {
            $rows[] = [date('m/d/Y', strtotime($x['date'])), $x['commodity'] . ($x['history'] ? ' (history)' : ''), $x['unit'], (float) $x['delivered'],
                ['v' => (float) $x['price'], 'style' => 'money'], (float) $x['sold'], ['v' => (float) $x['sales'], 'style' => 'money'],
                (float) $x['left'], date('m/d/Y', strtotime($r['processed'])), ''];
        }

        $rows[] = [null, null, null, null, null, ['v' => 'TOTAL', 'style' => 'bold'], ['v' => (float) $r['total_sales'], 'style' => 'moneybold']];

        $path = tempnam(sys_get_temp_dir(), 'osac');
        XlsxWriter::make('Control Sheet', $rows, [12, 30, 10, 18, 12, 12, 14, 14, 16, 14], $path);

        return response()->download($path, 'OSAC_Inventory_Control_Sheet_' . preg_replace('/[^A-Za-z0-9]+/', '_', $sup->name) . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function monthInput(Request $request)
    {
        $month = $request->input('month');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month) ? $month : date('Y-m');
    }

    // Cash on hand at the start of the first tracked day (admin only)
    public function setOpening(Request $request)
    {
        abort_unless(auth()->user()->is_admin, 403);

        $data = $request->validate([
            'date'   => 'required|date',
            'amount' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:200',
        ]);

        DB::transaction(function () use ($data) {
            $previous = CashOpening::lockForUpdate()->orderByDesc('id')->first();

            if ($previous && trim((string) ($data['reason'] ?? '')) === '') {
                throw ValidationException::withMessages(['reason' => 'A reason is required when changing the opening cash.']);
            }

            $opening = CashOpening::create(['date' => $data['date'], 'amount' => $data['amount'], 'user_id' => auth()->id()]);

            AuditLog::record('edit', $opening,
                $previous ? ['date' => substr($previous->date, 0, 10), 'amount' => number_format((float) $previous->amount, 2)] : null,
                ['date' => $data['date'], 'amount' => number_format((float) $data['amount'], 2)],
                $data['reason'] ?? null);
        });

        return redirect()->route('report.daily', ['date' => $data['date']])->with('success', 'Opening cash saved.');
    }

    // Inventory Report: quantities come from the stock ledger
    public function inventory(Request $request)
    {
        $from = $request->input('from', date('Y-m-01'));
        $to   = $request->input('to', date('Y-m-d'));

        if ($from > $to) {
            $tmp = $from; $from = $to; $to = $tmp;
        }

        // Opening balances dated inside the period still count as beginning inventory
        $ledger = StockMovement::whereDate('movement_date', '<=', $to)->get()->groupBy('product_id');

        // Sales amount within the period (excluding void)
        $amounts = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'void')
            ->whereDate('sales.sale_date', '>=', $from)
            ->whereDate('sales.sale_date', '<=', $to)
            ->selectRaw('sale_items.product_id as pid, SUM(sale_items.total) as amount')
            ->groupBy('sale_items.product_id')
            ->get()->keyBy('pid');

        // Latest receiving per product
        $latest = ReceivingItem::with('receiving.supplier')
            ->whereHas('receiving', function ($q) {
                $q->where('status', 'active');
            })
            ->get()
            ->sortBy(function ($i) {
                return substr($i->receiving->received_date, 0, 10) . '-' . str_pad($i->receiving_id, 10, '0', STR_PAD_LEFT);
            })
            ->keyBy('product_id');

        $rows = [];
        $totalSales = 0;

        foreach (Product::withTrashed()->orderBy('name')->get() as $p) {
            $beginning = $received = $sold = $adjusted = 0;

            foreach ($ledger->get($p->id, []) as $m) {
                $q = (float) $m->quantity;

                if ($m->type === 'opening' || substr($m->movement_date, 0, 10) < $from) {
                    $beginning += $q;
                } elseif ($m->type === 'receiving') {
                    $received += $q;
                } elseif ($m->type === 'sale' || $m->type === 'void') {
                    $sold -= $q;
                } else {
                    $adjusted += $q;
                }
            }

            $beginning = round($beginning, 2);
            $received  = round($received, 2);
            $sold      = round($sold, 2);
            $adjusted  = round($adjusted, 2);
            $ending    = round($beginning + $received - $sold + $adjusted, 2);

            // A deleted product is listed only if it still has figures in this period
            if ($p->trashed() && !$beginning && !$received && !$sold && !$adjusted && !$ending) {
                continue;
            }

            $last = $latest->get($p->id);
            $amount = (float) optional($amounts->get($p->id))->amount;

            $rows[] = [
                'name'      => $p->name,
                'unit'      => $p->unit,
                'supplier'  => $last && $last->receiving && $last->receiving->supplier ? $last->receiving->supplier->name : '',
                'last_date' => $last && $last->receiving ? $last->receiving->received_date : '',
                'beginning' => $beginning,
                'received'  => $received,
                'price'     => $p->unit_price,
                'sales_php' => $amount,
                'sales_qty' => $sold,
                'adjusted'  => $adjusted,
                'ending'    => $ending,
            ];

            $totalSales += $amount;
        }

        return view('Admin.report_inventory', compact('rows', 'from', 'to', 'totalSales'));
    }
}
