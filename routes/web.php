<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceivingController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportOverviewController;
use App\Http\Controllers\SupplierStatementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\PastDeliveryController;
use App\Http\Controllers\SupplierDirectoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\CashAdvanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\OpeningStockController;

/*
|--------------------------------------------------------------------------
| Login Page
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    return view('auth.login');

});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Product Management
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/all-product',
        [ProductController::class, 'allProduct']
    )->name('all.product');

    Route::get(
        '/product-edit/{id}',
        [ProductController::class, 'editProduct']
    )->name('product.edit');

    Route::post(
        '/product-update/{id}',
        [ProductController::class, 'updateProduct']
    )->name('product.update');

    Route::post(
        '/product-delete/{id}',
        [ProductController::class, 'deleteProduct']
    )->name('product.delete');

    Route::post(
        '/product-opening-supplier/{id}',
        [ProductController::class, 'assignOpeningSupplier']
    )->name('product.opening-supplier');


    /*
    |--------------------------------------------------------------------------
    | Stock Adjustments
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/stock-adjust',
        [StockController::class, 'create']
    )->name('stock.adjust');

    Route::post(
        '/stock-adjust',
        [StockController::class, 'store']
    )->name('stock.store');

    Route::get(
        '/stock-history/{id}',
        [StockController::class, 'history']
    )->name('stock.history');


    /*
    |--------------------------------------------------------------------------
    | Product Pull Out
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/pull-out',
        [StockController::class, 'pullOut']
    )->name('pullout.create');

    Route::post(
        '/pull-out',
        [StockController::class, 'pullOutStore']
    )->name('pullout.store');


    /*
    |--------------------------------------------------------------------------
    | Opening Stocks
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/opening-stock',
        [OpeningStockController::class, 'create']
    )->name('opening.create');

    Route::post(
        '/opening-stock',
        [OpeningStockController::class, 'store']
    )->name('opening.store');


    /*
    |--------------------------------------------------------------------------
    | Product Receiving
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/receiving-list',
        [ReceivingController::class, 'index']
    )->name('receiving.index');

    Route::get(
        '/receiving-new',
        [ReceivingController::class, 'create']
    )->name('receiving.create');

    Route::post(
        '/receiving-save',
        [ReceivingController::class, 'store']
    )->name('receiving.store');

    Route::get(
        '/receiving-view/{id}',
        [ReceivingController::class, 'show']
    )->name('receiving.show');

    Route::get(
        '/receiving-edit/{id}',
        [ReceivingController::class, 'edit']
    )->name('receiving.edit');

    Route::post(
        '/receiving-update/{id}',
        [ReceivingController::class, 'update']
    )->name('receiving.update');

    Route::post(
        '/receiving-void/{id}',
        [ReceivingController::class, 'void']
    )->name('receiving.void');


    /*
    |--------------------------------------------------------------------------
    | Supplier Management
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/supplier-directory',
        [SupplierDirectoryController::class, 'index']
    )->name('supplier.directory');

    Route::get(
        '/supplier-new',
        [SupplierDirectoryController::class, 'create']
    )->name('supplier.create');

    Route::post(
        '/supplier-save',
        [SupplierDirectoryController::class, 'store']
    )->name('supplier.store');

    Route::get(
        '/supplier-edit/{id}',
        [SupplierDirectoryController::class, 'edit']
    )->name('supplier.edit');

    Route::post(
        '/supplier-update/{id}',
        [SupplierDirectoryController::class, 'update']
    )->name('supplier.update');

    Route::get(
        '/supplier-view/{id}',
        [SupplierController::class, 'show']
    )->name('supplier.show');


    /*
    |--------------------------------------------------------------------------
    | Historical Supplier Records
    |--------------------------------------------------------------------------
    | Optional reference records.
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/supplier-records',
        [PastDeliveryController::class, 'index']
    )->name('past.index');

    Route::get(
        '/supplier-record-new',
        [PastDeliveryController::class, 'create']
    )->name('past.create');

    Route::post(
        '/supplier-record-save',
        [PastDeliveryController::class, 'store']
    )->name('past.store');

    Route::get(
        '/supplier-record-edit/{id}',
        [PastDeliveryController::class, 'edit']
    )->name('past.edit');

    Route::post(
        '/supplier-record-update/{id}',
        [PastDeliveryController::class, 'update']
    )->name('past.update');

    Route::post(
        '/supplier-record-void/{id}',
        [PastDeliveryController::class, 'void']
    )->name('past.void');


    /*
    |--------------------------------------------------------------------------
    | Sales Management
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/sale-list',
        [SaleController::class, 'index']
    )->name('sale.index');

    Route::get(
        '/sale-new',
        [SaleController::class, 'create']
    )->name('sale.create');

    Route::post(
        '/sale-save',
        [SaleController::class, 'store']
    )->name('sale.store');

    Route::get(
        '/sale-view/{id}',
        [SaleController::class, 'show']
    )->name('sale.show');

    Route::get(
        '/sale-edit/{id}',
        [SaleController::class, 'edit']
    )->name('sale.edit');

    Route::post(
        '/sale-update/{id}',
        [SaleController::class, 'update']
    )->name('sale.update');

    Route::post(
        '/sale-void/{id}',
        [SaleController::class, 'voidSale']
    )->name('sale.void');


    /*
    |--------------------------------------------------------------------------
    | Customer Credit and Payments
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/credit-unpaid',
        [SaleController::class, 'unpaid']
    )->name('credit.unpaid');

    Route::post(
        '/sale-payment/{id}',
        [PaymentController::class, 'store']
    )->name('sale.payment');

    Route::post(
        '/payment-void/{id}',
        [PaymentController::class, 'void']
    )->name('payment.void');


    /*
    |--------------------------------------------------------------------------
    | Customer Ledger
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/customers',
        [LedgerController::class, 'index']
    )->name('ledger.index');

    Route::get(
        '/customer-ledger/{id}',
        [LedgerController::class, 'show']
    )->name('ledger.show');


    /*
    |--------------------------------------------------------------------------
    | Expenses
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/expenses',
        [ExpenseController::class, 'index']
    )->name('expense.index');

    Route::post(
        '/expense-save',
        [ExpenseController::class, 'store']
    )->name('expense.store');

    Route::post(
        '/expense-void/{id}',
        [ExpenseController::class, 'void']
    )->name('expense.void');


    /*
    |--------------------------------------------------------------------------
    | Cash Advances
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/cash-advances',
        [CashAdvanceController::class, 'index']
    )->name('advance.index');

    Route::post(
        '/cash-advance-save',
        [CashAdvanceController::class, 'store']
    )->name('advance.store');

    Route::get(
        '/cash-advance/{id}',
        [CashAdvanceController::class, 'show']
    )->name('advance.show');

    Route::post(
        '/cash-advance-repay/{id}',
        [CashAdvanceController::class, 'repay']
    )->name('advance.repay');

    Route::post(
        '/cash-advance-void/{id}',
        [CashAdvanceController::class, 'void']
    )->name('advance.void');

    Route::post(
        '/cash-repayment-void/{id}',
        [CashAdvanceController::class, 'voidRepayment']
    )->name('advance.repayment.void');


    /*
    |--------------------------------------------------------------------------
    | Opening Cash
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/opening-cash',
        [ReportController::class, 'setOpening']
    )->name('cash.opening');


    /*
    |--------------------------------------------------------------------------
    | REPORTS
    |--------------------------------------------------------------------------
    */


    /*
    |--------------------------------------------------------------------------
    | 1. Daily Cash Report
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-daily',
        [ReportController::class, 'dailyCash']
    )->name('report.daily');


    /*
    |--------------------------------------------------------------------------
    | 2. Sales and Cash Report
    |--------------------------------------------------------------------------
    | Consolidated report with graphs and summary cards.
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-sales',
        [ReportOverviewController::class, 'salesCash']
    )->name('report.sales');

    Route::get(
        '/report-overview-excel',
        [ReportOverviewController::class, 'export']
    )->name('report.overview.excel');


    /*
    |--------------------------------------------------------------------------
    | Existing Sales Analysis Print and Excel
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-sales-print',
        [ReportController::class, 'salesAnalysisPrint']
    )->name('report.sales.print');

    Route::get(
        '/report-sales-excel',
        [ReportController::class, 'salesAnalysisExcel']
    )->name('report.sales.excel');


    /*
    |--------------------------------------------------------------------------
    | Detailed Monthly Cash Report
    |--------------------------------------------------------------------------
    | Accessible through Sales and Cash Report.
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-monthly',
        [ReportController::class, 'monthly']
    )->name('report.monthly');

    Route::get(
        '/report-monthly-print',
        [ReportController::class, 'monthlyPrint']
    )->name('report.monthly.print');

    Route::get(
        '/report-monthly-excel',
        [ReportController::class, 'monthlyExcel']
    )->name('report.monthly.excel');


    /*
    |--------------------------------------------------------------------------
    | 3. Official OSAC Monthly Sales Report
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-osac-sales',
        [ReportController::class, 'osacSales']
    )->name('report.osac');

    Route::get(
        '/report-osac-sales-print',
        [ReportController::class, 'osacSalesPrint']
    )->name('report.osac.print');

    Route::get(
        '/report-osac-sales-excel',
        [ReportController::class, 'osacSalesExcel']
    )->name('report.osac.excel');


    /*
    |--------------------------------------------------------------------------
    | 4. Inventory Report
    |--------------------------------------------------------------------------
    | Current stock monitoring, charts and inventory movements.
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-inventory',
        [ReportController::class, 'inventory']
    )->name('report.inventory');


    /*
    |--------------------------------------------------------------------------
    | 5. Weekly Inventory
    |--------------------------------------------------------------------------
    | Beginning and ending inventory monitoring per week.
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-weekly-inventory',
        [ReportController::class, 'weeklyInventory']
    )->name('report.weekly');

    Route::get(
        '/report-weekly-inventory-print',
        [ReportController::class, 'weeklyInventoryPrint']
    )->name('report.weekly.print');

    Route::get(
        '/report-weekly-inventory-excel',
        [ReportController::class, 'weeklyInventoryExcel']
    )->name('report.weekly.excel');


    /*
    |--------------------------------------------------------------------------
    | 6. Inventory Control Sheet
    |--------------------------------------------------------------------------
    | Retained official AMAD report.
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-control-sheet',
        [ReportController::class, 'controlSheet']
    )->name('report.control');

    Route::get(
        '/report-control-sheet-print',
        [ReportController::class, 'controlSheetPrint']
    )->name('report.control.print');

    Route::get(
        '/report-control-sheet-excel',
        [ReportController::class, 'controlSheetExcel']
    )->name('report.control.excel');


    /*
    |--------------------------------------------------------------------------
    | 7. Supplier Statement
    |--------------------------------------------------------------------------
    | Independent product monitoring report.
    | Does not require Supplier Payables.
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/report-supplier-statement',
        [SupplierStatementController::class, 'index']
    )->name('report.supplier.statement');


    /*
    |--------------------------------------------------------------------------
    | Administration
    |--------------------------------------------------------------------------
    | Requires an administrator account.
    |--------------------------------------------------------------------------
    */

    Route::middleware(
        \App\Http\Middleware\EnsureAdmin::class
    )->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Staff Accounts
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/staff',
            [StaffController::class, 'index']
        )->name('staff.index');

        Route::post(
            '/staff-save',
            [StaffController::class, 'store']
        )->name('staff.store');

        Route::post(
            '/staff-password/{id}',
            [StaffController::class, 'resetPassword']
        )->name('staff.password');

        Route::post(
            '/staff-admin/{id}',
            [StaffController::class, 'toggleAdmin']
        )->name('staff.admin');

        Route::post(
            '/staff-delete/{id}',
            [StaffController::class, 'destroy']
        )->name('staff.delete');


        /*
        |--------------------------------------------------------------------------
        | System Settings
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/system-settings',
            [SystemSettingsController::class, 'index']
        )->name('settings.index');

        Route::post(
            '/system-settings',
            [SystemSettingsController::class, 'save']
        )->name('settings.save');


        /*
        |--------------------------------------------------------------------------
        | Activity Log
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/activity-log',
            [AuditController::class, 'index']
        )->name('audit.index');


        /*
        |--------------------------------------------------------------------------
        | Database Backup
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/backup',
            [BackupController::class, 'index']
        )->name('backup.index');

        Route::post(
            '/backup-run',
            [BackupController::class, 'run']
        )->name('backup.run');

        Route::post(
            '/backup-download-now',
            [BackupController::class, 'downloadNow']
        )->name('backup.now');

        Route::get(
            '/backup-file/{name}',
            [BackupController::class, 'download']
        )->name('backup.file');

    });

});

require __DIR__.'/auth.php';