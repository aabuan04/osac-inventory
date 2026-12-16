<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;

class UnitCatalog
{
    const KEY = 'inventory_units';

    public static function aliases()
    {
        return [
            'Bottle' => ['bottle', 'bottles', 'btl', 'btls'],
            'Box' => ['box', 'boxes'],
            'Piece' => ['piece', 'pieces', 'pc', 'pcs'],
            'Pack' => ['pack', 'packs', 'pkt'],
            'Kilogram (kg)' => [
                'kilogram', 'kilograms', 'kg', 'kgs',
                'kilo', 'kilos', 'kilogram (kg)'
            ],
            'Gram (g)' => ['gram', 'grams', 'g', 'gram (g)'],
            'Liter (L)' => ['liter', 'liters', 'litre', 'l', 'liter (l)'],
            'Milliliter (mL)' => [
                'milliliter', 'milliliters', 'ml',
                'milliliter (ml)'
            ],
            'Sachet' => ['sachet', 'sachets'],
            'Jar' => ['jar', 'jars'],
            'Bundle' => ['bundle', 'bundles'],
            'Tray' => ['tray', 'trays'],
            'Sack' => ['sack', 'sacks'],
            'Pouch' => ['pouch', 'pouches'],
            'Can' => ['can', 'cans'],
            'Tub' => ['tub', 'tubs'],
            'Bag' => ['bag', 'bags'],
            'Dozen' => ['dozen', 'dozens'],
            'Set' => ['set', 'sets'],
            'Tube' => ['tube', 'tubes'],
            'Bar' => ['bar', 'bars'],
            'Roll' => ['roll', 'rolls'],
            'Carton' => ['carton', 'cartons'],
            'Crate' => ['crate', 'crates'],
            'Pair' => ['pair', 'pairs'],
            'Bunch' => ['bunch', 'bunches'],
            'Bale' => ['bale', 'bales'],
        ];
    }

    public static function normalize($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $key = mb_strtolower($value);

        foreach (static::aliases() as $standard => $aliases) {

            if (
                $key === mb_strtolower($standard)
                || in_array($key, $aliases, true)
            ) {
                return $standard;
            }
        }

        return ucfirst($value);
    }

    public static function choices()
    {
        $saved = json_decode(
            AppSetting::read(static::KEY) ?: 'null',
            true
        );

        $units = collect(
            is_array($saved)
                ? $saved
                : array_keys(static::aliases())
        );

        if (
            Schema::hasTable('products')
            && Schema::hasColumn('products', 'unit')
        ) {
            $units = $units->merge(
                Product::withTrashed()
                    ->whereNotNull('unit')
                    ->distinct()
                    ->pluck('unit')
            );
        }

        return $units
            ->map(function ($unit) {
                return static::normalize($unit);
            })
            ->filter()
            ->unique(function ($unit) {
                return mb_strtolower($unit);
            })
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
