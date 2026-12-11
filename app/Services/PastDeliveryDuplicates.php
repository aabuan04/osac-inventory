<?php

namespace App\Services;

use App\Models\PastDelivery;
use App\Models\Supplier;
use Carbon\Carbon;

// Looks for delivery records that were already saved for the same supplier, date and commodity.
// It only gives a warning. It never blocks a save and never changes any data.
class PastDeliveryDuplicates
{
    public function find($supplierName, $date, array $commodities, $ignoreId = null)
    {
        $supplier = Supplier::whereRaw('LOWER(name) = ?', [strtolower(trim((string) $supplierName))])->first();

        if (!$supplier || !$date) {
            return [];
        }

        $query = PastDelivery::active()->where('supplier_id', $supplier->id)->whereDate('delivery_date', $date);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $existing = $query->pluck('commodity')->map(function ($c) {
            return strtolower(trim((string) $c));
        })->all();

        $messages = [];

        foreach ($commodities as $name) {
            $name = trim((string) $name);

            if ($name !== '' && in_array(strtolower($name), $existing, true)) {
                $messages[strtolower($name)] = 'Possible duplicate: ' . $name . ' for ' . $supplier->name . ' on '
                    . Carbon::parse($date)->format('M d, Y') . ' was already saved before. If the paper was encoded twice, void one of them.';
            }
        }

        return array_values($messages);
    }
}