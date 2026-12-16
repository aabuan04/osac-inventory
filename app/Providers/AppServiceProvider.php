<?php

namespace App\Providers;

use App\Services\UnitCatalog;
use App\Services\DepartmentCatalog;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        Schema::defaultStringLength(191);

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
            'Admin.system_settings',
        ], function ($view) {

            $view->with(
                'unitChoices',
                UnitCatalog::choices()
            );

            $view->with(
                'departmentChoices',
                DepartmentCatalog::choices()
            );
        });
    }
}
