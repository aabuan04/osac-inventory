<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A payment received for a credit sale
class SalePayment extends Model
{
    protected $guarded = [];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('voided_at');
    }
}
