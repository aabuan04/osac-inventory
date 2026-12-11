<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// The only place that changes products.stock
class StockService
{
    public function move($productId, $quantity, $type, $date, $reason = null, $referenceType = null, $referenceId = null, $allowNegative = false)
    {
        return DB::transaction(function () use ($productId, $quantity, $type, $date, $reason, $referenceType, $referenceId, $allowNegative) {
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($productId);

            $quantity = round((float) $quantity, 2);
            $newStock = round((float) $product->stock + $quantity, 2);

            if (!$allowNegative && $quantity < 0 && $newStock < 0) {
                throw ValidationException::withMessages([
                    'items' => "Insufficient stock for \"{$product->name}\" (available: " . round((float) $product->stock, 2) . ").",
                ]);
            }

            $product->stock = $newStock;
            $product->save();

            return StockMovement::create([
                'product_id'     => $product->id,
                'type'           => $type,
                'quantity'       => $quantity,
                'movement_date'  => $date,
                'reason'         => $reason,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'user_id'        => auth()->id(),
            ]);
        });
    }
}
