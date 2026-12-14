<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceivingController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\CsmResponseController;

Route::get('/', function () {
    return view('auth.login');
});

//product
Route::get('/all-product', [ProductController::class, 'allProduct'])->middleware(['auth'])->name('all.product');
Route::get('/product-edit/{id}', [ProductController::class, 'editProduct'])->middleware(['auth'])->name('product.edit');
Route::post('/product-update/{id}', [ProductController::class, 'updateProduct'])->middleware(['auth'])->name('product.update');
Route::post('/product-delete/{id}', [ProductController::class, 'deleteProduct'])->middleware(['auth'])->name('product.delete');

//stock adjustments and history
Route::get('/stock-adjust', [App\Http\Controllers\StockController::class, 'create'])->middleware(['auth'])->name('stock.adjust');
Route::post('/stock-adjust', [App\Http\Controllers\StockController::class, 'store'])->middleware(['auth'])->name('stock.store');
Route::get('/pull-out', [App\Http\Controllers\StockController::class, 'pullOut'])->middleware(['auth'])->name('pullout.create');
Route::post('/pull-out', [App\Http\Controllers\StockController::class, 'pullOutStore'])->middleware(['auth'])->name('pullout.store');
Route::get('/stock-history/{id}', [App\Http\Controllers\StockController::class, 'history'])->middleware(['auth'])->name('stock.history');

//edit and void
Route::get('/sale-edit/{id}', [SaleController::class, 'edit'])->middleware(['auth'])->name('sale.edit');
Route::post('/sale-update/{id}', [SaleController::class, 'update'])->middleware(['auth'])->name('sale.update');
Route::get('/receiving-edit/{id}', [ReceivingController::class, 'edit'])->middleware(['auth'])->name('receiving.edit');
Route::post('/receiving-update/{id}', [ReceivingController::class, 'update'])->middleware(['auth'])->name('receiving.update');
Route::post('/receiving-void/{id}', [ReceivingController::class, 'void'])->middleware(['auth'])->name('receiving.void');

//credit payments and customer ledger
Route::post('/sale-payment/{id}', [App\Http\Controllers\PaymentController::class, 'store'])->middleware(['auth'])->name('sale.payment');
Route::post('/payment-void/{id}', [App\Http\Controllers\PaymentController::class, 'void'])->middleware(['auth'])->name('payment.void');
Route::get('/customers', [App\Http\Controllers\LedgerController::class, 'index'])->middleware(['auth'])->name('ledger.index');
Route::get('/customer-ledger/{id}', [App\Http\Controllers\LedgerController::class, 'show'])->middleware(['auth'])->name('ledger.show');

//supplier payables, expenses, cash advances, opening cash
Route::middleware('auth')->group(function () {
    Route::get('/suppliers', [App\Http\Controllers\SupplierController::class, 'index'])->name('supplier.index');
    Route::get('/supplier-records', [App\Http\Controllers\PastDeliveryController::class, 'index'])->name('past.index');
    Route::get('/supplier-record-new', [App\Http\Controllers\PastDeliveryController::class, 'create'])->name('past.create');
    Route::post('/supplier-record-save', [App\Http\Controllers\PastDeliveryController::class, 'store'])->name('past.store');
    Route::get('/supplier-record-edit/{id}', [App\Http\Controllers\PastDeliveryController::class, 'edit'])->name('past.edit');
    Route::post('/supplier-record-update/{id}', [App\Http\Controllers\PastDeliveryController::class, 'update'])->name('past.update');
    Route::post('/supplier-record-void/{id}', [App\Http\Controllers\PastDeliveryController::class, 'void'])->name('past.void');
    Route::get('/supplier-directory', [App\Http\Controllers\SupplierDirectoryController::class, 'index'])->name('supplier.directory');
    Route::get('/supplier-new', [App\Http\Controllers\SupplierDirectoryController::class, 'create'])->name('supplier.create');
    Route::post('/supplier-save', [App\Http\Controllers\SupplierDirectoryController::class, 'store'])->name('supplier.store');
    Route::get('/supplier-edit/{id}', [App\Http\Controllers\SupplierDirectoryController::class, 'edit'])->name('supplier.edit');
    Route::post('/supplier-update/{id}', [App\Http\Controllers\SupplierDirectoryController::class, 'update'])->name('supplier.update');
    Route::get('/supplier-view/{id}', [App\Http\Controllers\SupplierController::class, 'show'])->name('supplier.show');
    Route::post('/supplier-pay/{id}', [App\Http\Controllers\SupplierController::class, 'pay'])->name('supplier.pay');
    Route::post('/supplier-payment-void/{id}', [App\Http\Controllers\SupplierController::class, 'voidPayment'])->name('supplier.payment.void');

    Route::get('/expenses', [App\Http\Controllers\ExpenseController::class, 'index'])->name('expense.index');
    Route::post('/expense-save', [App\Http\Controllers\ExpenseController::class, 'store'])->name('expense.store');
    Route::post('/expense-void/{id}', [App\Http\Controllers\ExpenseController::class, 'void'])->name('expense.void');


    Route::get('/cash-advances', [App\Http\Controllers\CashAdvanceController::class, 'index'])->name('advance.index');
    Route::post('/cash-advance-save', [App\Http\Controllers\CashAdvanceController::class, 'store'])->name('advance.store');
    Route::get('/cash-advance/{id}', [App\Http\Controllers\CashAdvanceController::class, 'show'])->name('advance.show');
    Route::post('/cash-advance-repay/{id}', [App\Http\Controllers\CashAdvanceController::class, 'repay'])->name('advance.repay');
    Route::post('/cash-advance-void/{id}', [App\Http\Controllers\CashAdvanceController::class, 'void'])->name('advance.void');
    Route::post('/cash-repayment-void/{id}', [App\Http\Controllers\CashAdvanceController::class, 'voidRepayment'])->name('advance.repayment.void');

    Route::post('/opening-cash', [App\Http\Controllers\ReportController::class, 'setOpening'])->name('cash.opening');
});

//activity log
Route::get('/activity-log', [App\Http\Controllers\AuditController::class, 'index'])->middleware(['auth'])->name('audit.index');

//dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth'])->name('dashboard');

//receiving (OSAC Product Receiving Form)
Route::get('/receiving-list', [ReceivingController::class, 'index'])->middleware(['auth'])->name('receiving.index');
Route::get('/receiving-new', [ReceivingController::class, 'create'])->middleware(['auth'])->name('receiving.create');
Route::post('/receiving-save', [ReceivingController::class, 'store'])->middleware(['auth'])->name('receiving.store');
Route::get('/receiving-view/{id}', [ReceivingController::class, 'show'])->middleware(['auth'])->name('receiving.show');

Route::middleware('auth')->group(function () {
    Route::get('/csm-responses', [CsmResponseController::class, 'index'])->name('csm.index');
    Route::get('/csm-responses/create', [CsmResponseController::class, 'create'])->name('csm.create');
    Route::post('/csm-responses', [CsmResponseController::class, 'store'])->name('csm.store');
    Route::get('/csm-responses/{id}/edit', [CsmResponseController::class, 'edit'])->name('csm.edit');
    Route::put('/csm-responses/{id}', [CsmResponseController::class, 'update'])->name('csm.update');
    Route::get('/csm-responses/{id}/print', [CsmResponseController::class, 'printForm'])->name('csm.print');
    Route::get('/csm-responses/{id}', [CsmResponseController::class, 'show'])->name('csm.show');
});

//sales (OSAC Sales Form)
Route::get('/sale-list', [SaleController::class, 'index'])->middleware(['auth'])->name('sale.index');
Route::get('/sale-new', [SaleController::class, 'create'])->middleware(['auth'])->name('sale.create');
Route::post('/sale-save', [SaleController::class, 'store'])->middleware(['auth'])->name('sale.store');
Route::get('/sale-multi', [SaleController::class, 'createMulti'])->middleware(['auth'])->name('sale.multi.create');
Route::post('/sale-multi-save', [SaleController::class, 'storeMulti'])->middleware(['auth'])->name('sale.multi.store');
Route::get('/sale-view/{id}', [SaleController::class, 'show'])->middleware(['auth'])->name('sale.show');
Route::post('/sale-void/{id}', [SaleController::class, 'voidSale'])->middleware(['auth'])->name('sale.void');
Route::get('/credit-unpaid', [SaleController::class, 'unpaid'])->middleware(['auth'])->name('credit.unpaid');

//reports
Route::get('/report-daily', [ReportController::class, 'dailyCash'])->middleware(['auth'])->name('report.daily');
Route::get('/report-monthly', [ReportController::class, 'monthly'])->middleware(['auth'])->name('report.monthly');
Route::get('/report-monthly-print', [ReportController::class, 'monthlyPrint'])->middleware(['auth'])->name('report.monthly.print');
Route::get('/report-monthly-excel', [ReportController::class, 'monthlyExcel'])->middleware(['auth'])->name('report.monthly.excel');
Route::get('/report-osac-sales', [ReportController::class, 'osacSales'])->middleware(['auth'])->name('report.osac');
Route::get('/report-osac-sales-print', [ReportController::class, 'osacSalesPrint'])->middleware(['auth'])->name('report.osac.print');
Route::get('/report-osac-sales-excel', [ReportController::class, 'osacSalesExcel'])->middleware(['auth'])->name('report.osac.excel');
Route::get('/report-weekly-inventory', [ReportController::class, 'weeklyInventory'])->middleware(['auth'])->name('report.weekly');
Route::get('/report-weekly-inventory-print', [ReportController::class, 'weeklyInventoryPrint'])->middleware(['auth'])->name('report.weekly.print');
Route::get('/report-weekly-inventory-excel', [ReportController::class, 'weeklyInventoryExcel'])->middleware(['auth'])->name('report.weekly.excel');
Route::get('/report-control-sheet', [ReportController::class, 'controlSheet'])->middleware(['auth'])->name('report.control');
Route::get('/report-control-sheet-print', [ReportController::class, 'controlSheetPrint'])->middleware(['auth'])->name('report.control.print');
Route::get('/report-control-sheet-excel', [ReportController::class, 'controlSheetExcel'])->middleware(['auth'])->name('report.control.excel');
Route::get('/report-supplier-statement', [ReportController::class, 'statement'])->middleware(['auth'])->name('report.statement');
Route::get('/report-supplier-statement-print', [ReportController::class, 'statementPrint'])->middleware(['auth'])->name('report.statement.print');
Route::get('/report-supplier-statement-excel', [ReportController::class, 'statementExcel'])->middleware(['auth'])->name('report.statement.excel');
Route::get('/report-sales', [ReportController::class, 'salesAnalysis'])->middleware(['auth'])->name('report.sales');
Route::get('/report-sales-print', [ReportController::class, 'salesAnalysisPrint'])->middleware(['auth'])->name('report.sales.print');
Route::get('/report-sales-excel', [ReportController::class, 'salesAnalysisExcel'])->middleware(['auth'])->name('report.sales.excel');
Route::get('/report-inventory', [ReportController::class, 'inventory'])->middleware(['auth'])->name('report.inventory');

//backup (admin only)
Route::get('/backup', [App\Http\Controllers\BackupController::class, 'index'])->middleware(['auth'])->name('backup.index');
Route::post('/backup-run', [App\Http\Controllers\BackupController::class, 'run'])->middleware(['auth'])->name('backup.run');
Route::post('/backup-download-now', [App\Http\Controllers\BackupController::class, 'downloadNow'])->middleware(['auth'])->name('backup.now');
Route::get('/backup-file/{name}', [App\Http\Controllers\BackupController::class, 'download'])->middleware(['auth'])->name('backup.file');

//system settings (admin only)
Route::get('/system-settings', [App\Http\Controllers\SystemSettingsController::class, 'index'])->middleware(['auth'])->name('settings.index');
Route::post('/system-settings', [App\Http\Controllers\SystemSettingsController::class, 'save'])->middleware(['auth'])->name('settings.save');

//opening stock
Route::get('/opening-stock', [App\Http\Controllers\OpeningStockController::class, 'create'])->middleware(['auth'])->name('opening.create');
Route::post('/opening-stock', [App\Http\Controllers\OpeningStockController::class, 'store'])->middleware(['auth'])->name('opening.store');

//staff accounts (admin only)
Route::get('/staff', [StaffController::class, 'index'])->middleware(['auth'])->name('staff.index');
Route::post('/staff-save', [StaffController::class, 'store'])->middleware(['auth'])->name('staff.store');
Route::post('/staff-password/{id}', [StaffController::class, 'resetPassword'])->middleware(['auth'])->name('staff.password');
Route::post('/staff-admin/{id}', [StaffController::class, 'toggleAdmin'])->middleware(['auth'])->name('staff.admin');
Route::post('/staff-delete/{id}', [StaffController::class, 'destroy'])->middleware(['auth'])->name('staff.delete');

require __DIR__.'/auth.php';
