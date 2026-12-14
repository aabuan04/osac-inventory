<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Optional bundle price, for example "3 for 100". Existing products stay without a bundle.
class AddBundlePriceToProducts extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('products', 'bundle_qty')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedInteger('bundle_qty')->nullable();
                $table->decimal('bundle_price', 12, 2)->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('products', 'bundle_qty')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn(['bundle_qty', 'bundle_price']);
            });
        }
    }
}
