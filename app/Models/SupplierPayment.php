<?php

namespace App\Models;

class SupplierPayment extends MoneyRecord
{
    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }
}
