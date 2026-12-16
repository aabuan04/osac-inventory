<?php

namespace App\Services;

use App\Models\Receiving;
use App\Models\ReceivingItem;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\SupplierPayment;

// What OSAC owes a supplier for ONE receiving record: the sales of that delivery at the selling price.
// Sales are matched to deliveries oldest first (FIFO) per product. Opening stock is used up first.
class ReceivingPayableService
{
    private $cache = [];

    // quantity and amount sold from each receiving item of one product: [receiving_item_id => [qty, amount]]
    private function allocate($productId)
    {
        if (isset($this->cache[$productId])) {
            return $this->cache[$productId];
        }

        $layers = [];

        $opening = (float) StockMovement::where('product_id', $productId)->where('type', 'opening')->where('quantity', '>', 0)->sum('quantity');
        if ($opening > 0) {
            $layers[] = ['id' => null, 'left' => $opening];
        }

        $items = ReceivingItem::join('receivings', 'receivings.id', '=', 'receiving_items.receiving_id')
            ->where('receiving_items.product_id', $productId)
            ->where(function ($q) {
                $q->whereNull('receivings.status')->orWhere('receivings.status', '!=', 'void');
            })
            ->orderBy('receivings.received_date')->orderBy('receivings.id')->orderBy('receiving_items.id')
            ->get(['receiving_items.id as id', 'receiving_items.quantity as quantity']);

        foreach ($items as $i) {
            $layers[] = ['id' => $i->id, 'left' => (float) $i->quantity];
        }

        $sales = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sale_items.product_id', $productId)
            ->where('sales.status', '!=', 'void')
            ->orderBy('sales.sale_date')->orderBy('sales.id')->orderBy('sale_items.id')
            ->get(['sale_items.quantity as quantity', 'sale_items.total as total']);

        $result = [];
        $at = 0;

        foreach ($sales as $s) {
            $qty = (float) $s->quantity;
            if ($qty <= 0) {
                continue;
            }
            $unit = (float) $s->total / $qty;
            $remaining = $qty;

            while ($remaining > 0.00001 && $at < count($layers)) {
                $take = min($remaining, $layers[$at]['left']);
                if ($take > 0 && $layers[$at]['id'] !== null) {
                    $id = $layers[$at]['id'];
                    $result[$id] = $result[$id] ?? ['qty' => 0, 'amount' => 0];
                    $result[$id]['qty'] += $take;
                    $result[$id]['amount'] += $take * $unit;
                }
                $layers[$at]['left'] -= $take;
                $remaining -= $take;
                if ($layers[$at]['left'] <= 0.00001) {
                    $at++;
                }
            }
        }

        return $this->cache[$productId] = $result;
    }

    public function lines(Receiving $receiving)
    {
        $lines = [];

        foreach ($receiving->items as $item) {
            $sold = $this->allocate($item->product_id)[$item->id] ?? ['qty' => 0, 'amount' => 0];
            $qty = round($sold['qty'], 2);
            $amount = round($sold['amount'], 2);

            $lines[] = (object) [
                'name' => optional($item->product)->name ?: '(deleted product)',
                'unit' => $item->unit,
                'delivered' => (float) $item->quantity,
                'sold' => $qty,
                'price' => $qty > 0 ? round($amount / $qty, 2) : 0,
                'amount' => $amount,
            ];
        }

        return $lines;
    }

    public function payable(Receiving $receiving)
    {
        return round(array_sum(array_map(function ($l) { return $l->amount; }, $this->lines($receiving))), 2);
    }

    public function paid(Receiving $receiving)
    {
        return round((float) SupplierPayment::active()->where('receiving_id', $receiving->id)->sum('amount'), 2);
    }

    public function status($payable, $paid)
    {
        if ($payable <= 0 && $paid <= 0) {
            return 'Nothing to pay yet';
        }
        if ($paid <= 0) {
            return 'Unpaid';
        }

        return $paid + 0.004 >= $payable ? 'Paid in Full' : 'Partial Payment';
    }
}
