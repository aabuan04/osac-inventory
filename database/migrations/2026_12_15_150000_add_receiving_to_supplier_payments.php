<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A supplier payment can be tied to one receiving record (Product Payment Form).
class AddReceivingToSupplierPayments extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('supplier_payments', 'receiving_id')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->unsignedBigInteger('receiving_id')->nullable()->index();
            });
        }
    }

    public function down()
    {
        // Financial records are intentionally preserved.
    }
}
