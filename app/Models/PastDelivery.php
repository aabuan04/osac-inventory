<?php

namespace App\Models;

// An old, finished delivery kept only as history. It does not change stock, cash or payables.
class PastDelivery extends MoneyRecord
{
    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }
}
