<?php

namespace App\Services;

use App\Models\ReceivingItem;
use App\Models\SaleItem;
use App\Models\StockMovement;

// What is owed to suppliers.
// COD: the whole receiving is owed at once.
// Consignment: quantity sold x the unit price on that receiving.
// Sales use up the oldest stock first (opening stock, then receivings by date).
class PayableService
{
    public function lines()
    {
        $opening = StockMovement::where('type', 'opening')
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        $sold = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'void')
            ->selectRaw('sale_items.product_id as pid, SUM(sale_items.quantity) as qty')
            ->groupBy('sale_items.product_id')
            ->pluck('qty', 'pid');

        $items = ReceivingItem::with('receiving.supplier', 'product')
            ->whereHas('receiving', function ($q) {
                $q->where('status', 'active');
            })
            ->get()
            ->sortBy(function ($i) {
                return substr($i->receiving->received_date, 0, 10)
                    . '-' . str_pad($i->receiving_id, 10, '0', STR_PAD_LEFT)
                    . '-' . str_pad($i->id, 10, '0', STR_PAD_LEFT);
            })
            ->values();

        $remaining = [];

        return $items->map(function ($item) use (&$remaining, $opening, $sold) {
            $id = $item->product_id;

            if (!isset($remaining[$id])) {
                $remaining[$id] = max(0, (float) ($sold[$id] ?? 0) - max(0, (float) ($opening[$id] ?? 0)));
            }

            $used = round(min($remaining[$id], (float) $item->quantity), 2);
            $remaining[$id] = round($remaining[$id] - $used, 2);

            $payable = $item->receiving->terms === 'cod'
                ? (float) $item->total
                : $used * (float) $item->unit_price;

            return [
                'item'    => $item,
                'sold'    => $used,
                'payable' => round($payable, 2),
            ];
        });
    }

    // Total payable per supplier id
    public function totals()
    {
        return $this->lines()->groupBy(function ($line) {
            return $line['item']->receiving->supplier_id;
        })->map(function ($lines) {
            return [
                'cod'         => round($lines->where('item.receiving.terms', 'cod')->sum('payable'), 2),
                'consignment' => round($lines->where('item.receiving.terms', 'consignment')->sum('payable'), 2),
            ];
        });
    }
}
