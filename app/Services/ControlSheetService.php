<?php

namespace App\Services;

use App\Models\PastDelivery;
use App\Models\ReceivingItem;
use App\Models\StockMovement;
use App\Models\Supplier;

class ControlSheetService
{
    public function build($supplierId)
    {
        $supplier = Supplier::withTrashed()->findOrFail($supplierId);
        $rows = [];
        $items = ReceivingItem::with('receiving', 'product')->whereHas('receiving', function ($q) use ($supplierId) {
            $q->where('supplier_id', $supplierId)->where('status', 'active');
        })->get();
        foreach ($items as $item) {
            $rows[] = [
                'date' => substr($item->receiving->received_date, 0, 10),
                'commodity' => optional($item->product)->name ?: '(deleted product)', 'unit' => $item->unit,
                'delivered' => (float) $item->quantity, 'price' => (float) $item->unit_price,
                'sold' => null, 'sales' => null, 'pulled' => null, 'left' => null,
                'history' => false, 'opening' => false,
            ];
        }
        foreach (StockMovement::with('product')->where('type', 'opening')->where('supplier_id', $supplierId)->get() as $m) {
            $rows[] = [
                'date' => substr($m->movement_date, 0, 10), 'commodity' => optional($m->product)->name ?: '(deleted product)',
                'unit' => optional($m->product)->unit, 'delivered' => (float) $m->quantity,
                'price' => $m->opening_unit_price === null ? null : (float) $m->opening_unit_price,
                'sold' => null, 'sales' => null, 'pulled' => null, 'left' => null,
                'history' => false, 'opening' => true,
            ];
        }
        foreach (PastDelivery::active()->where('supplier_id', $supplierId)->get() as $p) {
            $rows[] = [
                'date' => substr($p->delivery_date, 0, 10), 'commodity' => $p->commodity, 'unit' => $p->unit,
                'delivered' => (float) $p->delivered, 'price' => (float) $p->unit_price,
                'sold' => (float) $p->sold_qty, 'sales' => (float) $p->sold_amount, 'pulled' => null, 'left' => (float) $p->left_qty,
                'history' => true, 'opening' => false,
            ];
        }
        usort($rows, function ($a, $b) {
            return [$a['date'], strtolower($a['commodity'])] <=> [$b['date'], strtolower($b['commodity'])];
        });
        return ['supplier' => $supplier, 'rows' => $rows, 'processed' => date('Y-m-d'),
            'total_sales' => round(array_sum(array_column($rows, 'sales')), 2)];
    }
}
