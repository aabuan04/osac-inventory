<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Products with the same bundle group share one bundle (for example any veggie chips: 3 for 100).
class AddBundleGroupToProducts extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('products', 'bundle_group')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('bundle_group', 60)->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('products', 'bundle_group')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('bundle_group');
            });
        }
    }
}
