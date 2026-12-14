<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    // Choices for the supplier type (stored as text, blank until chosen)
    const TYPES = ['Cooperative', 'Association', 'Business / MSME', 'Individual', 'Other'];
}
