<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $guarded = [];

    public function buyer()
    {
        return $this->belongsTo(Buyer::class)->withTrashed();
    }

    // Readable copy of the sale, saved in the Activity Log
    public function snapshot()
    {
        $this->load('buyer', 'items.product');

        return [
            'date'    => substr($this->sale_date, 0, 10),
            'paper ref' => $this->paper_ref,
            'payment' => $this->payment_mode,
            'status'  => $this->status,
            'buyer'   => optional($this->buyer)->name,
            'office'  => optional($this->buyer)->office_division,
            'total'   => number_format((float) $this->total, 2),
            'paid'    => number_format((float) $this->activePayments()->sum('amount'), 2),
            'items'   => $this->items->map(function ($i) {
                return $i->product->name . ' x ' . ($i->quantity + 0) . ' ' . $i->unit . ' @ ' . number_format((float) $i->unit_price, 2);
            })->implode('; '),
        ];
    }

    public function payments()
    {
        return $this->hasMany(SalePayment::class);
    }

    // Payments that were not voided
    public function activePayments()
    {
        return $this->hasMany(SalePayment::class)->whereNull('voided_at');
    }

    public function paidAmount()
    {
        return round((float) $this->activePayments->sum('amount'), 2);
    }

    public function balance()
    {
        if ($this->payment_mode !== 'credit' || $this->status === 'void') {
            return 0.0;
        }

        return round((float) $this->total - $this->paidAmount(), 2);
    }

    // Set unpaid, partial, or paid from the payments of a credit sale
    public function refreshPaymentStatus()
    {
        if ($this->payment_mode !== 'credit' || $this->status === 'void') {
            return;
        }

        $this->load('activePayments');
        $paid = $this->paidAmount();
        $last = $this->activePayments->sortBy('paid_date')->last();
        $full = $last && $paid >= round((float) $this->total, 2);

        $this->update([
            'status'    => $full ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            'paid_date' => $full ? $last->paid_date : null,
            'paid_via'  => $full ? $last->method : null,
        ]);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    // Sino ang nag-encode
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Sino ang nag-void
    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
