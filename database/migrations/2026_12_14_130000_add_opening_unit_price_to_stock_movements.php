<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOpeningUnitPriceToStockMovements extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('stock_movements', 'opening_unit_price')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->decimal('opening_unit_price', 12, 2)->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('opening_unit_price');
        });
    }
}
