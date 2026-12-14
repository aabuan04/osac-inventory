<?php

namespace App\Services;

use App\Models\ReceivingItem;
use App\Models\StockMovement;

// Supplier reference only; never assign a sale to a delivery or supplier.
class SupplierSourceService
{
    public function latestReceivings($through)
    {
        return ReceivingItem::with('receiving.supplier')
            ->whereHas('receiving', function ($q) use ($through) {
                $q->where('status', 'active')->whereDate('received_date', '<=', $through);
            })->get()->sortBy(function ($i) {
                return substr($i->receiving->received_date, 0, 10) . '-' . str_pad($i->receiving_id, 10, '0', STR_PAD_LEFT);
            })->groupBy('product_id');
    }

    public function openingSuppliers($through)
    {
        return StockMovement::with('supplier')->where(function ($q) {
            $q->where('type', 'opening')->orWhere(function ($q) {
                $q->where('type', 'adjustment')->where('quantity', '>', 0);
            });
        })->whereDate('movement_date', '<=', $through)->get()->groupBy('product_id');
    }

    public function label($productId, $receivings, $opening, $unknown = 'Not identified')
    {
        $names = [];
        foreach ($opening->get($productId, collect()) as $movement) {
            if ($movement->type !== 'opening' || !$movement->supplier) {
                return 'Not identified';
            }
            $names[$movement->supplier_id] = $movement->supplier->name;
        }
        foreach ($receivings->get($productId, collect()) as $item) {
            $supplier = optional($item->receiving)->supplier;
            if (!$supplier) {
                return 'Not identified';
            }
            $names[$supplier->id] = $supplier->name;
        }
        if (count($names) > 1) {
            return 'Multiple recorded suppliers';
        }
        return count($names) === 1 ? reset($names) : $unknown;
    }
}
