<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PastDelivery;
use App\Models\Supplier;
use Illuminate\Validation\ValidationException;

// Saves old, finished deliveries as history. This never changes stock, cash or supplier payables.
class PastDeliveryService
{
    // Work out the numbers of one line. $key is the error field name (for example "sold_qty" or "items.0.sold_qty").
    public function numbers(array $line, $prefix = '')
    {
        $delivered = round((float) ($line['delivered'] ?? 0), 2);
        $sold = round((float) ($line['sold_qty'] ?? 0), 2);
        $price = round((float) ($line['unit_price'] ?? 0), 2);

        if ($sold > $delivered) {
            throw ValidationException::withMessages([$prefix . 'sold_qty' => 'Sold is more than delivered.']);
        }

        $has = function ($k) use ($line) { return isset($line[$k]) && $line[$k] !== ''; };
        $amount = $has('sold_amount') ? round((float) $line['sold_amount'], 2) : round($sold * $price, 2);
        $left = $has('left_qty') ? round((float) $line['left_qty'], 2) : round($delivered - $sold, 2);

        if ($sold + $left > $delivered + 0.001) {
            throw ValidationException::withMessages([$prefix . 'left_qty' => 'Sold plus left is more than delivered.']);
        }

        return compact('delivered', 'sold', 'price', 'amount', 'left');
    }

    // Find the supplier by name (any letter case) or add it; fill in blanks only, never wipe what is already saved
    public function supplier($name, array $details = [])
    {
        $supplier = Supplier::whereRaw('LOWER(name) = ?', [strtolower(trim($name))])->first() ?: Supplier::create(['name' => trim($name)]);

        foreach (['address', 'contact_no', 'association'] as $k) {
            if (!empty($details[$k]) && !$supplier->{$k}) {
                $supplier->{$k} = $details[$k];
            }
        }
        if ($supplier->isDirty()) {
            $supplier->save();
        }

        return $supplier;
    }

    public function create(Supplier $supplier, $date, $commodity, $unit, array $n, $notes)
    {
        $row = PastDelivery::create([
            'supplier_id' => $supplier->id, 'delivery_date' => $date, 'commodity' => trim($commodity), 'unit' => trim($unit),
            'delivered' => $n['delivered'], 'unit_price' => $n['price'], 'sold_qty' => $n['sold'], 'sold_amount' => $n['amount'],
            'left_qty' => $n['left'], 'notes' => $notes ?: null, 'user_id' => auth()->id(),
        ]);

        AuditLog::record('past_delivery', $row, null, [
            'supplier' => $supplier->name, 'date' => $date, 'commodity' => trim($commodity),
            'delivered' => $n['delivered'], 'sold' => $n['sold'], 'sold amount' => number_format($n['amount'], 2), 'left' => $n['left'],
        ], null);

        return $row;
    }
}
