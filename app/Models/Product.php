<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    // True when this product has a bundle price (for example 3 for 100).
    public function hasBundle()
    {
        return (int) $this->bundle_qty >= 2 && $this->bundle_price !== null;
    }

    // Products with the same bundle group (and the same bundle) are counted together. Without a group,
    // the product is counted alone.
    public function bundleKey()
    {
        $group = trim((string) $this->bundle_group);

        return ($group !== '' ? strtolower($group) : 'p' . $this->id)
            . '|' . (int) $this->bundle_qty . '|' . round((float) $this->bundle_price, 2) . '|' . round((float) $this->sales_unit_price, 2);
    }
}
