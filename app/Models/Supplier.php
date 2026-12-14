<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    const TYPES = ['FCA', 'MSME', 'Individual'];

    public static function normalizeName($name)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $name));
    }

    public static function nameKey($name)
    {
        return hash('sha256', mb_strtolower(static::normalizeName($name), 'UTF-8'));
    }

    protected static function booted()
    {
        static::saving(function ($supplier) {
            if (!$supplier->exists || $supplier->isDirty('name')) {
                $supplier->name = static::normalizeName($supplier->name);
                $supplier->name_key = static::nameKey($supplier->name);
            }
        });
    }

    public function getCategoryLabelAttribute()
    {
        return ['Cooperative' => 'FCA', 'Association' => 'FCA', 'Business / MSME' => 'MSME',
            'FCA' => 'FCA', 'MSME' => 'MSME', 'Individual' => 'Individual'][$this->type] ?? null;
    }

    public function getSupplierCodeAttribute()
    {
        return 'SUP-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
