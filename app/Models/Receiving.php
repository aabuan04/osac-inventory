<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Receiving extends Model
{
    protected $guarded = [];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    // Readable copy of the receiving, saved in the Activity Log
    public function snapshot()
    {
        $this->load('supplier', 'items.product');

        return [
            'date'        => substr($this->received_date, 0, 10),
            'paper ref'   => $this->paper_ref,
            'supplier'    => $this->supplier->name,
            'terms'       => $this->terms,
            'received by' => $this->received_by,
            'notes'       => $this->notes,
            'status'      => $this->status ?: 'active',
            'total'       => number_format((float) $this->items->sum('total'), 2),
            'items'       => $this->items->map(function ($i) {
                return $i->product->name . ' x ' . ($i->quantity + 0) . ' ' . $i->unit . ' @ ' . number_format((float) $i->unit_price, 2);
            })->implode('; '),
        ];
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items()
    {
        return $this->hasMany(ReceivingItem::class);
    }

    // Who encoded it
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
