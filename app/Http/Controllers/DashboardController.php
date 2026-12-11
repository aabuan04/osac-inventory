<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(\App\Services\BackupService $backup)
    {
        // Automatic daily backup (admin or staff, whoever opens the dashboard first). It must never stop the page.
        if (!app()->runningUnitTests() || config('osac.backup_in_tests')) {
            try {
                $backup->autoDaily();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        // Money received today: direct sales plus credit collections
        $direct = Sale::whereDate('sale_date', $today)->where('status', '!=', 'void')->where('payment_mode', '!=', 'credit')->get();
        $collections = SalePayment::active()->whereDate('paid_date', $today)->get();

        $cashToday = $direct->where('payment_mode', 'cash')->sum('total')
            + $collections->where('method', 'cash')->sum('amount');

        $digitalToday = $direct->whereIn('payment_mode', ['gcash', 'bank_transfer'])->sum('total')
            + $collections->whereIn('method', ['gcash', 'bank_transfer'])->sum('amount');

        // Credit with a remaining balance
        $open = Sale::with('activePayments')->where('payment_mode', 'credit')->whereIn('status', ['unpaid', 'partial'])->get();
        $unpaidCredit = $open->sum(function ($s) {
            return $s->balance();
        });
        $unpaidCount = $open->count();

        // Credit older than 30 days that still has a balance
        $oldLimit = date('Y-m-d', strtotime('-30 days'));
        $oldCredit = $open->filter(function ($s) use ($oldLimit) {
            return substr($s->sale_date, 0, 10) <= $oldLimit && $s->balance() > 0;
        })->sortBy('sale_date')->values();
        $oldCredit->load('buyer');
        $oldCreditTotal = $oldCredit->sum(function ($s) { return $s->balance(); });

        // Benta (kasama ang credit, hindi kasama ang void)
        $salesToday = Sale::whereDate('sale_date', $today)->where('status', '!=', 'void')->sum('total');
        $salesMonth = Sale::whereBetween('sale_date', [$monthStart, $today])->where('status', '!=', 'void')->sum('total');

        // Negative stock: sales encoded before their receiving
        $negativeStock = Product::where('stock', '<', 0)->orderBy('stock')->get();

        // Low stock
        $lowCount = Product::whereColumn('stock', '<=', 'reorder_level')->count();
        $lowStock = Product::whereColumn('stock', '<=', 'reorder_level')->orderBy('stock')->take(10)->get();

        // Inventory figures (value = stock x cost)
        $totalItems = Product::count();
        $inventoryValue = (float) Product::where('stock', '>', 0)->sum(DB::raw('stock * unit_price'));
        $outCount = Product::where('stock', '<=', 0)->count();
        $lowOnly = Product::where('stock', '>', 0)->whereColumn('stock', '<=', 'reorder_level')->count();
        $inStockCount = Product::where('stock', '>', 0)->whereColumn('stock', '>', 'reorder_level')->count();
        $suppliersCount = Supplier::count();

        // Inventory value by category: the 4 biggest, the rest together as Others
        $byCategory = Product::where('stock', '>', 0)
            ->selectRaw('category, SUM(stock * unit_price) as value')
            ->groupBy('category')->orderByDesc('value')->get()
            ->map(function ($r) { return ['name' => $r->category ?: '(none)', 'value' => round((float) $r->value, 2)]; });
        $categoryChart = $byCategory->take(4)->values();

        if ($byCategory->count() > 4) {
            $categoryChart->push(['name' => 'Others', 'value' => round($byCategory->slice(4)->sum('value'), 2)]);
        }

        $topValue = Product::where('stock', '>', 0)->orderByRaw('stock * unit_price DESC')->take(5)->get()
            ->map(function ($p) { return ['name' => $p->name, 'value' => round((float) $p->stock * (float) $p->unit_price, 2)]; });

        // Sales and money collected, day by day this month
        $monthDays = (int) date('j');
        $salesByDay = Sale::whereBetween('sale_date', [$monthStart, $today])->where('status', '!=', 'void')
            ->selectRaw('date(sale_date) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');
        $directByDay = Sale::whereBetween('sale_date', [$monthStart, $today])->where('status', '!=', 'void')->where('payment_mode', '!=', 'credit')
            ->selectRaw('date(sale_date) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');
        $paidByDay = SalePayment::active()->whereBetween('paid_date', [$monthStart, $today])
            ->selectRaw('date(paid_date) as d, SUM(amount) as t')->groupBy('d')->pluck('t', 'd');

        $trendLabels = $trendSales = $trendCollected = [];

        for ($i = 1; $i <= $monthDays; $i++) {
            $d = date('Y-m-', strtotime($today)) . str_pad($i, 2, '0', STR_PAD_LEFT);
            $trendLabels[] = date('M j', strtotime($d));
            $trendSales[] = round((float) ($salesByDay[$d] ?? 0), 2);
            $trendCollected[] = round((float) ($directByDay[$d] ?? 0) + (float) ($paidByDay[$d] ?? 0), 2);
        }

        // Pinakabagong 5 benta (hindi kasama ang void)
        $recent = Sale::with('buyer')->where('status', '!=', 'void')->orderByDesc('sale_date')->orderByDesc('id')->take(5)->get();

        return view('dashboard', compact(
            'today',
            'cashToday', 'digitalToday',
            'unpaidCredit', 'unpaidCount', 'oldCredit', 'oldCreditTotal',
            'salesToday', 'salesMonth',
            'lowCount', 'lowStock', 'negativeStock',
            'totalItems', 'inventoryValue', 'outCount', 'lowOnly', 'inStockCount', 'suppliersCount',
            'categoryChart', 'topValue', 'trendLabels', 'trendSales', 'trendCollected', 'recent'
        ));
    }
}
