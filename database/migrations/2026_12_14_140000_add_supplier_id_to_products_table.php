<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSupplierIdToProductsTable extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')
                ->nullable()
                ->index();
        });

        // Preserve previously verified opening stock suppliers.
        // Do not guess suppliers from receiving transactions.

        $verified = DB::table('stock_movements')
            ->where('type', 'opening')
            ->where('quantity', '>', 0)
            ->selectRaw('product_id, MAX(supplier_id) as supplier_id')
            ->groupBy('product_id')
            ->havingRaw('COUNT(*) = 1')
            ->havingRaw('MAX(supplier_id) IS NOT NULL')
            ->get();

        foreach ($verified as $row) {
            if (DB::table('suppliers')->where('id', $row->supplier_id)->exists()) {
                DB::table('products')
                    ->where('id', $row->product_id)
                    ->update([
                        'supplier_id' => $row->supplier_id
                    ]);
            }
        }
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['supplier_id']);
            $table->dropColumn('supplier_id');
        });
    }
}