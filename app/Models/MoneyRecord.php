<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Base for money entries. They are never deleted, only voided with a reason.
abstract class MoneyRecord extends Model
{
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('voided_at');
    }

    public function markVoid($reason)
    {
        $this->update([
            'voided_at'   => now(),
            'voided_by'   => auth()->id(),
            'void_reason' => trim($reason),
        ]);
    }
}
