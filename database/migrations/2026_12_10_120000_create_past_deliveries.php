<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePastDeliveries extends Migration
{
    public function up()
    {
        // History only: old, finished deliveries typed as written on the Inventory Control Sheet.
        // They never change stock, cash or supplier payables.
        if (Schema::hasTable('past_deliveries')) {
            return;
        }

        Schema::create('past_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->date('delivery_date')->index();
            $table->string('commodity');
            $table->string('unit');
            $table->decimal('delivered', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('sold_qty', 12, 2);
            $table->decimal('sold_amount', 12, 2);
            $table->decimal('left_qty', 12, 2);
            $table->string('notes')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->unsignedBigInteger('voided_by')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        // Not reversed on purpose, to keep the history records
    }
}
