<?php

namespace App\Providers;

use App\Models\Product;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultstringLength(191);

        View::composer([
            'Admin.receiving_create',
            'Admin.receiving_edit',
            'Admin.sale_create',
            'Admin.sale_edit',
            'Admin.sale_multi',
            'Admin.opening_stock',
            'Admin.product_edit',
            'Admin.past_delivery_edit',
            'Admin.supplier_record_form',
        ], function ($view) {
            $unitChoices = collect([
                'box', 'boxes',
                'pack', 'packs',
                'piece', 'pieces', 'pcs',
                'bottle', 'bottles',
                'liter', 'liters', 'milliliter', 'milliliters', 'ml',
                'kilogram', 'kilograms', 'kg',
                'gram', 'grams', 'g',
                'sachet', 'sachets',
                'can', 'cans',
                'jar', 'jars',
                'pouch', 'pouches',
                'sack', 'sacks',
                'bag', 'bags',
                'dozen', 'bundle', 'bundles',
                'tray', 'trays', 'set', 'sets',
                'tube', 'tubes', 'bar', 'bars',
                'roll', 'rolls', 'carton', 'cartons',
                'crate', 'crates', 'pair', 'pairs',
                'bunch', 'bunches', 'bale', 'bales',
            ])
                ->merge(Product::withTrashed()->whereNotNull('unit')->where('unit', '!=', '')->distinct()->pluck('unit'))
                ->map(function ($unit) { return trim($unit); })
                ->filter()
                ->unique(function ($unit) { return strtolower($unit); })
                ->values();

            $view->with('unitChoices', $unitChoices);
        });
    }
}
