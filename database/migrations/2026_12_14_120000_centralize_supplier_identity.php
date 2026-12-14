<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CentralizeSupplierIdentity extends Migration
{
    public function up()
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('name_key', 64)->nullable()->unique();
        });
        // Preserve all existing IDs and references; flag pre-existing duplicates rather than merging financial records.
        $seen = [];
        DB::table('suppliers')->orderBy('id')->chunkById(200, function ($rows) use (&$seen) {
            foreach ($rows as $row) {
                $name = trim(preg_replace('/\s+/u', ' ', $row->name));
                $key = hash('sha256', mb_strtolower($name, 'UTF-8'));
                if (!isset($seen[$key])) {
                    DB::table('suppliers')->where('id', $row->id)->update(['name_key' => $key]);
                    $seen[$key] = true;
                }
            }
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->index();
        });
    }

    public function down()
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex(['supplier_id']);
            $table->dropColumn('supplier_id');
        });
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique(['name_key']);
            $table->dropColumn('name_key');
        });
    }
}
