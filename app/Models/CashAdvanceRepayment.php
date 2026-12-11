<?php

namespace App\Models;

class CashAdvanceRepayment extends MoneyRecord
{
    public function advance()
    {
        return $this->belongsTo(CashAdvance::class, 'cash_advance_id');
    }
}
