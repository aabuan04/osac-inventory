<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    // Manually verified product supplier.
    public function supplier()
    {
        return $this->belongsTo(Supplier::class)
            ->withTrashed();
    }

    // Original opening stock movement.
    public function openingMovement()
    {
        return $this->hasOne(StockMovement::class)
            ->where('type', 'opening')
            ->where('quantity', '>', 0)
            ->orderBy('id');
    }

    // Suppliers recorded in valid receiving transactions.
    public function recordedReceivings()
    {
        return $this->hasManyThrough(
            Receiving::class,
            ReceivingItem::class,
            'product_id',
            'id',
            'id',
            'receiving_id'
        )->where('receivings.status', 'active');
    }

    public function getRecordedSuppliersAttribute()
    {
        return $this->recordedReceivings
            ->pluck('supplier')
            ->filter()
            ->unique('id')
            ->values();
    }

    public function hasBundle()
    {
        return (int) $this->bundle_qty >= 2
            && $this->bundle_price !== null;
    }

    public function bundleKey()
    {
        $group = trim((string) $this->bundle_group);

        return ($group !== ''
                ? strtolower($group)
                : 'p' . $this->id)
            . '|' . (int) $this->bundle_qty
            . '|' . round((float) $this->bundle_price, 2)
            . '|' . round((float) $this->sales_unit_price, 2);
    }
}