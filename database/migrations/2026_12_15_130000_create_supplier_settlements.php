<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSupplierSettlements extends Migration
{
    public function up()
    {
        Schema::create('supplier_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->decimal('payable_amount', 12, 2);
            $table->string('document_ref', 150);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->index(['sale_id', 'supplier_id']);
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('settlement_id')
                ->nullable()
                ->index();

            $table->string('received_by', 150)->nullable();

            $table->string('request_key', 100)
                ->nullable()
                ->unique();
        });
    }

    public function down()
    {
        // Financial records are intentionally preserved.
    }
}