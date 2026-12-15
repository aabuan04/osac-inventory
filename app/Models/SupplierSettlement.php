<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierSettlement extends Model
{
    protected $guarded = [];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function payments()
    {
        return $this->hasMany(
            SupplierPayment::class,
            'settlement_id'
        );
    }

    public function activePayments()
    {
        return $this->payments()->whereNull('voided_at');
    }

    public function paidAmount()
    {
        return round(
            (float) $this->activePayments()->sum('amount'),
            2
        );
    }

    public function balance()
    {
        return round(
            (float) $this->payable_amount - $this->paidAmount(),
            2
        );
    }

    public function paymentStatus()
    {
        if ($this->voided_at) {
            return 'Voided';
        }

        if ($this->balance() <= 0) {
            return 'Paid in Full';
        }

        if ($this->paidAmount() > 0) {
            return 'Partial Payment';
        }

        return 'Unpaid';
    }
}