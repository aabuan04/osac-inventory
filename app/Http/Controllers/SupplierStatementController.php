<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierStatementController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
        ]);

        $suppliers = Supplier::orderBy('name')->get();

        $supplier = null;

        $rows = collect();

        $reportDate = now()->toDateString();

        if ($request->filled('supplier_id')) {

            $supplier = Supplier::findOrFail(
                $request->supplier_id
            );

            $rows = Product::where(
                    'supplier_id',
                    $supplier->id
                )
                ->orderBy('name')
                ->get()
                ->map(function ($product) {

                    return [
                        'name' => $product->name,

                        'unit' => $product->unit,

                        'beginning' => null,

                        'price' => (float) $product->unit_price,

                        'sales_amount' => null,

                        'sales_qty' => null,

                        'ending' => null,

                        'current_stock' => (float) $product->stock,
                    ];

                });
        }

        return view(
            'Admin.report_supplier_statement',
            compact(
                'suppliers',
                'supplier',
                'rows',
                'reportDate'
            )
        );
    }
}