<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The older migration 2026_12_10_110000_add_category_to_suppliers is an empty no-op that may already have run on
// some computers, so the supplier type gets its own new migration. Existing suppliers stay blank.
class AddTypeToSuppliers extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('suppliers', 'type')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->string('type', 50)->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('suppliers', 'type')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
}
