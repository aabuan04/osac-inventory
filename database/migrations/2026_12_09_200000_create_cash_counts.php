<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCashCounts extends Migration
{
    public function up()
    {
        Schema::create('cash_counts', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->text('denominations');                    // JSON: {"1000": 2, "500": 1, ...}
            $table->decimal('total', 12, 2);                  // counted cash
            $table->decimal('system_cash', 12, 2)->nullable(); // ending cash of the system on that day (snapshot)
            $table->decimal('difference', 12, 2)->nullable();  // counted - system
            $table->string('remarks')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->unsignedBigInteger('voided_by')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        // Not reversed on purpose, to protect the money records
    }
}
