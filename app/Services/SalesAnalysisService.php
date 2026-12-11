<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ReceivingItem;
use App\Models\SaleItem;

// Sales by product / category / supplier with margin and fast / slow / dead moving
class SalesAnalysisService
{
    public function build($from, $to, $group)
    {
        $sold = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'void')
            ->whereDate('sales.sale_date', '>=', $from)->whereDate('sales.sale_date', '<=', $to)
            ->selectRaw('sale_items.product_id as pid, SUM(sale_items.quantity) as qty, SUM(sale_items.total) as amount')
            ->groupBy('sale_items.product_id')->get()->keyBy('pid');

        $lastSale = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'void')
            ->selectRaw('sale_items.product_id as pid, MAX(sales.sale_date) as last_date')
            ->groupBy('sale_items.product_id')->get()->keyBy('pid');

        // Supplier of the latest active receiving of each product
        $latest = ReceivingItem::with('receiving.supplier')
            ->whereHas('receiving', function ($q) { $q->where('status', 'active'); })
            ->get()
            ->sortBy(function ($i) {
                return substr($i->receiving->received_date, 0, 10) . '-' . str_pad($i->receiving_id, 10, '0', STR_PAD_LEFT);
            })->keyBy('product_id');

        $products = [];

        foreach (Product::withTrashed()->orderBy('name')->get() as $p) {
            $s = $sold->get($p->id);
            $qty = $s ? round((float) $s->qty, 2) : 0;
            $amount = $s ? round((float) $s->amount, 2) : 0;

            // A deleted product is listed only when it sold something in this period
            if ($p->trashed() && !$qty) {
                continue;
            }

            $cost = round($qty * (float) $p->unit_price, 2);
            $last = $latest->get($p->id);

            $products[] = [
                'name' => $p->name, 'unit' => $p->unit, 'category' => $p->category ?: '(none)',
                'supplier' => $last && $last->receiving && $last->receiving->supplier ? $last->receiving->supplier->name : '(none)',
                'qty' => $qty, 'amount' => $amount, 'cost' => $cost, 'margin' => round($amount - $cost, 2),
                'stock' => round((float) $p->stock, 2),
                'last_sale' => optional($lastSale->get($p->id))->last_date ? substr($lastSale->get($p->id)->last_date, 0, 10) : null,
                'movement' => null,
            ];
        }

        // Fast = top quarter by sales amount, Slow = the rest that sold, Dead = no sale in the period but stock on hand
        $amounts = collect($products)->where('amount', '>', 0)->pluck('amount')->sortDesc()->values();
        $cut = $amounts->count() ? $amounts[max(0, (int) ceil($amounts->count() / 4) - 1)] : null;

        foreach ($products as &$r) {
            if ($r['amount'] > 0) {
                $r['movement'] = $r['amount'] >= $cut ? 'Fast' : 'Slow';
            } elseif ($r['stock'] > 0) {
                $r['movement'] = 'Dead';
            } else {
                $r['movement'] = '-';
            }
        }
        unset($r);

        if ($group === 'product') {
            $rows = collect($products)->sortByDesc('amount')->values()->all();
        } else {
            $key = $group === 'supplier' ? 'supplier' : 'category';
            $rows = collect($products)->groupBy($key)->map(function ($items, $name) {
                return [
                    'name' => $name, 'products' => $items->count(),
                    'qty' => null, 'amount' => round($items->sum('amount'), 2),
                    'cost' => round($items->sum('cost'), 2), 'margin' => round($items->sum('margin'), 2),
                ];
            })->sortByDesc('amount')->values()->all();
        }

        foreach ($rows as &$r) {
            $r['margin_pct'] = $r['amount'] > 0 ? round($r['margin'] / $r['amount'] * 100, 1) : null;
        }
        unset($r);

        $total = [
            'amount' => round(collect($rows)->sum('amount'), 2),
            'cost' => round(collect($rows)->sum('cost'), 2),
            'margin' => round(collect($rows)->sum('margin'), 2),
        ];
        $total['margin_pct'] = $total['amount'] > 0 ? round($total['margin'] / $total['amount'] * 100, 1) : null;

        return compact('rows', 'total');
    }
}
