<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Receiving;
use App\Models\PastDelivery;
use App\Models\StockMovement;

class SupplierController extends Controller
{
    public function show($id)
    {
        $supplier = Supplier::withTrashed()->findOrFail($id);
        $receivings = Receiving::where('supplier_id', $id)->withSum('items as items_total', 'total')
            ->orderByDesc('received_date')->orderByDesc('id')->paginate(20, ['*'], 'receivings_page')->withQueryString();
        $history = PastDelivery::where('supplier_id', $id)->orderByDesc('delivery_date')
            ->paginate(20, ['*'], 'history_page')->withQueryString();
        $opening = StockMovement::with('product')->where('supplier_id', $id)->where('type', 'opening')
            ->orderByDesc('movement_date')->get();
        $payments = SupplierPayment::with('user')->where('supplier_id', $id)->orderByDesc('date')->orderByDesc('id')->get();
        return view('Admin.supplier_show', compact('supplier', 'receivings', 'history', 'opening', 'payments'));
    }
}
