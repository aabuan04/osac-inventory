<?php

namespace App\Services;

use App\Models\PastDelivery;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Supplier;

// Inventory Control Sheet (FM-AMD-015) of one supplier: one row per delivery line.
// Date | Commodity | Quantity delivered | Unit price | Sales (unit) | Sales (peso) | Quantity left
// Sales use up the oldest delivery first (same rule as the supplier payables). Pull outs also use the oldest stock first.
class ControlSheetService
{
    public function build($supplierId, PayableService $payables)
    {
        $supplier = Supplier::withTrashed()->findOrFail($supplierId);

        $lines = $payables->lines()->filter(function ($l) use ($supplier) {
            return $l['item']->receiving->supplier_id == $supplier->id;
        })->values();

        $productIds = $lines->map(function ($l) { return $l['item']->product_id; })->unique()->all();

        // Average real selling price of each product (sales amount / sales quantity)
        $avg = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'void')->whereIn('sale_items.product_id', $productIds)
            ->selectRaw('sale_items.product_id as pid, SUM(sale_items.quantity) as qty, SUM(sale_items.total) as amount')
            ->groupBy('sale_items.product_id')->get()->keyBy('pid');

        // Pulled out quantity of each product, not yet given to a delivery
        $pulled = StockMovement::where('type', 'pullout')->whereIn('product_id', $productIds)
            ->selectRaw('product_id, SUM(quantity) as qty')->groupBy('product_id')->pluck('qty', 'product_id')
            ->map(function ($q) { return abs((float) $q); })->all();

        $rows = [];

        foreach ($lines as $l) {
            $item = $l['item'];
            $id = $item->product_id;
            $a = $avg->get($id);
            $price = $a && (float) $a->qty > 0 ? (float) $a->amount / (float) $a->qty : (float) optional($item->product)->sales_unit_price;

            $capacity = round((float) $item->quantity - (float) $l['sold'], 2);
            $take = round(min($pulled[$id] ?? 0, max(0, $capacity)), 2);
            $pulled[$id] = round(($pulled[$id] ?? 0) - $take, 2);

            $rows[] = [
                'date' => substr($item->receiving->received_date, 0, 10),
                'commodity' => optional($item->product)->name ?: '(deleted product)',
                'unit' => $item->unit,
                'delivered' => round((float) $item->quantity, 2),
                'price' => round((float) optional($item->product)->sales_unit_price, 2),
                'sold' => round((float) $l['sold'], 2),
                'sales' => round((float) $l['sold'] * $price, 2),
                'pulled' => $take,
                'left' => round($capacity - $take, 2),
                'history' => false,
            ];
        }

        // Old finished deliveries typed as history (they do not touch stock or money)
        foreach (PastDelivery::active()->where('supplier_id', $supplier->id)->get() as $p) {
            $rows[] = [
                'date' => substr($p->delivery_date, 0, 10), 'commodity' => $p->commodity, 'unit' => $p->unit,
                'delivered' => round((float) $p->delivered, 2), 'price' => round((float) $p->unit_price, 2),
                'sold' => round((float) $p->sold_qty, 2), 'sales' => round((float) $p->sold_amount, 2),
                'pulled' => 0, 'left' => round((float) $p->left_qty, 2), 'history' => true,
            ];
        }

        usort($rows, function ($a, $b) {
            return [$a['date'], strtolower($a['commodity'])] <=> [$b['date'], strtolower($b['commodity'])];
        });

        return [
            'supplier' => $supplier, 'rows' => $rows, 'processed' => date('Y-m-d'),
            'total_sales' => round(array_sum(array_column($rows, 'sales')), 2),
        ];
    }
}
