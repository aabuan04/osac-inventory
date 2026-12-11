<?php

namespace App\Models;

class CashAdvance extends MoneyRecord
{
    public function repayments()
    {
        return $this->hasMany(CashAdvanceRepayment::class);
    }

    public function activeRepayments()
    {
        return $this->hasMany(CashAdvanceRepayment::class)->whereNull('voided_at');
    }

    public function balance()
    {
        if ($this->voided_at) {
            return 0.0;
        }

        return round((float) $this->amount - (float) $this->activeRepayments->sum('amount'), 2);
    }
}
