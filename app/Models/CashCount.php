<?php

namespace App\Models;

// A physical cash count. Only a record: it does not change the cash balance.
class CashCount extends MoneyRecord
{
    const DENOMINATIONS = ['1000', '500', '200', '100', '50', '20', '10', '5', '1', '0.25'];

    public function getCountsAttribute()
    {
        return json_decode($this->denominations, true) ?: [];
    }
}
